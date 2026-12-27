<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        // This reconciliation is for the owner's older local database only.
        // Production already has the seven published records: never overwrite
        // its content, uploads, or subsequent administrator decisions.
        if (! app()->environment('local')) {
            return;
        }

        $directory = database_path('seeders/assets/site-media/portfolio-reconcile');
        $json = file_get_contents($directory.'/reconcile.json');
        if ($json === false) {
            throw new RuntimeException('Unable to read portfolio reconciliation manifest.');
        }

        $manifest = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $section = DB::table('sections')->where('slug', 'services')->value('id');
        if (! $section) {
            return;
        }

        DB::transaction(function () use ($manifest, $section, $directory) {
            foreach ($manifest as $entry) {
                $category = DB::table('categories')->where('section_id', $section)->where('slug', $entry['category'])->value('id');
                if (! $category) {
                    throw new RuntimeException('Missing portfolio category: '.$entry['category']);
                }

                $post = DB::table('posts')->where('category_id', $category)->where('slug', $entry['slug'])->first();
                if ($post && $post->status === 'published') {
                    continue; // Never overwrite owner-managed, already-published content.
                }

                /** @var list<array<string, mixed>> $images */
                $images = $entry['images'];
                $localImages = collect($images)->where('source', 'local')->values();
                $matched = [];
                if ($localImages->isNotEmpty()) {
                    // These four projects have existing source photos in the local draft.
                    // Do not create a text-only substitute on a fresh, unseeded database.
                    if (! $post) {
                        continue;
                    }

                    foreach ($localImages as $image) {
                        $matches = DB::table('media')->where('post_id', $post->id)
                            ->where('original_name', $image['original_name'])->get();
                        if ($matches->count() !== 1) {
                            throw new RuntimeException('Missing or ambiguous local photo: '.$image['original_name']);
                        }
                        $media = $matches->first();
                        $variants = json_decode($media->variants ?? '{}', true);
                        foreach (array_unique(array_merge([$media->path], array_values($variants))) as $path) {
                            if (! Storage::disk($media->disk ?: 'public')->exists($path)) {
                                throw new RuntimeException('Missing local image file: '.$path);
                            }
                        }
                        $matched[$image['original_name']] = $media->id;
                    }
                }

                $attributes = [
                    'section_id' => $section,
                    'category_id' => $category,
                    'slug' => $entry['slug'],
                    'title' => $entry['title'],
                    'subtitle' => $entry['subtitle'],
                    'excerpt' => $entry['excerpt'],
                    'body' => $entry['body'],
                    'location' => $entry['location'],
                    'client' => $entry['client'],
                    'event_date' => $entry['event_date'],
                    'published_at' => Carbon::parse($entry['published_at'])->utc()->toDateTimeString(),
                    'is_featured' => $entry['is_featured'],
                    'seo_title' => $entry['seo_title'],
                    'seo_description' => $entry['seo_description'],
                    'status' => 'published',
                    'updated_at' => now(),
                ];

                if ($post) {
                    DB::table('posts')->where('id', $post->id)->update($attributes);
                    $postId = $post->id;
                } else {
                    $postId = DB::table('posts')->insertGetId($attributes + ['created_at' => now()]);
                }

                if ($localImages->isNotEmpty()) {
                    // Five additional photos belong to the previously unpublished draft,
                    // not the live gallery. Retain these originals and their associations.
                    DB::table('media')->where('post_id', $postId)
                        ->whereNotIn('id', array_values($matched))
                        ->update(['is_public' => false, 'is_cover' => false]);
                }

                foreach ($entry['images'] as $image) {
                    $data = [
                        'alt' => $image['alt'],
                        'caption' => $image['caption'] ?: null,
                        'is_cover' => $image['is_cover'],
                        'sort_order' => $image['sort_order'],
                        'is_public' => true,
                        'updated_at' => now(),
                    ];

                    if ($image['source'] === 'local') {
                        DB::table('media')->where('id', $matched[$image['original_name']])->update($data);

                        continue;
                    }

                    // Copy only real photos already published on the owner's site.
                    foreach (array_unique(array_values($image['variants'])) as $path) {
                        $asset = $directory.'/'.basename($path);
                        $bytes = file_get_contents($asset);
                        if ($bytes === false || getimagesize($asset) === false) {
                            throw new RuntimeException('Invalid portfolio image: '.$path);
                        }

                        if (Storage::disk('public')->exists($path)) {
                            if (hash('sha256', Storage::disk('public')->get($path)) !== hash('sha256', $bytes)) {
                                throw new RuntimeException('Refusing to overwrite a different existing image: '.$path);
                            }
                        } else {
                            Storage::disk('public')->put($path, $bytes);
                        }
                    }

                    $existing = DB::table('media')->where('post_id', $postId)->where('path', $image['path'])->first();
                    $data += [
                        'post_id' => $postId,
                        'disk' => 'public',
                        'path' => $image['path'],
                        'variants' => json_encode($image['variants'], JSON_THROW_ON_ERROR),
                        'width' => $image['width'],
                        'height' => $image['height'],
                        'size' => $image['size'],
                        'original_name' => $image['original_name'],
                    ];
                    if ($existing) {
                        DB::table('media')->where('id', $existing->id)->update($data);
                    } else {
                        DB::table('media')->insert($data + ['created_at' => now()]);
                    }
                }
            }
        });

        foreach (['sync.payload', 'sync.manifest', 'feed.sitemap', 'feed.llms'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        // Preserve the owner's portfolio and original assets.
    }
};
