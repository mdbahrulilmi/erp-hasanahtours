<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->nullOnDelete();

            $table->string('code', 40)->unique();
            $table->string('booking_source', 50)->default('internal');

            $table->string('customer_name');
            $table->string('customer_gender', 20)->default('Laki-Laki');
            $table->string('phone_country_code', 8)->default('+62');
            $table->string('customer_phone', 25);
            $table->string('customer_email')->nullable();

            $table->string('marketing_ref')->nullable();

            $table->foreignId('marketing_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('departure_code')->nullable();
            $table->string('departure_label')->nullable();
            $table->date('departure_date')->nullable();

            $table->string('room_type', 20)->default('QUAD');
            $table->unsignedSmallInteger('pax')->default(1);

            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('additional_amount')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);

            $table->string('payment_status', 30)->default('DP');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->unsignedBigInteger('remaining_amount')->default(0);

            $table->string('document_status', 30)->default('Belum Lengkap');
            $table->string('status', 30)->default('pending');

            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('product_id');
            $table->index('customer_name');
            $table->index('customer_phone');
            $table->index('departure_date');
            $table->index('payment_status');
            $table->index('document_status');
            $table->index('status');
            $table->index(['created_by', 'created_at']);
            $table->index(['product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
