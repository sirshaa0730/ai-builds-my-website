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
        Schema::table('websites', function (Blueprint $table) {
            $table->text('design_brief')->nullable()->after('template_identifier');
            $table->json('navigation_config')->nullable()->after('generated_content');
        });

        Schema::table('website_sections', function (Blueprint $table) {
            $table->string('layout_variant', 48)->nullable()->index()->after('section_type');
            $table->json('style_config')->nullable()->after('content_data');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('website_sections', function (Blueprint $table) {
            $table->dropIndex(['layout_variant']);
            $table->dropColumn(['layout_variant', 'style_config']);
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn(['design_brief', 'navigation_config']);
        });
    }
};
