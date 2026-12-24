<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::with([
            'booking.product',
            'creator',
            'verifier',
        ])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhereHas('booking', function ($booking) use ($search) {
                            $booking->where('code', 'like', "%{$search}%")
                                ->orWhere('customer_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->payment_type, fn ($query, $type) => $query->where('payment_type', $type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => Payment::count(),
            'pending' => Payment::where('status', 'pending')->count(),
            'verified' => Payment::where('status', 'verified')->count(),
            'rejected' => Payment::where('status', 'rejected')->count(),
            'total_received' => Payment::where('status', 'verified')->sum('amount'),
        ];

        return view('payments.index', compact('payments', 'summary'));
    }

    public function create()
    {
        $bookings = Booking::with('product')
            ->whereIn('status', ['pending', 'confirmed', 'active'])
            ->latest()
            ->get();

        return view('payments.create', compact('bookings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'payment_type' => [
                'required',
                Rule::in(['dp', 'cicilan', 'pelunasan']),
            ],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_channel' => ['nullable', 'string', 'max:50'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $proofPath = null;

        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('payments', 'public');
        }

        try {
            $payment = DB::transaction(function () use ($validated, $proofPath) {
                $booking = Booking::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['booking_id']);

                $paidAmount = $booking->payments()
                    ->where('status', 'verified')
                    ->sum('amount');

                $pendingAmount = $booking->payments()
                    ->where('status', 'pending')
                    ->sum('amount');

                $remainingAmount = max(
                    0,
                    (float) $booking->total - (float) $paidAmount - (float) $pendingAmount
                );

                if ((float) $validated['amount'] > $remainingAmount) {
                    throw new \DomainException('Nominal pembayaran melebihi sisa tagihan.');
                }

                if (
                    $validated['payment_type'] === 'pelunasan'
                    && (float) $validated['amount'] != $remainingAmount
                ) {
                    throw new \DomainException('Nominal pelunasan harus sama dengan sisa tagihan.');
                }

                if ($validated['payment_type'] === 'dp') {
                    $hasDp = $booking->payments()
                        ->where('payment_type', 'dp')
                        ->whereIn('status', ['pending', 'verified'])
                        ->exists();

                    if ($hasDp) {
                        throw new \DomainException('Pembayaran DP untuk booking ini sudah pernah dicatat.');
                    }
                }

                return $booking->payments()->create([
                    'code' => 'PAY-' . now()->format('ymd') . '-' . strtoupper(Str::random(6)),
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

            return back()->withInput()->withErrors([
                'amount' => $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            if ($proofPath) {
                Storage::disk('public')->delete($proofPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', 'Pembayaran berhasil dicatat dan menunggu verifikasi.');
    }

    public function show(Payment $payment)
    {
        $payment->load([
            'booking.product',
            'booking.jamaahs',
            'creator',
            'verifier',
        ]);

        $paidAmount = $payment->booking->payments()
            ->where('status', 'verified')
            ->sum('amount');

        $remainingAmount = max(
            0,
            (float) $payment->booking->total - (float) $paidAmount
        );

        return view('payments.show', compact(
            'payment',
            'paidAmount',
            'remainingAmount'
        ));
    }

    public function verify(Payment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Pembayaran sudah diproses.');
        }

        DB::transaction(function () use ($payment) {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($payment->booking_id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($payment->status !== 'pending') {
                throw new \DomainException('Pembayaran sudah diproses.');
            }

            $payment->update([
                'status' => 'verified',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $paidAmount = $booking->payments()
                ->where('status', 'verified')
                ->sum('amount');

            $total = (float) $booking->total;

            $booking->forceFill([
                'paid_amount' => $paidAmount,
                'payment_status' => $paidAmount >= $total
                    ? 'paid'
                    : 'partial',
            ])->save();
        });

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function reject(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:2000'],
        ]);

        if ($payment->status !== 'pending') {
            return back()->with('error', 'Pembayaran sudah diproses.');
        }

        DB::transaction(function () use ($payment, $validated) {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($payment->booking_id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($payment->status !== 'pending') {
                throw new \DomainException('Pembayaran sudah diproses.');
            }

            $payment->update([
                'status' => 'rejected',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'notes' => $validated['notes'],
            ]);

            $paidAmount = $booking->payments()
                ->where('status', 'verified')
                ->sum('amount');

            $total = (float) $booking->total;

            $booking->forceFill([
                'paid_amount' => $paidAmount,
                'payment_status' => $paidAmount >= $total
                    ? 'paid'
                    : ($paidAmount > 0 ? 'partial' : 'unpaid'),
            ])->save();
        });

        return back()->with('success', 'Pembayaran berhasil ditolak.');
    }
}
