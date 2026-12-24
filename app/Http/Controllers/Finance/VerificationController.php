<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingJamaah;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->query('search', ''));

        $payments = Payment::query()
            ->with([
                'bookingJamaah.jamaah',
                'bookingJamaah.booking.product',
                'creator',
            ])
            ->where('status', 'pending')
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhereHas('bookingJamaah', function (Builder $bj) use ($search) {
                            $bj->whereHas('jamaah', function (Builder $jamaah) use ($search) {
                                $jamaah->where('name', 'like', "%{$search}%")
                                    ->orWhere('code', 'like', "%{$search}%")
                                    ->orWhere('nik', 'like', "%{$search}%");
                            })->orWhereHas('booking', function (Builder $booking) use ($search) {
                                $booking->where('code', 'like', "%{$search}%");
                            });
                        });
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => Payment::where('status', 'pending')->count(),
            'dp' => Payment::where('status', 'pending')->where('payment_type', 'dp')->count(),
            'cicilan' => Payment::where('status', 'pending')->where('payment_type', 'cicilan')->count(),
            'refund' => Payment::where('status', 'pending')->where('payment_type', 'refund')->count(),
            'amount' => (float) Payment::where('status', 'pending')->sum('amount'),
        ];

        return view('finances.verification.index', compact('payments', 'summary', 'search'));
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

        return view('finances.verification.show', [
            'payment' => $payment,
            'bookingJamaah' => $payment->bookingJamaah,
        ]);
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
                    $incoming = (float) $bookingJamaah->payments
                        ->where('status', 'verified')
                        ->whereIn('payment_type', ['dp', 'cicilan', 'pelunasan'])
                        ->sum('amount');

                    $reservedRefund = (float) $bookingJamaah->payments
                        ->whereIn('status', ['pending', 'verified'])
                        ->where('payment_type', 'refund')
                        ->reject(fn ($item) => $item->id === $lockedPayment->id)
                        ->sum('amount');

                    if ((float) $lockedPayment->amount > max(0, $incoming - $reservedRefund)) {
                        throw new \DomainException('Saldo pembayaran tidak mencukupi untuk refund ini.');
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
                $this->syncJamaahStatus($bookingJamaah);

                return true;
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if (!$result) {
            return back()->with('error', 'Pembayaran sudah diproses sebelumnya.');
        }

        return redirect()
            ->route('finances.verification.show', $payment)
            ->with('success', 'Pembayaran berhasil diverifikasi.');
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

            $lockedPayment->update([
                'status' => 'rejected',
                'notes' => $validated['notes'],
            ]);

            return true;
        });

        if (!$result) {
            return back()->with('error', 'Pembayaran sudah diproses sebelumnya.');
        }

        return redirect()
            ->route('finances.verification.index')
            ->with('success', 'Pembayaran berhasil ditolak.');
    }

    private function syncJamaahStatus(BookingJamaah $bookingJamaah): void
    {
        $bookingJamaah->load('jamaah', 'payments');

        $jamaah = $bookingJamaah->jamaah;

        if (!$jamaah || $jamaah->status === 'alumni') {
            return;
        }

        $payments = $bookingJamaah->payments
            ->where('status', 'verified');

        $incoming = (float) $payments
            ->whereIn('payment_type', ['dp', 'cicilan', 'pelunasan'])
            ->sum('amount');

        $refund = (float) $payments
            ->where('payment_type', 'refund')
            ->sum('amount');

        $netPaid = max(0, $incoming - $refund);

        if ($refund > 0 && $netPaid <= 0) {
            $paymentStatus = 'refund';
        } elseif ($netPaid <= 0) {
            $paymentStatus = '-';
        } elseif ($netPaid >= (float) $bookingJamaah->booking->total_amount) {
            $paymentStatus = 'lunas';
        } elseif ($payments->where('payment_type', 'cicilan')->isNotEmpty()) {
            $paymentStatus = 'angsuran';
        } else {
            $paymentStatus = 'dp';
        }

        $jamaah->update([
            'payment_status' => $paymentStatus,
            'status' => $netPaid > 0 ? 'jamaah' : 'prospek',
        ]);
    }

    private function syncBookingPaymentSummary(Booking $booking): void
    {
        $paidAmount = (float) DB::table('payments')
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

        $totalAmount = (float) $booking->total_amount;

        $booking->forceFill([
            'paid_amount' => $paidAmount,
            'remaining_amount' => max(0, $totalAmount - $paidAmount),
            'payment_status' => match (true) {
                $paidAmount <= 0 => 'unpaid',
                $totalAmount > 0 && $paidAmount >= $totalAmount => 'paid',
                default => 'partial',
            },
        ])->save();
    }
}
