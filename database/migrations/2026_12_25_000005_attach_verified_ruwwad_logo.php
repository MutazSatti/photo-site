<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $client = DB::table('clients')->where('name', 'رواد القيم الشبابية')->first();
        if (! $client) {
            return;
        }

        $updates = [];
        if (! $client->url) {
            $updates['url'] = 'https://subsc301.minasatech.com/';
        }

        $file = 'client-ruwwad-qiyam.webp';
        $asset = database_path('seeders/assets/site-media/'.$file);
        if (! $client->media_id && is_file($asset)) {
            $bytes = file_get_contents($asset);
            $dimensions = getimagesize($asset);
            if ($bytes !== false && $dimensions !== false) {
                $path = 'media/clients/'.$file;
                if (! Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->put($path, $bytes);
                }
                $updates['media_id'] = DB::table('media')->insertGetId([
                    'usage' => 'client_logo',
                    'disk' => 'public',
                    'path' => $path,
                    'variants' => json_encode(['full' => $path, 'thumb' => $path]),
                    'width' => $dimensions[0],
                    'height' => $dimensions[1],
                    'size' => strlen($bytes),
                    'original_name' => $file,
                    'alt' => 'شعار جمعية رواد القيم الشبابية',
                    'is_cover' => false,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if ($updates) {
            DB::table('clients')->where('id', $client->id)->update($updates);
        }
    }

    public function down(): void
    {
        // Preserve owner-managed content.
    }
};
