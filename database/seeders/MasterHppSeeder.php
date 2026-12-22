<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterHppSeeder extends Seeder
{
    public function run(): void
    {
        $components = [
            ['code' => 'tiket_pesawat', 'name' => 'Tiket Pesawat', 'category' => 'Tiket Pesawat', 'unit' => 'Pax'],
            ['code' => 'hotel_madinah', 'name' => 'Hotel Madinah', 'category' => 'Hotel', 'unit' => 'Kamar / malam'],
            ['code' => 'hotel_makkah', 'name' => 'Hotel Makkah', 'category' => 'Hotel', 'unit' => 'Kamar / malam'],
            ['code' => 'visa_only', 'name' => 'Visa Only', 'category' => 'Visa', 'unit' => 'Pax'],
            ['code' => 'bus_ksa_visa_package', 'name' => 'Bus KSA (Visa Package)', 'category' => 'Visa', 'unit' => 'Pax'],
            ['code' => 'la_saudi', 'name' => 'LA Saudi', 'category' => 'LA Saudi', 'unit' => 'Pax'],
            ['code' => 'muthowwif', 'name' => 'Muthowwif', 'category' => 'LA Saudi', 'unit' => 'Hari'],
            ['code' => 'tambahan_bus_city_tour', 'name' => 'Tambahan Bus City Tour', 'category' => 'City Tour', 'unit' => 'Group'],
            ['code' => 'makan_tambahan_city_tour', 'name' => 'Biaya Makan Tambahan City Tour', 'category' => 'City Tour', 'unit' => 'Pax'],
            ['code' => 'kereta_cepat_haramain', 'name' => 'Kereta Cepat Haramain', 'category' => 'Transport Saudi', 'unit' => 'Pax'],
            ['code' => 'tasreh_roudhoh', 'name' => 'Tasreh Roudhoh', 'category' => 'Transport Saudi', 'unit' => 'Pax'],
            ['code' => 'transport_lokal', 'name' => 'Transport Lokal', 'category' => 'Transport Lokal', 'unit' => 'Group'],
            ['code' => 'hotel_transit_bandara', 'name' => 'Hotel Transit Bandara', 'category' => 'Transport Lokal', 'unit' => 'Group'],
            ['code' => 'handling_bandara_indonesia', 'name' => 'Handling Bandara Indonesia', 'category' => 'Handling Indonesia', 'unit' => 'Pax'],
            ['code' => 'perlengkapan_jamaah', 'name' => 'Perlengkapan Jamaah', 'category' => 'Perlengkapan', 'unit' => 'Pax'],
            ['code' => 'manasik', 'name' => 'Manasik', 'category' => 'Perlengkapan', 'unit' => 'Pax'],
            ['code' => 'asuransi', 'name' => 'Asuransi', 'category' => 'Asuransi', 'unit' => 'Pax'],
            ['code' => 'la_wisata', 'name' => 'LA Wisata', 'category' => 'LA Wisata', 'unit' => 'Pax'],
            ['code' => 'biaya_tambahan_lainnya', 'name' => 'Biaya Tambahan Lainnya', 'category' => 'Biaya Tambahan', 'unit' => 'Pax'],
        ];

        DB::transaction(function () use ($components) {
            foreach ($components as $index => $component) {
                DB::table('master_hpp')->updateOrInsert(
                    ['code' => $component['code']],
                    [
                        'name' => $component['name'],
                        'category' => $component['category'],
                        'unit' => $component['unit'],
                        'allowed_currencies' => json_encode(['IDR', 'SAR', 'USD']),
                        'is_active' => true,
                        'sort_order' => $index + 1,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });
    }
}
