<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $old = ['hero', 'sections', 'services', 'featured', 'workshops', 'reading', 'clients', 'testimonials', 'faq', 'cta'];
        $new = ['hero', 'services', 'featured', 'clients', 'testimonials', 'sections', 'workshops', 'reading', 'faq', 'cta'];

        // Only migrate the old default ordering. A customized arrangement is left untouched.
        if (DB::table('home_blocks')->orderBy('sort_order')->orderBy('id')->pluck('key')->all() === $old) {
            foreach ($new as $order => $key) {
                DB::table('home_blocks')->where('key', $key)->update(['sort_order' => $order]);
            }
        }

        // The three additions belong to this owner's documented project archive.
        // Fresh databases get them via ClientSeeder; never populate unrelated empty databases.
        if (! DB::table('clients')->where('name', 'نماء المكية للسقاية والرفادة')->exists()) {
            return;
        }

        $oldName = 'وزارة الخارجية — سلطنة عُمان';
        $newName = 'وزارة الخارجية — سلطنة عُمان (القنصلية العامة بجدة)';
        if (! DB::table('clients')->where('name', $newName)->exists()) {
            DB::table('clients')->where('name', $oldName)->update([
                'name' => $newName,
                'name_en' => 'Oman Ministry of Foreign Affairs — Consulate General in Jeddah',
                'updated_at' => now(),
            ]);
        }

        $order = (int) DB::table('clients')->max('sort_order');
        foreach (['جهود العقارية' => null, 'تلال فيليج' => 'Tilal Village', 'رواد القيم الشبابية' => null] as $name => $english) {
            if (! DB::table('clients')->where('name', $name)->exists()) {
                DB::table('clients')->insert([
                    'name' => $name,
                    'name_en' => $english,
                    'url' => null,
                    'sort_order' => ++$order,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $client = DB::table('clients')->where('name', 'تلال فيليج')->first();
        $asset = database_path('seeders/assets/site-media/client-tilal-village.webp');
        if ($client && ! $client->media_id && is_file($asset)) {
            $bytes = file_get_contents($asset);
            $dimensions = getimagesize($asset);
            if ($bytes !== false && $dimensions !== false) {
                $path = 'media/clients/tilal-village.webp';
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
                    'original_name' => 'client-tilal-village.webp',
                    'alt' => 'شعار تلال فيليج',
                    'is_cover' => false,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('clients')->where('id', $client->id)->update(['media_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        // Do not erase owner-managed content or uploaded assets on rollback.
        // The homepage sections can be reordered in Settings.
    }
};
