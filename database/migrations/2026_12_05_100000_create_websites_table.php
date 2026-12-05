<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('theme', 64)->default('modern_minimal')->index();
            $table->string('template_identifier', 64)->default('standard_landing');
            $table->string('status', 32)->default('draft')->index();
            $table->string('generation_status', 32)->default('pending')->index();
            $table->text('generation_error')->nullable();
            $table->json('generated_content')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
