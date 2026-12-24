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
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('passport_number', 50)->nullable()->index();
            $table->string('relationship', 50)->nullable();
            $table->text('desc')->nullable();
            $table->string('picture_profile')->nullable();
            $table->string('picture_ktp')->nullable();
            $table->string('status_berangkat', 30)->default('belum_berangkat');
            $table->enum('payment_status', ['-', 'dp', 'angsuran', 'lunas', 'refund'])->default('-');
            $table->enum('status', ['prospek', 'jamaah', 'alumni'])->default('prospek');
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
