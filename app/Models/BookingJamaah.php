<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingJamaah extends Model
{
    protected $fillable = [
        'booking_id',
        'jamaah_id',
        'type',
        'status',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function jamaah(): BelongsTo
    {
        return $this->belongsTo(Jamaah::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class)
            ->where('status', 'verified');
    }

    public function getTotalPaidAttribute(): float
    {
        return (float) $this->verifiedPayments()
            ->whereIn('payment_type', [
                'dp',
                'cicilan',
                'pelunasan',
            ])
            ->sum('amount')
            -
            (float) $this->verifiedPayments()
                ->where('payment_type', 'refund')
                ->sum('amount');
    }
}
