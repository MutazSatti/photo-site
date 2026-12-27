<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('clients')->where('name', 'نماء المكية للسقاية والرفادة')->exists()) {
            return;
        }

        // Restore the public site's actual Madar entry; keep an existing owner's edits.
        $madar = DB::table('clients')->where('name', 'مدار')->first();
        if (! $madar) {
            $id = DB::table('clients')->insertGetId([
                'name' => 'مدار',
                'url' => 'https://madar360.sa/',
                'sort_order' => (int) DB::table('clients')->max('sort_order') + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $madar = DB::table('clients')->where('id', $id)->first();
        }
        if ($madar && ! $madar->media_id) {
            $logo = $this->importAsset('client-madar.webp', 'client_logo', 'شعار مدار');
            if ($logo) {
                DB::table('clients')->where('id', $madar->id)->update(['media_id' => $logo]);
            }
        }

        // "آيلكس" and ILEX Logistics are the same published logo. Fill the incomplete
        // local record only when there is no separate Arabic entry on this database.
        if (! DB::table('clients')->where('name', 'آيلكس')->exists()) {
            $ilex = DB::table('clients')->where('name', 'ILEX Logistics')->first();
            if ($ilex) {
                $updates = [];
                if (! $ilex->url) {
                    $updates['url'] = 'https://iel.sa/ilex_logistics/';
                }
                if (! $ilex->media_id) {
                    $logo = $this->importAsset('client-ilex-ar.webp', 'client_logo', 'شعار آيلكس (ILEX Logistics)');
                    if ($logo) {
                        $updates['media_id'] = $logo;
                    }
                }
                if ($updates) {
                    DB::table('clients')->where('id', $ilex->id)->update($updates);
                }
            }
        }

        // The local archive is behind the public site. Use its previously published
        // photo only as a fallback, and never override live aerial work or an owner cover.
        $hasAerialPhoto = DB::table('media')
            ->join('posts', 'media.post_id', '=', 'posts.id')
            ->join('categories', 'posts.category_id', '=', 'categories.id')
            ->where('categories.slug', 'aerial')
            ->where('posts.status', 'published')
            ->exists();

        if (! $hasAerialPhoto && ! DB::table('media')->where('usage', 'aerial_hero')->exists()) {
            $this->importAsset('aerial-home-preview.webp', 'aerial_hero', 'تصوير جوي لمجمع سكني في جدة بعدسة معتز ساتي');
        }
    }

    private function importAsset(string $file, string $usage, string $alt): ?int
    {
        $asset = database_path('seeders/assets/site-media/'.$file);
        if (! is_file($asset)) {
            return null;
        }

        $bytes = file_get_contents($asset);
        $dimensions = getimagesize($asset);
        if ($bytes === false || $dimensions === false) {
            return null;
        }

        $path = 'media/home-imports/'.$file;
        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, $bytes);
        }

        return DB::table('media')->insertGetId([
            'usage' => $usage,
            'disk' => 'public',
            'path' => $path,
            'variants' => json_encode(['full' => $path, 'md' => $path, 'thumb' => $path]),
            'width' => $dimensions[0],
            'height' => $dimensions[1],
            'size' => strlen($bytes),
            'original_name' => $file,
            'alt' => $alt,
            'is_cover' => false,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve owner-managed content.
    }
};
