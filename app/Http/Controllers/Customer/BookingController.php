<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingJamaah;
use App\Models\Jamaah;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $query = Booking::query()
            ->with('product')
            ->withCount([
                'jamaahs as jamaahs_prospek_count' => function ($query) {
                    $query->where('status', 'prospek');
                },
                'jamaahs as jamaahs_dp_count' => function ($query) {
                    $query->whereHas('payments', function ($payment) {
                        $payment->where('status', 'verified')
                            ->whereIn('payment_type', [
                                'dp',
                                'cicilan',
                            ]);
                    });
                },
                'jamaahs as jamaahs_lunas_count' => function ($query) {
                    $query->whereHas('payments', function ($payment) {
                        $payment->where('status', 'verified')
                            ->where('payment_type', 'pelunasan');
                    });
                },
                'jamaahs as jamaahs_total_count',
            ]);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($product) use ($search) {
                        $product->where('title', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $countsQuery = clone $query;

        $counts = [
            'all' => (clone $countsQuery)->count(),

            'prospek' => (clone $countsQuery)
                ->whereDoesntHave('jamaahs.payments', function ($payment) {
                    $payment->where('status', 'verified')
                        ->whereIn('payment_type', [
                            'dp',
                            'cicilan',
                            'pelunasan',
                        ]);
                })
                ->count(),

            'dp' => (clone $countsQuery)
                ->whereHas('jamaahs.payments', function ($payment) {
                    $payment->where('status', 'verified')
                        ->whereIn('payment_type', [
                            'dp',
                            'cicilan',
                        ]);
                })
                ->count(),

            'lunas' => (clone $countsQuery)
                ->whereHas('jamaahs.payments', function ($payment) {
                    $payment->where('status', 'verified')
                        ->where('payment_type', 'pelunasan');
                })
                ->count(),
        ];

        $kategori = $request->input('kategori', 'all');

        if ($kategori === 'prospek') {
            $query->whereDoesntHave('jamaahs.payments', function ($payment) {
                $payment->where('status', 'verified')
                    ->whereIn('payment_type', [
                        'dp',
                        'cicilan',
                        'pelunasan',
                    ]);
            });
        } elseif ($kategori === 'dp') {
            $query->whereHas('jamaahs.payments', function ($payment) {
                $payment->where('status', 'verified')
                    ->whereIn('payment_type', [
                        'dp',
                        'cicilan',
                    ]);
            });
        } elseif ($kategori === 'lunas') {
            $query->whereHas('jamaahs.payments', function ($payment) {
                $payment->where('status', 'verified')
                    ->where('payment_type', 'pelunasan');
            });
        }

        $bookings = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('customers.bookings.index', compact(
            'bookings',
            'kategori',
            'counts'
        ));
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'product',
            'jamaahs.jamaah',
            'jamaahs.payments' => function ($query) {
                $query->with(['verifier', 'creator'])
                    ->latest('id');
            },
        ]);

        return view('customers.bookings.show', compact('booking'));
    }

    public function create(): View
    {
        $products = Product::query()
            ->whereIn('status', [
                'approved',
                'published',
                'disetujui',
            ])
            ->latest('id')
            ->get();

        return view('customers.bookings.create', compact('products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(function ($query) {
                    $query->whereIn('status', [
                        'approved',
                        'published',
                        'disetujui',
                    ]);
                }),
            ],
            'customer_name' => [
                'required',
                'string',
                'max:150',
            ],
            'customer_gender' => [
                'required',
                Rule::in(['L', 'P']),
            ],
            'phone_country_code' => [
                'required',
                'string',
                'max:5',
                'regex:/^\+?[0-9]{1,4}$/',
            ],
            'customer_phone' => [
                'required',
                'string',
                'min:8',
                'max:20',
            ],
            'customer_email' => [
                'nullable',
                'email',
                'max:150',
            ],
            'marketing_ref' => [
                'nullable',
                'string',
                'max:255',
            ],
            'marketing_partner_ref' => [
                'nullable',
                'string',
                'max:255',
            ],
            'room_type' => [
                'required',
                Rule::in([
                    'QUINTA',
                    'QUAD',
                    'TRIPLE',
                    'DOUBLE',
                ]),
            ],
            'jamaahs' => [
                'required',
                'array',
                'min:1',
                'max:50',
            ],
            'jamaahs.*.type' => [
                'required',
                Rule::in([
                    'Dewasa',
                    'Anak',
                    'Bayi',
                ]),
            ],
            'jamaahs.*.name' => [
                'required',
                'string',
                'max:150',
            ],
            'jamaahs.*.phone' => [
                'required',
                'string',
                'min:8',
                'max:20',
            ],
            'jamaahs.*.gender' => [
                'required',
                Rule::in(['L', 'P']),
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'product_id.required' => 'Silakan pilih paket perjalanan.',
            'product_id.exists' => 'Paket perjalanan tidak tersedia atau belum disetujui.',
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_gender.required' => 'Jenis kelamin pemesan wajib dipilih.',
            'customer_gender.in' => 'Jenis kelamin pemesan tidak valid.',
            'phone_country_code.required' => 'Kode negara nomor telepon wajib diisi.',
            'phone_country_code.regex' => 'Format kode negara tidak valid.',
            'customer_phone.required' => 'Nomor telepon wajib diisi.',
            'customer_phone.min' => 'Nomor telepon minimal 8 digit.',
            'customer_email.email' => 'Format email tidak valid.',
            'room_type.required' => 'Silakan pilih tipe kamar.',
            'room_type.in' => 'Tipe kamar tidak valid.',
            'jamaahs.required' => 'Data jamaah wajib diisi.',
            'jamaahs.array' => 'Format data jamaah tidak valid.',
            'jamaahs.min' => 'Minimal harus ada satu jamaah.',
            'jamaahs.max' => 'Maksimal 50 jamaah dalam satu booking.',
            'jamaahs.*.type.required' => 'Tipe jamaah wajib dipilih.',
            'jamaahs.*.type.in' => 'Tipe jamaah tidak valid.',
            'jamaahs.*.name.required' => 'Nama jamaah wajib diisi.',
            'jamaahs.*.phone.required' => 'Nomor WhatsApp jamaah wajib diisi.',
            'jamaahs.*.phone.min' => 'Nomor WhatsApp jamaah minimal 8 digit.',
            'jamaahs.*.gender.required' => 'Jenis kelamin jamaah wajib dipilih.',
            'jamaahs.*.gender.in' => 'Jenis kelamin jamaah tidak valid.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
        ]);

        $product = Product::query()
            ->whereKey($validated['product_id'])
            ->whereIn('status', [
                'approved',
                'published',
                'disetujui',
            ])
            ->firstOrFail();

        $roomType = $validated['room_type'];
        $unitPrice = $this->resolveUnitPrice($product, $roomType);

        if ($unitPrice <= 0) {
            throw ValidationException::withMessages([
                'room_type' => 'Harga untuk tipe kamar ini belum tersedia.',
            ]);
        }

        $jamaahs = collect($validated['jamaahs'])
            ->map(function (array $jamaah) {
                $phone = ltrim(preg_replace('/\D+/', '', $jamaah['phone']) ?? '', '0');

                return [
                    'type' => $jamaah['type'],
                    'name' => trim($jamaah['name']),
                    'phone' => $phone !== '' ? $phone : null,
                    'gender' => $jamaah['gender'],
                ];
            })
            ->values();

        $pax = $jamaahs->count();

        $cleanPhone = ltrim(
            preg_replace('/\D+/', '', $validated['customer_phone']) ?? '',
            '0'
        );

        if ($cleanPhone === '') {
            throw ValidationException::withMessages([
                'customer_phone' => 'Nomor telepon tidak valid.',
            ]);
        }

        $subtotal = $unitPrice * $pax;
        $discount = 0;
        $additional = 0;
        $totalAmount = max(0, $subtotal - $discount + $additional);
        $marketingRef = $validated['marketing_ref'] ?? $validated['marketing_partner_ref'] ?? null;

        $booking = DB::transaction(function () use (
            $validated,
            $product,
            $roomType,
            $jamaahs,
            $pax,
            $cleanPhone,
            $marketingRef,
            $subtotal,
            $discount,
            $additional,
            $totalAmount
        ) {
            $bookingCode = $this->generateBookingCode();

            $booking = Booking::create([
                'product_id' => $product->id,
                'code' => $bookingCode,
                'booking_source' => 'internal',

                'customer_name' => trim($validated['customer_name']),
                'customer_gender' => $validated['customer_gender'],
                'phone_country_code' => $validated['phone_country_code'],
                'customer_phone' => $cleanPhone,
                'customer_email' => $validated['customer_email'] ?? null,
                'marketing_ref' => $marketingRef,

                'room_type' => $roomType,
                'pax' => $pax,

                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'additional_amount' => $additional,
                'total_amount' => $totalAmount,

                'payment_status' => 'Belum Bayar',
                'paid_amount' => 0,
                'remaining_amount' => $totalAmount,

                'document_status' => 'Belum Lengkap',
                'status' => 'Menunggu Konfirmasi',

                'notes' => $validated['notes'] ?? null,

                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            foreach ($jamaahs as $index => $jamaah) {
                $masterJamaah = Jamaah::create([
                    'code' => $this->generateJamaahCode($booking->code, $index + 1),
                    'name' => $jamaah['name'],
                    'phone' => $jamaah['phone'],
                    'gender' => $jamaah['gender'],
                    'status_berangkat' => 'belum_berangkat',
                    'status' => 'prospek',
                ]);

                BookingJamaah::create([
                    'booking_id' => $booking->id,
                    'jamaah_id' => $masterJamaah->id,
                    'type' => $jamaah['type'],
                    'status' => 'prospek',
                ]);
            }

            return $booking;
        });

        return redirect()
            ->route('customers.bookings.show', $booking)
            ->with(
                'success',
                "Booking berhasil dibuat dengan kode: {$booking->code}"
            );
    }

    private function resolveUnitPrice(
        Product $product,
        string $roomType
    ): int {
        return match ($roomType) {
            'QUINTA' => (int) $product->price_quinta,
            'QUAD' => (int) $product->price_quad,
            'TRIPLE' => (int) $product->price_triple,
            'DOUBLE' => (int) $product->price_double,

            default => throw ValidationException::withMessages([
                'room_type' => 'Tipe kamar tidak valid.',
            ]),
        };
    }

    private function generateBookingCode(): string
    {
        do {
            $code = 'BK' . now()->format('ymd') . strtoupper(Str::random(5));
        } while (Booking::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    private function generateJamaahCode(string $bookingCode, int $sequence): string
    {
        return 'JM' . substr($bookingCode, 2) . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
