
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
            $table->json('allowed_currencies');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_hpps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->unsignedInteger('target_pax')->default(0);
            $table->unsignedInteger('nights_madinah')->default(0);
            $table->unsignedInteger('nights_makkah')->default(0);
            $table->decimal('kurs_sar', 15, 2)->default(0);
            $table->decimal('kurs_usd', 15, 2)->default(0);
            $table->unsignedInteger('tl_count')->default(0);
            $table->decimal('tl_fee', 18, 2)->default(0);
            $table->unsignedInteger('guide_count')->default(0);
            $table->decimal('guide_fee', 18, 2)->default(0);
            $table->decimal('target_margin', 8, 2)->default(0);
            $table->unsignedInteger('rounding_step')->default(0);
            $table->decimal('hpp_total', 18, 2)->default(0);
            $table->decimal('estimated_hpp', 18, 2)->default(0);
            $table->decimal('price_quinta', 18, 2)->default(0);
            $table->decimal('price_quad', 18, 2)->default(0);
            $table->decimal('price_triple', 18, 2)->default(0);
            $table->decimal('price_double', 18, 2)->default(0);
            $table->json('hpp_breakdown')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('approval_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'version']);
            $table->index(['product_id', 'status']);
        });

        Schema::create('product_hpp_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_hpp_id')->constrained('product_hpps')->cascadeOnDelete();
            $table->foreignId('master_hpp_id')->nullable()->constrained('master_hpp')->nullOnDelete();
            $table->string('component_code', 100)->nullable();
            $table->string('component_name');
            $table->decimal('quantity', 15, 2)->default(0);
            $table->string('unit', 50)->nullable();
            $table->decimal('rate', 18, 2)->default(0);
            $table->string('currency', 10)->default('IDR');
            $table->decimal('exchange_rate', 15, 2)->default(1);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->timestamps();
            $table->index('product_hpp_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_hpp_components');
        Schema::dropIfExists('product_hpps');
        Schema::dropIfExists('master_hpp');
    }
};
