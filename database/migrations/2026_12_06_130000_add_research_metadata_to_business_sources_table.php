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
        Schema::table('business_sources', function (Blueprint $table): void {
            $table->string('page_title', 500)->nullable()->after('source_url');
            $table->string('discovery_origin', 32)->default('manual')->after('page_title')->index();
            $table->string('discovery_provider', 60)->nullable()->after('discovery_origin');
            $table->string('search_query', 500)->nullable()->after('discovery_provider');
            $table->string('identity_status', 32)->default('confirmed')->after('search_query')->index();
            $table->json('provider_metadata')->nullable()->after('identity_status');
            $table->timestamp('retrieved_at')->nullable()->after('processed_at');
        });

        Schema::table('clarification_questions', function (Blueprint $table): void {
            $table->foreignId('business_source_id')
                ->nullable()
                ->after('related_business_id')
                ->constrained('business_sources')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clarification_questions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('business_source_id');
        });

        Schema::table('business_sources', function (Blueprint $table): void {
            $table->dropColumn([
                'page_title',
                'discovery_origin',
                'discovery_provider',
                'search_query',
                'identity_status',
                'provider_metadata',
                'retrieved_at',
            ]);
        });
    }
};
