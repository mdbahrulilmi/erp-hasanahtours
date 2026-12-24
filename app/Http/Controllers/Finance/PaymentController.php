<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingJamaah;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private const PAYMENT_TYPES = [
        'dp' => 'dp',
        'angsuran' => 'cicilan',
        'refund' => 'refund',
    ];

    public function index(Request $request): View
    {
        $search = trim($request->query('search', ''));
        $status = $request->query('status', '');
        $paymentType = $request->query('payment_type', '');

        $query = Payment::query()
            ->with([
                'bookingJamaah.jamaah',
                'bookingJamaah.booking.product',
                'creator',
                'verifier',
            ])
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhereHas('bookingJamaah', function (Builder $bj) use ($search) {
                            $bj->whereHas('jamaah', function (Builder $jamaah) use ($search) {
                                $jamaah->where('code', 'like', "%{$search}%")
                                    ->orWhere('name', 'like', "%{$search}%")
                                    ->orWhere('nik', 'like', "%{$search}%");
                            })->orWhereHas('booking', function (Builder $booking) use ($search) {
                                $booking->where('code', 'like', "%{$search}%");
                            });
                        });
                });
            })
            ->when(
                in_array($status, ['pending', 'verified', 'rejected'], true),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->when(
                in_array($paymentType, ['dp', 'cicilan', 'pelunasan', 'refund'], true),
                fn (Builder $query) => $query->where('payment_type', $paymentType)
            );

        $summary = [
            'total' => Payment::count(),
            'pending' => Payment::where('status', 'pending')->count(),
            'verified' => Payment::where('status', 'verified')->count(),
            'rejected' => Payment::where('status', 'rejected')->count(),
            'total_received' => (float) DB::table('payments')
                ->where('status', 'verified')
                ->selectRaw("
                    COALESCE(SUM(
                        CASE
                            WHEN payment_type = 'refund' THEN -amount
                            ELSE amount
                        END
                    ), 0) AS total
                ")
                ->value('total'),
        ];

        $payments = $query->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('finances.payments.index', compact(
            'payments',
            'summary',
            'search',
            'status',
            'paymentType'
        ));
    }

    public function create(Request $request, string $type): View
    {
        abort_unless(array_key_exists($type, self::PAYMENT_TYPES), 404);

        $search = trim($request->query('q', ''));
        $productId = $request->query('product_id');

        $query = BookingJamaah::query()
            ->with(['jamaah', 'booking.product', 'payments'])
            ->whereHas('jamaah')
            ->whereHas('booking')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('jamaah', function ($jamaahQuery) use ($search) {
                    $jamaahQuery->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
                });
            })
            ->when($productId, function ($query) use ($productId) {
                $query->whereHas('booking', function ($bookingQuery) use ($productId) {
                    $bookingQuery->where('product_id', $productId);
                });
            });

        $items = $query->latest('id')
            ->get()
            ->filter(fn ($item) => $this->isEligible($item, $type))
            ->values();

        $bookingJamaahs = $this->paginateCollection($items, 15, 'page')
            ->withQueryString();

        $products = Product::query()
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('finances.payments.jamaahs', compact(
            'type',
            'search',
            'productId',
            'products',
            'bookingJamaahs'
        ));
    }

    public function createForm(string $type, BookingJamaah $bookingJamaah): View|RedirectResponse
    {
        abort_unless(array_key_exists($type, self::PAYMENT_TYPES), 404);

        $bookingJamaah->load([
            'jamaah',
            'booking.product',
            'payments',
        ]);

        abort_unless($bookingJamaah->jamaah && $bookingJamaah->booking, 404);

        if (!$this->isEligible($bookingJamaah, $type)) {
            return redirect()
                ->route('finances.payments.create', ['type' => $type])
                ->with('error', 'Jamaah tidak memenuhi syarat untuk jenis pembayaran ini.');
        }

        $paymentType = self::PAYMENT_TYPES[$type];

        $refundableAmount = $type === 'refund'
            ? $this->getRefundableAmount($bookingJamaah)
            : 0;

        return view('finances.payments.create', compact(
            'type',
            'paymentType',
            'bookingJamaah',
            'refundableAmount'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_jamaah_id' => ['required', 'integer', 'exists:booking_jamaahs,id'],
            'payment_type' => ['required', Rule::in(['dp', 'cicilan', 'refund'])],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_channel' => ['nullable', 'string', 'max:50'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('payments', 'public')
            : null;

        try {
            $payment = DB::transaction(function () use ($validated, $proofPath) {
                $bookingJamaah = BookingJamaah::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['booking_jamaah_id']);

                $bookingJamaah->load('payments');

                $type = match ($validated['payment_type']) {
                    'dp' => 'dp',
                    'cicilan' => 'angsuran',
                    'refund' => 'refund',
                };

                if (!$this->isEligible($bookingJamaah, $type)) {
                    throw new \DomainException(
                        'Jamaah tidak memenuhi syarat untuk jenis pembayaran ini.'
                    );
                }

                if ($type === 'refund') {
                    $available = $this->getRefundableAmount($bookingJamaah);

                    if ((float) $validated['amount'] > $available) {
                        throw new \DomainException(
                            'Nominal refund melebihi saldo pembayaran yang tersedia.'
                        );
                    }
                }

                return Payment::create([
                    'booking_jamaah_id' => $bookingJamaah->id,
                    'code' => $this->generatePaymentCode(),
                    'payment_type' => $validated['payment_type'],
                    'amount' => $validated['amount'],
                    'payment_method' => $validated['payment_method'] ?? null,
                    'payment_channel' => $validated['payment_channel'] ?? null,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'proof' => $proofPath,
                    'paid_at' => $validated['paid_at'] ?? now(),
                    'status' => 'pending',
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);
            });
        } catch (\DomainException $exception) {
            if ($proofPath) {
                Storage::disk('public')->delete($proofPath);
            }

            return back()
                ->withInput()
                ->withErrors(['amount' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            if ($proofPath) {
                Storage::disk('public')->delete($proofPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('finances.payments.show', $payment)
            ->with('success', 'Pembayaran berhasil dicatat dan menunggu verifikasi.');
    }

    public function show(Payment $payment): View
    {
        $payment->load([
            'bookingJamaah.jamaah',
            'bookingJamaah.booking.product',
            'bookingJamaah.payments' => fn ($query) => $query->latest('paid_at')->latest('id'),
            'creator',
            'verifier',
        ]);

        $bookingJamaah = $payment->bookingJamaah;
        $booking = $bookingJamaah?->booking;
        $payments = $bookingJamaah?->payments ?? collect();

        $totalPembayaran = (float) $payments
            ->where('status', 'verified')
            ->whereIn('payment_type', ['dp', 'cicilan', 'pelunasan'])
            ->sum('amount');

        $totalRefund = (float) $payments
            ->where('status', 'verified')
            ->where('payment_type', 'refund')
            ->sum('amount');

        $totalPaid = max(0, $totalPembayaran - $totalRefund);

        $bookingTotalPaid = $booking
            ? $this->calculateBookingPaidAmount($booking)
            : 0;

        $bookingRemaining = $booking
            ? max(0, (float) $booking->total_amount - $bookingTotalPaid)
            : 0;

        return view('finances.payments.show', compact(
            'payment',
            'bookingJamaah',
            'booking',
            'payments',
            'totalPembayaran',
            'totalRefund',
            'totalPaid',
            'bookingTotalPaid',
            'bookingRemaining'
        ));
    }

    public function verify(Payment $payment): RedirectResponse
    {
        try {
            $result = DB::transaction(function () use ($payment) {
                $lockedPayment = Payment::query()
                    ->lockForUpdate()
                    ->findOrFail($payment->id);

                if ($lockedPayment->status !== 'pending') {
                    return false;
                }

                $bookingJamaah = BookingJamaah::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedPayment->booking_jamaah_id);

                $bookingJamaah->load('payments');

                if ($lockedPayment->payment_type === 'refund') {
                    $available = $this->getRefundableAmount(
                        $bookingJamaah,
                        $lockedPayment->id
                    );

                    if ((float) $lockedPayment->amount > $available) {
                        throw new \DomainException(
                            'Refund tidak dapat diverifikasi karena saldo tidak mencukupi.'
                        );
                    }
                }

                $lockedPayment->update([
                    'status' => 'verified',
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                ]);

                $booking = Booking::query()
                    ->lockForUpdate()
                    ->findOrFail($bookingJamaah->booking_id);

                $this->syncBookingPaymentSummary($booking);
                $this->syncJamaahPaymentStatuses($booking);

                return true;
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if (!$result) {
            return back()->with('error', 'Pembayaran sudah diproses sebelumnya.');
        }

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:2000'],
        ]);

        $result = DB::transaction(function () use ($payment, $validated) {
            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'pending') {
                return false;
            }

            $bookingJamaah = BookingJamaah::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->booking_jamaah_id);

            $lockedPayment->update([
                'status' => 'rejected',
                'notes' => $validated['notes'],
            ]);

            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($bookingJamaah->booking_id);

            $this->syncBookingPaymentSummary($booking);

            return true;
        });

        if (!$result) {
            return back()->with('error', 'Pembayaran sudah diproses sebelumnya.');
        }

        return back()->with('success', 'Pembayaran berhasil ditolak.');
    }

    private function isEligible(BookingJamaah $bookingJamaah, string $type): bool
    {
        $payments = $bookingJamaah->payments ?? collect();

        return match ($type) {
            'dp' => !$payments->contains(fn ($payment) =>
                $payment->payment_type === 'dp'
                && in_array($payment->status, ['pending', 'verified'], true)
            ),
            'angsuran' => $payments->contains(fn ($payment) =>
                in_array($payment->payment_type, ['dp', 'cicilan'], true)
                && $payment->status === 'verified'
            ),
            'refund' => $this->getRefundableAmount($bookingJamaah) > 0,
            default => false,
        };
    }

    private function getRefundableAmount(
        BookingJamaah $bookingJamaah,
        ?int $excludePaymentId = null
    ): float {
        $payments = $bookingJamaah->payments ?? collect();

        $incoming = (float) $payments
            ->where('status', 'verified')
            ->whereIn('payment_type', ['dp', 'cicilan', 'pelunasan'])
            ->sum('amount');

        $refunds = $payments
            ->whereIn('status', ['pending', 'verified'])
            ->where('payment_type', 'refund')
            ->reject(fn ($payment) => $payment->id === $excludePaymentId);

        return max(0, $incoming - (float) $refunds->sum('amount'));
    }

    private function syncJamaahPaymentStatuses(Booking $booking): void
    {
        $booking->load([
            'jamaahs.jamaah',
            'jamaahs.payments',
        ]);

        $bookingPaid = $this->calculateBookingPaidAmount($booking);
        $bookingTotal = (float) $booking->total_amount;
        $bookingIsPaid = $bookingTotal > 0 && $bookingPaid >= $bookingTotal;

        foreach ($booking->jamaahs as $bookingJamaah) {
            $jamaah = $bookingJamaah->jamaah;

            if (!$jamaah || $jamaah->status === 'alumni') {
                continue;
            }

            $payments = $bookingJamaah->payments;

            $verifiedPayments = $payments->where('status', 'verified');

            $incoming = (float) $verifiedPayments
                ->whereIn('payment_type', ['dp', 'cicilan', 'pelunasan'])
                ->sum('amount');

            $refund = (float) $verifiedPayments
                ->where('payment_type', 'refund')
                ->sum('amount');

            $hasPayment = $incoming > 0;

            if ($refund > 0) {
                $paymentStatus = 'refund';
            } elseif ($bookingIsPaid) {
                $paymentStatus = 'lunas';
            } elseif (!$hasPayment) {
                $paymentStatus = '-';
            } elseif ($verifiedPayments->contains(fn ($payment) =>
                in_array($payment->payment_type, ['cicilan', 'pelunasan'], true)
            )) {
                $paymentStatus = 'angsuran';
            } else {
                $paymentStatus = 'dp';
            }

            $jamaah->forceFill([
                'payment_status' => $paymentStatus,
                'status' => $hasPayment ? 'jamaah' : 'prospek',
            ])->save();
        }
    }

    private function syncBookingPaymentSummary(Booking $booking): void
    {
        $paidAmount = $this->calculateBookingPaidAmount($booking);

        $totalAmount = (float) $booking->total_amount;
        $remainingAmount = max(0, $totalAmount - $paidAmount);

        $paymentStatus = match (true) {
            $paidAmount <= 0 => 'unpaid',
            $totalAmount > 0 && $paidAmount >= $totalAmount => 'paid',
            default => 'partial',
        };

        $booking->forceFill([
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_status' => $paymentStatus,
        ])->save();
    }

    private function calculateBookingPaidAmount(Booking $booking): float
    {
        return (float) DB::table('payments')
            ->join('booking_jamaahs', 'booking_jamaahs.id', '=', 'payments.booking_jamaah_id')
            ->where('booking_jamaahs.booking_id', $booking->id)
            ->where('payments.status', 'verified')
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN payments.payment_type = 'refund' THEN -payments.amount
                        ELSE payments.amount
                    END
                ), 0) AS total
            ")
            ->value('total');
    }

    private function paginateCollection(
        $items,
        int $perPage,
        string $pageName
    ): LengthAwarePaginator {
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);
        $total = $items->count();

        $results = $items
            ->slice(($page - 1) * $perPage, $perPage)
            ->values();

        return new LengthAwarePaginator(
            $results,
            $total,
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        );
    }

    private function generatePaymentCode(): string
    {
        do {
            $code = 'PAY' . now()->format('ymd') . strtoupper(Str::random(6));
        } while (Payment::where('code', $code)->exists());

        return $code;
    }
}
