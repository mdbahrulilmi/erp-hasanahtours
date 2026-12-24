
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_jamaah_id')
                ->constrained('booking_jamaahs')
                ->cascadeOnDelete();

            $table->string('code', 50)->unique();

            $table->enum('payment_type', [
                'dp',
                'cicilan',
                'pelunasan',
                'refund',
            ]);

            $table->decimal('amount', 15, 2);

            $table->string('payment_method', 50)->nullable();
            $table->string('payment_channel', 50)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->string('proof')->nullable();

            $table->dateTime('paid_at')->nullable();

            $table->enum('status', [
                'pending',
                'verified',
                'rejected',
            ])->default('pending');

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('verified_at')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['booking_jamaah_id', 'status']);
            $table->index(['payment_type', 'status']);
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
