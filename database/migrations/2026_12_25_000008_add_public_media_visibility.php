<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->boolean('is_public')->default(true);
        });

        // The portfolio owner requested these photos be excluded from public display.
        // Retain their original files and association with the project.
        DB::table('media')->whereIn('original_name', [
            'faaliyat-20240612-1.webp',
        ])->update(['is_public' => false, 'updated_at' => now()]);

        foreach (['sync.payload', 'sync.manifest', 'feed.sitemap', 'feed.llms'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('is_public');
        });

        foreach (['sync.payload', 'sync.manifest', 'feed.sitemap', 'feed.llms'] as $key) {
            Cache::forget($key);
        }
    }
};
