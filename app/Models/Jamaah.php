<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jamaah extends Model
{
    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'job',
        'nik',
        'birth_date',
        'gender',
        'passport_number',
        'relationship',
        'desc',
        'picture_profile',
        'picture_ktp',
        'status_berangkat',
        'status',
        'qr_code'
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function bookingJamaahs(): HasMany
    {
        return $this->hasMany(BookingJamaah::class);
    }
}
