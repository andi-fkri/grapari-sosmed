<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $obiIds = DB::table('graparis')
            ->where('short_name', 'Obi')
            ->pluck('id');

        if ($obiIds->isNotEmpty()) {
            DB::table('social_contents')->whereIn('grapari_id', $obiIds)->delete();
            DB::table('graparis')->whereIn('id', $obiIds)->delete();
        }

        DB::table('graparis')
            ->where('short_name', 'Weda')
            ->update([
                'rank' => 8,
                'marketplace_1_name' => 'jual beli weda - lelilef',
                'marketplace_2_name' => 'jual beli weda lelilef sekitarnya',
                'marketplace_3_name' => 'JUAL BELI AREA WEDA - LELILEF ( HALTENG)',
            ]);

        DB::table('graparis')
            ->where('short_name', 'Labuha')
            ->update([
                'rank' => 9,
            ]);
    }

    public function down(): void
    {
        DB::table('graparis')
            ->where('short_name', 'Weda')
            ->update([
                'rank' => 9,
                'marketplace_1_name' => 'FB MP Weda 1',
                'marketplace_2_name' => 'FB MP Weda 2',
                'marketplace_3_name' => 'FB MP Weda 3',
            ]);

        DB::table('graparis')
            ->where('short_name', 'Labuha')
            ->update([
                'rank' => 10,
            ]);
    }
};
