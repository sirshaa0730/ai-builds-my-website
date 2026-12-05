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
        Schema::create('clarification_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('question_type', 40)->index();
            $table->string('field_name', 64)->nullable()->index();
            $table->string('item_key', 120)->nullable();
            $table->foreignId('related_business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->text('question_text');
            $table->json('options_json')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->text('owner_answer')->nullable();
            $table->foreignId('selected_fact_id')->nullable()->constrained('business_facts')->nullOnDelete();
            $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });

        Schema::create('clarification_question_fact', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clarification_question_id')->constrained('clarification_questions')->cascadeOnDelete();
            $table->foreignId('business_fact_id')->constrained('business_facts')->cascadeOnDelete();

            $table->unique(['clarification_question_id', 'business_fact_id'], 'clarification_question_fact_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clarification_question_fact');
        Schema::dropIfExists('clarification_questions');
    }
};
