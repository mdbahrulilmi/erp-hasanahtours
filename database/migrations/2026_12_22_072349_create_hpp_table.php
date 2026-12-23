<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('master_hpp', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name');
            $table->string('category', 100);
            $table->string('unit', 50);
            $table->string('calculation_basis', 30)->default('pax');
            $table->json('allowed_currencies');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['category', 'is_active']);
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('product_hpps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();

            $table->unsignedInteger('version');

            $table->string('package_code', 100)->nullable();
            $table->string('package_name')->nullable();

            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->date('departure_date')->nullable();

            $table->unsignedInteger('target_pax')->default(35);
            $table->unsignedInteger('nights_madinah')->default(0);
            $table->unsignedInteger('nights_makkah')->default(0);
            $table->unsignedInteger('muthawwif_days')->default(0);
            $table->unsignedInteger('foc_pax')->default(0);

            $table->string('hotel_madinah')->nullable();
            $table->string('hotel_makkah')->nullable();
            $table->string('airline')->nullable();

            $table->decimal('kurs_usd', 18, 2)->default(16000);
            $table->decimal('kurs_sar', 18, 2)->default(4300);

            $table->unsignedInteger('tl_count')->default(0);
            $table->decimal('tl_fee', 18, 2)->default(0);
            $table->decimal('tl_allowance', 18, 2)->default(0);

            $table->unsignedInteger('guide_count')->default(0);
            $table->decimal('guide_fee', 18, 2)->default(0);
            $table->decimal('guide_allowance', 18, 2)->default(0);

            $table->decimal('gross_margin_percent', 8, 2)->default(0);
            $table->unsignedBigInteger('hpp_profit_rounding')->default(10000);
            $table->unsignedBigInteger('publish_rounding')->default(10000);

            $table->decimal('hpp_total', 20, 2)->default(0);
            $table->decimal('estimated_hpp', 20, 2)->default(0);

            $table->decimal('price_quinta', 20, 2)->default(0);
            $table->decimal('price_quad', 20, 2)->default(0);
            $table->decimal('price_triple', 20, 2)->default(0);
            $table->decimal('price_double', 20, 2)->default(0);

            $table->json('hpp_breakdown')->nullable();

            $table->string('status', 50)->default('draft');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('approval_notes')->nullable();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();

            $table->unique(['product_id', 'version']);
            $table->index(['product_id', 'status']);
            $table->index(['departure_date', 'status']);
            $table->index('requested_by');
        });

        Schema::create('product_hpp_components', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_hpp_id')
                ->constrained('product_hpps')
                ->cascadeOnDelete();

            $table->foreignId('master_hpp_id')
                ->nullable()
                ->constrained('master_hpp')
                ->nullOnDelete();

            $table->string('component_code', 100)->nullable();
            $table->string('component_name');
            $table->string('category', 100)->nullable();

            $table->boolean('is_active')->default(true);
            $table->decimal('quantity', 15, 2)->default(0);
            $table->string('unit', 50)->nullable();

            $table->decimal('rate', 20, 2)->default(0);
            $table->string('currency', 10)->default('IDR');
            $table->decimal('exchange_rate', 18, 2)->default(1);

            $table->decimal('rate_idr', 20, 2)->default(0);
            $table->decimal('subtotal', 20, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('product_hpp_id');
            $table->index('master_hpp_id');
            $table->index(['product_hpp_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_hpp_components');
        Schema::dropIfExists('product_hpps');
        Schema::dropIfExists('master_hpp');
    }
};
