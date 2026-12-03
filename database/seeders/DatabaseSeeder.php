<?php

namespace Database\Seeders;

use App\Models\DailyMetric;
use App\Models\Grapari;
use App\Models\SocialContent;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF;');
        DailyMetric::truncate();
        SocialContent::truncate();
        Grapari::truncate();
        DB::statement('PRAGMA foreign_keys = ON;');

        $graparisData = [
            [
                'rank' => 1,
                'name' => 'GraPARI Manado',
                'short_name' => 'Manado',
                'address' => 'Jl. Piere Tendean (Boulevard), Sario Tumpaan, Kota Manado',
            ],
            [
                'rank' => 2,
                'name' => 'GraPARI Ternate',
                'short_name' => 'Ternate',
                'address' => 'Jl. Pahlawan Revolusi, Muhajirin, Kota Ternate',
            ],
            [
                'rank' => 3,
                'name' => 'GraPARI Tomohon',
                'short_name' => 'Tomohon',
                'address' => 'Jl. Raya Tomohon, Paslaten Satu, Kota Tomohon',
            ],
            [
                'rank' => 4,
                'name' => 'GraPARI Bitung',
                'short_name' => 'Bitung',
                'address' => 'Jl. Sam Ratulangi, Bitung Tengah, Kota Bitung',
            ],
            [
                'rank' => 5,
                'name' => 'GraPARI Airmadidi',
                'short_name' => 'Airmadidi',
                'address' => 'Jl. Arnold Mononutu, Airmadidi Atas, Minahasa Utara',
            ],
            [
                'rank' => 6,
                'name' => 'GraPARI Tahuna',
                'short_name' => 'Tahuna',
                'address' => 'Jl. Tatehe, Bungalawang, Tahuna, Kepulauan Sangihe',
            ],
            [
                'rank' => 7,
                'name' => 'GraPARI Tobelo',
                'short_name' => 'Tobelo',
                'address' => 'Jl. Kemakmuran, Gosoma, Tobelo, Halmahera Utara',
            ],
            [
                'rank' => 8,
                'name' => 'GraPARI Weda',
                'short_name' => 'Weda',
                'address' => 'Jl. Raya Were, Weda, Halmahera Tengah',
            ],
            [
                'rank' => 9,
                'name' => 'GraPARI Labuha',
                'short_name' => 'Labuha',
                'address' => 'Jl. Karet Putih, Labuha, Bacan, Halmahera Selatan',
            ],
        ];

        $customMarketplaces = [
            'Tobelo' => [
                'JUAL BELI SEMUA BARANG TOBELO',
                'Jual Beli Tobelo',
                'JUAL BELI DI TOBELO',
            ],
            'Bitung' => [
                'BERITA BITUNG',
                'BERITA BITUNG JUAL BELI',
                'Berita & Jual Beli Bitung',
            ],
            'Tahuna' => [
                'Jual Beli Sanger Tahuna dan Sekitarnya',
                'info Jual Beli di Kota Tahuna dan Sangihe',
                'Jual Beli Tahuna',
            ],
            'Manado' => [
                'Sulut Viral',
                'Jual Beli Online Manado dan Sekitarnya',
                'Jual Beli Manado',
            ],
            'Airmadidi' => [
                'JUAL BELI PASAR AIRMADIDI "ONLINE"',
                'Forum Jual Beli Airmadidi',
                'JUAL BELI AIRMADIDI',
            ],
            'Tomohon' => [
                'JUAL BELI RUMAH/TANAH MANADO - TOMOHON DAN SEKITARNYA',
                'JUAL BELI Kota TOMOHON',
                'JUAL BELI TOMOHON',
            ],
            'Ternate' => [
                'JUAL BELI TERNATE',
                'JUAL BELI AREA TERNATE MALUKU UTARA DAN SEKITARNYA',
                'Jual Beli Online Wilayah Ternate',
            ],
            'Weda' => [
                'jual beli weda - lelilef',
                'jual beli weda lelilef sekitarnya',
                'JUAL BELI AREA WEDA - LELILEF ( HALTENG)',
            ],
            'Labuha' => [
                'Jual Beli Barang Bacan Labuha',
                'Jual Beli Area Bacan',
                'Jual Beli Area Labuha (BACAN)',
            ],
        ];

        foreach ($graparisData as $g) {
            $mpNames = $customMarketplaces[$g['short_name']] ?? [
                'FB MP '.$g['short_name'].' 1',
                'FB MP '.$g['short_name'].' 2',
                'FB MP '.$g['short_name'].' 3',
            ];

            Grapari::create(array_merge($g, [
                'marketplace_1_name' => $mpNames[0],
                'marketplace_1_posts' => 0,
                'marketplace_2_name' => $mpNames[1],
                'marketplace_2_posts' => 0,
                'marketplace_3_name' => $mpNames[2],
                'marketplace_3_posts' => 0,
                'total_contents' => 0,
                'likes' => 0,
                'comments' => 0,
                'direct_chats' => 0,
                'chart_likes' => 0,
                'chart_comments' => 0,
                'chart_direct_chats' => 0,
                'engagement_rate' => 0.0,
            ]));
        }

        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $startOfMonth = Carbon::now()->startOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $startOfMonth->copy()->day($day);
            $label = $date->day.' '.$months[$date->month];

            DailyMetric::create([
                'metric_date' => $date->toDateString(),
                'label' => $label,
                'likes' => 0,
                'comments' => 0,
                'direct_chats' => 0,
            ]);
        }
    }
}
