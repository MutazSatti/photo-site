<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $directory = database_path('seeders/assets/site-media/portfolio-reconcile/extra');
        $json = file_get_contents($directory.'/extra.json');
        if ($json === false) {
            throw new RuntimeException('Unable to read gallery reconciliation manifest.');
        }

        $entries = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($entries, $directory) {
            foreach ($entries as $entry) {
                $post = DB::table('posts')->where('slug', $entry['slug'])->where('status', 'published')->first();
                if (! $post) {
                    continue;
                }

                // These pages already exist. Keep their current text and settings.
                // Restore only the exact five gallery images missing locally.
                foreach ($entry['images'] as $image) {
                    if ($image['source'] === 'local') {
                        DB::table('media')->where('post_id', $post->id)
                            ->where('original_name', $image['original_name'])
                            ->where('is_public', true)
                            ->update(['sort_order' => $image['sort_order']]);

                        continue;
                    }

                    foreach (array_unique(array_values($image['variants'])) as $path) {
                        $asset = $directory.'/'.basename($path);
                        $bytes = file_get_contents($asset);
                        if ($bytes === false || getimagesize($asset) === false) {
                            throw new RuntimeException('Invalid image: '.$path);
                        }
                        if (Storage::disk('public')->exists($path)) {
                            if (hash('sha256', Storage::disk('public')->get($path)) !== hash('sha256', $bytes)) {
                                throw new RuntimeException('Refusing to overwrite a different image: '.$path);
                            }
                        } else {
                            Storage::disk('public')->put($path, $bytes);
                        }
                    }

                    $existing = DB::table('media')->where('post_id', $post->id)->where('path', $image['path'])->first();
                    if ($existing) {
                        continue;
                    }

                    if ($image['is_cover']) {
                        DB::table('media')->where('post_id', $post->id)->update(['is_cover' => false]);
                    }

                    DB::table('media')->insert([
                        'post_id' => $post->id,
                        'disk' => 'public',
                        'path' => $image['path'],
                        'variants' => json_encode($image['variants'], JSON_THROW_ON_ERROR),
                        'width' => $image['width'],
                        'height' => $image['height'],
                        'size' => $image['size'],
                        'original_name' => $image['original_name'],
                        'alt' => $image['alt'],
                        'caption' => $image['caption'] ?: null,
                        'is_cover' => $image['is_cover'],
                        'is_public' => true,
                        'sort_order' => $image['sort_order'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        foreach (['sync.payload', 'sync.manifest', 'feed.sitemap', 'feed.llms'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        // Preserve the owner's original assets.
    }
};
