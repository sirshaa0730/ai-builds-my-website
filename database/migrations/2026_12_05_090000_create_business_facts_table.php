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
        Schema::create('business_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('field_name', 64)->index();
            $table->string('item_key', 120)->nullable()->index();
            $table->text('extracted_value');
            $table->string('normalized_value', 500)->nullable()->index();
            $table->string('verification_status', 40)->default('ai_extracted')->index();
            $table->decimal('confidence_score', 4, 3)->nullable();
            $table->string('extraction_method', 40)->default('gemini_ai');
            $table->boolean('is_uncertain')->default(false);
            $table->text('owner_resolution_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'field_name']);
            $table->index(['business_id', 'verification_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_facts');
    }
};
