<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('graparis')
            ->where('short_name', 'Labuha')
            ->update([
                'marketplace_1_name' => 'Jual Beli Barang Bacan Labuha',
                'marketplace_2_name' => 'Jual Beli Area Bacan',
                'marketplace_3_name' => 'Jual Beli Area Labuha (BACAN)',
            ]);
    }

    public function down(): void
    {
        DB::table('graparis')
            ->where('short_name', 'Labuha')
            ->update([
                'marketplace_1_name' => 'FB MP Labuha 1',
                'marketplace_2_name' => 'FB MP Labuha 2',
                'marketplace_3_name' => 'FB MP Labuha 3',
            ]);
    }
};
