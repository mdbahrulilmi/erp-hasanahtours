<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BookingJamaah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\Payment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Models\Jamaah;
use Illuminate\Support\Facades\Storage;

class JamaahController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->query('q', ''));
        $kategori = $request->query('kategori', 'all');

        $paymentSummary = DB::table('payments')
            ->select('booking_jamaah_id')
            ->selectRaw("
                SUM(
                    CASE
                        WHEN payment_type IN ('dp', 'cicilan', 'pelunasan')
                        THEN amount
                        ELSE 0
                    END
                ) AS total_pembayaran
            ")
            ->selectRaw("
                SUM(
                    CASE
                        WHEN payment_type = 'refund'
                        THEN amount
                        ELSE 0
                    END
                ) AS total_refund
            ")
            ->where('status', 'verified')
            ->groupBy('booking_jamaah_id');

        $query = BookingJamaah::query()
            ->select([
                'booking_jamaahs.id',
                'booking_jamaahs.booking_id',
                'booking_jamaahs.jamaah_id',
                'booking_jamaahs.type',
                'booking_jamaahs.status',
            ])
            ->leftJoinSub(
                $paymentSummary,
                'payment_summary',
                function ($join) {
                    $join->on(
                        'payment_summary.booking_jamaah_id',
                        '=',
                        'booking_jamaahs.id'
                    );
                }
            )
            ->addSelect([
                'total_pembayaran' => DB::raw(
                    'COALESCE(payment_summary.total_pembayaran, 0)'
                ),
                'total_refund' => DB::raw(
                    'COALESCE(payment_summary.total_refund, 0)'
                ),
            ])
            ->with([
                'jamaah:id,code,name,phone,gender',
                'booking:id,code,customer_name,product_id,total_amount',
                'booking.product',
            ]);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('jamaah', function ($jamaah) use ($search) {
                    $jamaah->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('passport_number', 'like', "%{$search}%");
                })->orWhereHas('booking', function ($booking) use ($search) {
                    $booking->where('code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%");
                });
            });
        }

        $statusQuery = clone $query;

        $statusQuery
            ->join('bookings as status_bookings', 'status_bookings.id', '=', 'booking_jamaahs.booking_id');

        $paidExpression = '(
            COALESCE(payment_summary.total_pembayaran, 0)
            - COALESCE(payment_summary.total_refund, 0)
        )';

        $priceExpression = 'COALESCE(status_bookings.total_amount, 0)';

        $counts = [
            'all' => (clone $query)->count('booking_jamaahs.id'),

            'prospek' => (clone $statusQuery)
                ->whereRaw("$paidExpression <= 0")
                ->count('booking_jamaahs.id'),

            'dp' => (clone $statusQuery)
                ->whereRaw("$paidExpression > 0")
                ->whereRaw("($priceExpression <= 0 OR $paidExpression < $priceExpression)")
                ->count('booking_jamaahs.id'),

            'lunas' => (clone $statusQuery)
                ->whereRaw("$priceExpression > 0")
                ->whereRaw("$paidExpression >= $priceExpression")
                ->count('booking_jamaahs.id'),
        ];

        if (in_array($kategori, ['prospek', 'dp', 'lunas'], true)) {
            $query->join(
                'bookings as filter_bookings',
                'filter_bookings.id',
                '=',
                'booking_jamaahs.booking_id'
            );

            $filterPrice = 'COALESCE(filter_bookings.total_amount, 0)';

            match ($kategori) {
                'prospek' => $query->whereRaw("$paidExpression <= 0"),

                'dp' => $query
                    ->whereRaw("$paidExpression > 0")
                    ->whereRaw("($filterPrice <= 0 OR $paidExpression < $filterPrice)"),

                'lunas' => $query
                    ->whereRaw("$filterPrice > 0")
                    ->whereRaw("$paidExpression >= $filterPrice"),
            };
        }

        $jamaahs = $query
            ->latest('booking_jamaahs.id')
            ->paginate(15)
            ->withQueryString();

        return view('customers.jamaahs.index', compact(
            'jamaahs',
            'counts',
            'search',
            'kategori'
        ));
    }

    public function show(int $id): View
    {
        $jamaah = BookingJamaah::query()
            ->with([
                'jamaah',
                'booking.product',
                'payments' => function ($query) {
                    $query->with(['verifier', 'creator'])
                        ->latest('paid_at')
                        ->latest('id');
                },
            ])
            ->findOrFail($id);

        $payments = $jamaah->payments;

        $totalPembayaran = (float) $payments
            ->where('status', 'verified')
            ->whereIn('payment_type', ['dp', 'cicilan', 'pelunasan'])
            ->sum('amount');

        $totalRefund = (float) $payments
            ->where('status', 'verified')
            ->where('payment_type', 'refund')
            ->sum('amount');

        $totalPaid = max(0, $totalPembayaran - $totalRefund);

        $booking = $jamaah->booking;

        $totalTagihan = (float) ($booking?->total_amount ?? 0);

        $sisaTagihan = max(0, $totalTagihan - $totalPaid);

        $paymentStatus = match (true) {
            $totalPaid <= 0 => 'prospek',
            $totalTagihan > 0 && $totalPaid >= $totalTagihan => 'lunas',
            default => 'dp',
        };

        return view('customers.jamaahs.show', compact(
            'jamaah',
            'payments',
            'totalPembayaran',
            'totalRefund',
            'totalPaid',
            'totalTagihan',
            'sisaTagihan',
            'paymentStatus'
        ));
    }

    public function editDocuments(int $id): View
    {
        $jamaah = BookingJamaah::with([
            'jamaah',
            'booking.product',
        ])->findOrFail($id);

        if (!$jamaah->jamaah) {
            abort(404, 'Data jamaah tidak ditemukan.');
        }

        return view('customers.jamaahs.documents', compact('jamaah'));
    }

    public function updateDocuments(Request $request, int $id)
    {
        $bookingJamaah = BookingJamaah::with('jamaah')->findOrFail($id);
        $jamaah = $bookingJamaah->jamaah;

        if (!$jamaah) {
            abort(404, 'Data jamaah tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16'],
            'gender' => ['nullable', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'job' => ['nullable', 'string', 'max:100'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'relationship' => ['nullable', 'string', 'max:50'],
            'desc' => ['nullable', 'string'],
            'picture_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'picture_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            ...array_fill_keys(Jamaah::KTP_FIELDS, ['nullable', 'string', 'max:255']),
        ]);

        // Semua input teks; file diproses terpisah
        $data = collect($validated)->except(['picture_ktp', 'picture_profile'])->all();

        $oldFiles = [];
        $newFiles = [];

        try {
            foreach (['picture_ktp' => 'jamaahs/ktp', 'picture_profile' => 'jamaahs/profile'] as $field => $folder) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store($folder, 'public');

                    if (!$path) {
                        throw new \RuntimeException("Gagal menyimpan file {$field}.");
                    }

                    $data[$field] = $newFiles[] = $path;
                    $oldFiles[] = $jamaah->{$field};
                }
            }

            DB::transaction(fn () => $jamaah->update($data));
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($newFiles);
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui dokumen jamaah.');
        }

        // File lama dihapus setelah data berhasil tersimpan
        Storage::disk('public')->delete(array_filter($oldFiles));

        return redirect()
            ->route('customers.jamaahs.show', $bookingJamaah->id)
            ->with('success', 'Dokumen dan identitas jamaah berhasil diperbarui.');
    }

    public function ocr(Request $request)
    {
        $request->validate([
            'ktp' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        /*
        * Integrasi OCR diletakkan di sini.
        *
        * Format respons yang dibutuhkan halaman:
        * {
        *   "success": true,
        *   "data": {
        *     "name": "NAMA JAMAAH",
        *     "nik": "1234567890123456",
        *     "gender": "L",
        *     "birth_place": "YOGYAKARTA",
        *     "birth_date": "1990-01-01"
        *   }
        * }
        */

        return response()->json([
            'success' => false,
            'message' => 'Layanan OCR belum dikonfigurasi.',
        ], 501);
    }

}
