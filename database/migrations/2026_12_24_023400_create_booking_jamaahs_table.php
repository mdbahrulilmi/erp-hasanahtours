
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_jamaahs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->cascadeOnDelete();

            $table->foreignId('jamaah_id')
                ->constrained('jamaahs')
                ->restrictOnDelete();

            $table->string('type', 30);
            $table->string('status', 30)->default('prospek');

            $table->timestamps();

            $table->unique(['booking_id', 'jamaah_id']);
            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_jamaahs');
    }
};
