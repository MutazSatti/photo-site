<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        // The owner's archived original, not a guessed or recreated logo.
        $client = DB::table('clients')->where('name', 'جهود العقارية')->first();
        if ($client && ! $client->media_id) {
            $file = 'client-jhood.webp';
            $asset = database_path('seeders/assets/site-media/'.$file);
            if (is_file($asset)) {
                $bytes = file_get_contents($asset);
                $dimensions = getimagesize($asset);
                if ($bytes !== false && $dimensions !== false) {
                    $path = 'media/clients/'.$file;
                    if (! Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->put($path, $bytes);
                    }
                    $id = DB::table('media')->insertGetId([
                        'usage' => 'client_logo',
                        'disk' => 'public',
                        'path' => $path,
                        'variants' => json_encode(['full' => $path, 'thumb' => $path]),
                        'width' => $dimensions[0],
                        'height' => $dimensions[1],
                        'size' => strlen($bytes),
                        'original_name' => $file,
                        'alt' => 'شعار جهود العقارية',
                        'is_cover' => false,
                        'sort_order' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('clients')->where('id', $client->id)->update(['media_id' => $id]);
                }
            }
        }

        // Replace only our earlier imported official variant with the owner's
        // requested archive asset. Never overwrite an unrelated uploaded logo.
        $ruwwad = DB::table('clients')
            ->join('media', 'clients.media_id', '=', 'media.id')
            ->where('clients.name', 'رواد القيم الشبابية')
            ->where('media.original_name', 'client-ruwwad-qiyam.webp')
            ->where('media.path', 'media/clients/client-ruwwad-qiyam.webp')
            ->select('media.id', 'media.path')->first();

        $asset = database_path('seeders/assets/site-media/client-ruwwad-qiyam.webp');
        if ($ruwwad && is_file($asset)) {
            $bytes = file_get_contents($asset);
            $dimensions = getimagesize($asset);
            if ($bytes !== false && $dimensions !== false) {
                Storage::disk('public')->put($ruwwad->path, $bytes);
                DB::table('media')->where('id', $ruwwad->id)->update([
                    'width' => $dimensions[0],
                    'height' => $dimensions[1],
                    'size' => strlen($bytes),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Preserve owner-approved images and records.
    }
};
