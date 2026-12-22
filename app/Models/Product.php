<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'hotels' => 'array',
            'hpp_breakdown' => 'array',
            'hpp_components' => 'array',
            'departure_date' => 'date',
            'is_catalog_published' => 'boolean',
            'published' => 'boolean',
        ];
    }
}
