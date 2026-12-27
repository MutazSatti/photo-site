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

        // Verified by the owner and his 2025 portfolio; use official assets only.
        $entries = [
            ['name' => 'جمعية زواج بجدة', 'url' => 'https://www.alzawaj.org.sa/', 'file' => 'client-zawaj-jeddah.webp'],
            ['name' => 'جمعية خيركم لتعليم القرآن الكريم وتحفيظه', 'url' => 'https://www.qjstore.org.sa/about', 'file' => 'client-khayrokom.webp'],
            ['name' => 'مجمع الأمير مشعل بن عبدالعزيز القرآني', 'url' => 'https://meshal-mosque.com/', 'file' => 'client-meshal-quran.webp'],
        ];
        $order = (int) DB::table('clients')->max('sort_order');

        foreach ($entries as $entry) {
            $client = DB::table('clients')->where('name', $entry['name'])->first();
            if (! $client) {
                $clientId = DB::table('clients')->insertGetId([
                    'name' => $entry['name'],
                    'url' => $entry['url'],
                    'sort_order' => ++$order,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $client = DB::table('clients')->where('id', $clientId)->first();
            }

            $asset = database_path('seeders/assets/site-media/'.$entry['file']);
            if (! $client || $client->media_id || ! is_file($asset)) {
                continue;
            }

            $bytes = file_get_contents($asset);
            $dimensions = getimagesize($asset);
            if ($bytes === false || $dimensions === false) {
                continue;
            }

            $path = 'media/clients/'.$entry['file'];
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
                'original_name' => $entry['file'],
                'alt' => 'شعار '.$entry['name'],
                'is_cover' => false,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('clients')->where('id', $client->id)->update(['media_id' => $id]);
        }
    }

    public function down(): void
    {
        // Do not remove owner-managed client records or images on rollback.
    }
};
