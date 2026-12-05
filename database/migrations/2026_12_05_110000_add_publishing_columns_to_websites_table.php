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
            $table->unsignedInteger('published_version')->default(0)->after('generated_at');
            $table->json('published_snapshot')->nullable()->after('published_version');
            $table->timestamp('published_at')->nullable()->index()->after('published_snapshot');
            $table->timestamp('last_unpublished_at')->nullable()->after('published_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropIndex(['published_at']);
            $table->dropColumn([
                'published_version',
                'published_snapshot',
                'published_at',
                'last_unpublished_at',
            ]);
        });
    }
};
