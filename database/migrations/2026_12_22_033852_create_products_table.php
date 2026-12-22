<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title');
            $table->string('category', 60);
            $table->unsignedSmallInteger('duration_days')->default(9);
            $table->date('departure_date')->nullable();

            // Penerbangan
            $table->string('airline', 100)->nullable();
            $table->string('departure_city', 100)->nullable();
            $table->string('arrival_city', 100)->nullable();
            $table->string('flight_code', 40)->nullable();

            // Kuota / Slot
            $table->unsignedInteger('quota')->default(40);
            $table->unsignedInteger('filled_slot')->default(0);

            // HPP & Harga Jual per Tipe Kamar
            $table->decimal('price_infant', 15, 2)->default(0);
            $table->decimal('price_quinta', 15, 2)->default(0);
            $table->decimal('price_quad', 15, 2)->default(0);
            $table->decimal('price_triple', 15, 2)->default(0);
            $table->decimal('price_double', 15, 2)->default(0);
            $table->decimal('price_equipment', 15, 2)->default(0);

            // Detail Tambahan (JSON)
            $table->json('hotels')->nullable();
            $table->json('hpp_breakdown')->nullable();

            // Media & Dokumen
            $table->string('image_url')->nullable();
            $table->string('itinerary_url')->nullable();

            $table->string('status', 30)->default('draft');
            $table->boolean('is_catalog_published')->default(false);

            $table->text('notes')->nullable();
            $table->text('approval_notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->json('published')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
