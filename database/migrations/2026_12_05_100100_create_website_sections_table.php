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
        Schema::create('website_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained('websites')->cascadeOnDelete();
            $table->string('section_type', 40)->index();
            $table->string('heading')->nullable();
            $table->string('subheading', 500)->nullable();
            $table->text('body_content')->nullable();
            $table->json('content_data')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->string('generation_status', 32)->default('generated');
            $table->boolean('is_manually_edited')->default(false);
            $table->timestamps();

            $table->index(['website_id', 'display_order']);
            $table->index(['website_id', 'section_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_sections');
    }
};
