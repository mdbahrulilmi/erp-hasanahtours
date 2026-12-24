<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'code',
        'booking_source',
        'customer_name',
        'customer_gender',
        'phone_country_code',
        'customer_phone',
        'customer_email',
        'marketing_ref',
        'marketing_id',
        'branch_name',
        'departure_code',
        'departure_label',
        'departure_date',
        'room_type',
        'pax',
        'subtotal',
        'discount_amount',
        'additional_amount',
        'total_amount',
        'payment_status',
        'paid_amount',
        'remaining_amount',
        'document_status',
        'status',
        'notes',
        'internal_notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function marketing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketing_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function jamaahs(): HasMany
    {
        return $this->hasMany(BookingJamaah::class, 'booking_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'booking_id');
    }

    public function verifiedPayments(): HasMany
    {
        return $this->payments()->where('status', 'verified');
    }
}
