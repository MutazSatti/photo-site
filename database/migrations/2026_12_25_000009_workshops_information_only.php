<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $section = DB::table('sections')->where('slug', 'workshops')->value('id');
        if ($section === null) {
            return;
        }

        DB::table('posts')->where('section_id', $section)->update([
            'price' => null,
            'duration' => null,
            'updated_at' => now(),
        ]);

        $post = DB::table('posts')->where('section_id', $section)
            ->where('slug', 'warshat-asasiyat-altaswir')->first();
        if ($post) {
            DB::table('posts')->where('id', $post->id)->update([
                'excerpt' => str_replace('ورشة عملية لمدة يومين', 'ورشة عملية', $post->excerpt ?? ''),
                'body' => str_replace('هذه الورشة تحلّ هذه العقدة في يومين.', 'هذه الورشة تساعد على فهم هذه العلاقة عمليًا.', $post->body ?? ''),
                'seo_description' => $post->seo_description === null ? null : str_replace('لمدة يومين', '', $post->seo_description),
            ]);
        }

        foreach (['sync.payload', 'sync.manifest', 'feed.sitemap', 'feed.llms'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        // Do not restore publicly withdrawn prices or durations.
    }
};
