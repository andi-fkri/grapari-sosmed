<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $updates = [
            'Tobelo' => [
                'marketplace_1_name' => 'JUAL BELI SEMUA BARANG TOBELO',
                'marketplace_2_name' => 'Jual Beli Tobelo',
                'marketplace_3_name' => 'JUAL BELI DI TOBELO',
            ],
            'Bitung' => [
                'marketplace_1_name' => 'BERITA BITUNG',
                'marketplace_2_name' => 'BERITA BITUNG JUAL BELI',
                'marketplace_3_name' => 'Berita & Jual Beli Bitung',
            ],
            'Tahuna' => [
                'marketplace_1_name' => 'Jual Beli Sanger Tahuna dan Sekitarnya',
                'marketplace_2_name' => 'info Jual Beli di Kota Tahuna dan Sangihe',
                'marketplace_3_name' => 'Jual Beli Tahuna',
            ],
            'Manado' => [
                'marketplace_1_name' => 'Sulut Viral',
                'marketplace_2_name' => 'Jual Beli Online Manado dan Sekitarnya',
                'marketplace_3_name' => 'Jual Beli Manado',
            ],
            'Airmadidi' => [
                'marketplace_1_name' => 'JUAL BELI PASAR AIRMADIDI "ONLINE"',
                'marketplace_2_name' => 'Forum Jual Beli Airmadidi',
                'marketplace_3_name' => 'JUAL BELI AIRMADIDI',
            ],
            'Tomohon' => [
                'marketplace_1_name' => 'JUAL BELI RUMAH/TANAH MANADO - TOMOHON DAN SEKITARNYA',
                'marketplace_2_name' => 'JUAL BELI Kota TOMOHON',
                'marketplace_3_name' => 'JUAL BELI TOMOHON',
            ],
            'Ternate' => [
                'marketplace_1_name' => 'JUAL BELI TERNATE',
                'marketplace_2_name' => 'JUAL BELI AREA TERNATE MALUKU UTARA DAN SEKITARNYA',
                'marketplace_3_name' => 'Jual Beli Online Wilayah Ternate',
            ],
        ];

        foreach ($updates as $shortName => $fields) {
            DB::table('graparis')
                ->where('short_name', $shortName)
                ->update($fields);
        }
    }

    public function down(): void
    {
        foreach (['Tobelo', 'Bitung', 'Tahuna', 'Manado', 'Airmadidi', 'Tomohon', 'Ternate'] as $shortName) {
            DB::table('graparis')
                ->where('short_name', $shortName)
                ->update([
                    'marketplace_1_name' => 'FB MP '.$shortName.' 1',
                    'marketplace_2_name' => 'FB MP '.$shortName.' 2',
                    'marketplace_3_name' => 'FB MP '.$shortName.' 3',
                ]);
        }
    }
};
