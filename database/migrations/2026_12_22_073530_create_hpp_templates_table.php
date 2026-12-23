
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hpp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hpp_template_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hpp_template_id')->constrained('hpp_templates')->cascadeOnDelete();
            $table->foreignId('master_hpp_id')->constrained('master_hpp')->restrictOnDelete();
            $table->boolean('active')->default(false);
            $table->decimal('rate', 18, 2)->default(0);
            $table->string('currency', 10)->default('IDR');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['hpp_template_id', 'master_hpp_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hpp_templates');
        Schema::dropIfExists('hpp_template_details');
    }
};
