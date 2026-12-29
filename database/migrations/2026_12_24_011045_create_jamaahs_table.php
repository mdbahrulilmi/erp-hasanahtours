<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jamaahs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('job', 100)->nullable();
            $table->string('nik', 30)->nullable()->index();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['L', 'P'])->nullable();

            // Data KTP
            $table->string('blood_type')->nullable();
            $table->string('religion')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('nationality')->nullable();
            $table->string('valid_until')->nullable();
            $table->string('address')->nullable();
            $table->string('rt_rw')->nullable();
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('issued_city')->nullable();
            $table->string('issued_date')->nullable();
            $table->string('region_code')->nullable();

            $table->string('passport_number', 50)->nullable()->index();
            $table->text('desc')->nullable();
            $table->string('picture_profile')->nullable();
            $table->string('picture_ktp')->nullable();
            $table->string('status_berangkat', 30)->default('belum_berangkat');
            $table->enum('payment_status', ['-', 'dp', 'angsuran', 'lunas', 'refund'])->default('-');
            $table->enum('status', ['prospek', 'jamaah', 'alumni', 'batal   '])->default('prospek');
            $table->string('qr_code', 100)->nullable()->unique();
            $table->timestamps();
            $table->index('payment_status');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jamaahs');
    }
};
