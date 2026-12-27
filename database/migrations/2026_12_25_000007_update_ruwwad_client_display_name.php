<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $old = 'رواد القيم الشبابية';
        $name = 'جمعية رواد القيم الشبابية';

        if (! DB::table('clients')->where('name', $name)->exists()) {
            DB::table('clients')->where('name', $old)->update([
                'name' => $name,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Do not undo the owner's approved display name.
    }
};
