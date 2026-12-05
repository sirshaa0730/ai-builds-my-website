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
        Schema::create('fact_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_fact_id')->constrained('business_facts')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('business_source_id')->constrained('business_sources')->cascadeOnDelete();
            $table->text('raw_value');
            $table->text('evidence_excerpt');
            $table->string('extraction_method', 40)->default('gemini_ai');
            $table->decimal('confidence_score', 4, 3)->nullable();
            $table->boolean('is_uncertain')->default(false);
            $table->timestamps();

            $table->unique(['business_fact_id', 'business_source_id'], 'fact_evidences_fact_source_unique');
            $table->index(['business_id', 'business_source_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_evidences');
    }
};
