<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jamaah extends Model
{
    public const KTP_FIELDS = [
        'blood_type',
        'religion',
        'marital_status',
        'nationality',
        'valid_until',
        'address',
        'rt_rw',
        'village',
        'district',
        'city',
        'province',
        'issued_city',
        'issued_date',
        'region_code',
        'father_name',
        'mother_name',
    ];

    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'job',
        'nik',
        'birth_place',
        'birth_date',
        'gender',
        'passport_number',
        'desc',
        'picture_profile',
        'picture_ktp',
        'status_berangkat',
        'status',
        'qr_code',
        'picture_kk',
        ...self::KTP_FIELDS,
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
