<?php

namespace Tests\Feature;

use App\Models\Grapari;
use App\Models\SocialContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_login_with_admin_credentials_and_logout(): void
    {
        $this->seed();

        $loginPage = $this->get(route('login'));
        $loginPage->assertOk();
        $loginPage->assertSee('Masuk ke Dashboard');

        $invalidResponse = $this->post(route('login.submit'), [
            'username' => 'admin',
            'password' => 'wrongpassword',
        ]);
        $invalidResponse->assertSessionHasErrors('login');

        $validResponse = $this->post(route('login.submit'), [
            'username' => 'admin',
            'password' => 'admin',
        ]);
        $validResponse->assertRedirect(route('dashboard'));
        $this->assertTrue(session('grapari_authenticated'));

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
    }

    public function test_each_grapari_branch_user_can_login_to_their_own_branch_dashboard(): void
    {
        $this->seed();

        $loginResponse = $this->post(route('login.submit'), [
            'username' => 'ternate',
            'password' => 'ternate',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertSame('branch', session('grapari_role'));

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertDontSee('Dashboard Ternate');
        $dashboard->assertSee('Tambah Konten');
        $dashboard->assertSee('GraPARI Ternate');
    }

    public function test_the_dashboard_renders_the_10_grapari_marketplace_table_and_totals(): void
    {
        $this->seed();

        $response = $this->withSession(['grapari_authenticated' => true])->get('/');

        $response->assertStatus(200);
        $response->assertSee('GraPARI Social Media Monitoring');
        $response->assertSee('Cluster Northern Manado');
        $response->assertSee('Tabel Monitoring Marketplace per GraPARI');
        $response->assertSee('Marketplace 1');
        $response->assertSee('Marketplace 2');
        $response->assertSee('Marketplace 3');
        $response->assertSee('Total Postingan');
        $response->assertSee('Postingan Marketplace per GraPARI');
        $response->assertDontSee('Daftar akun Marketplace 1, Marketplace 2, dan Marketplace 3');
        $response->assertDontSee('Akumulasi Total Jumlah Postingan dari Semua Marketplace');
        $response->assertDontSee('5 Slot Postingan per Marketplace');
        $response->assertDontSee('👍');
        $response->assertDontSee('💬');
        $response->assertDontSee('🔁');
        $response->assertSee('Nama Marketplace');
        $response->assertSee('Link to Facebook');
        $response->assertSee('Postingan 1');
        $response->assertSee('Postingan 5');
        $response->assertSee('Lihat Detail');
        $response->assertDontSee('Link Aktif:');
        $response->assertDontSee('+ Isi Link FB');
        $response->assertDontSee('✏️ Edit');
        $response->assertSee('Nama GraPARI');
        $response->assertDontSee('Urutan Postingan');
        $response->assertDontSee('Judul / Keterangan Postingan');
        $response->assertSee('id="inputLikes" name="likes" min="0" value="0" readonly', false);
        $response->assertSee('id="inputComments" name="comments" min="0" value="0" readonly', false);
        $response->assertSee('id="inputShares" name="shares" min="0" value="0" readonly', false);
        $response->assertDontSee('Tambah Konten Postingan Marketplace');
        $response->assertDontSee('Pilih Nama GraPARI, Marketplace');
        $response->assertDontSee('Otomatis dari Facebook');
        $response->assertDontSee('🔍 Baca Link');
        $response->assertSee('Baca Link');
        $response->assertDontSee('Tidak dapat diedit manual');
        $response->assertSee('GraPARI Manado');
        $response->assertSee('GraPARI Ternate');
        $response->assertSee('GraPARI Tomohon');
        $response->assertSee('GraPARI Bitung');
        $response->assertSee('GraPARI Airmadidi');
        $response->assertSee('GraPARI Tahuna');
        $response->assertSee('GraPARI Tobelo');
        $response->assertDontSee('GraPARI Obi');
        $response->assertSee('GraPARI Weda');
        $response->assertSee('GraPARI Labuha');
        $response->assertSee('Semua GraPARI (9)');
        $response->assertSee('JUAL BELI SEMUA BARANG TOBELO');
        $response->assertSee('BERITA BITUNG JUAL BELI');
        $response->assertSee('Jual Beli Sanger Tahuna dan Sekitarnya');
        $response->assertSee('Sulut Viral');
        $response->assertSee('Forum Jual Beli Airmadidi');
        $response->assertSee('JUAL BELI RUMAH/TANAH MANADO - TOMOHON DAN SEKITARNYA');
        $response->assertSee('JUAL BELI AREA TERNATE MALUKU UTARA DAN SEKITARNYA');
        $response->assertSee('jual beli weda - lelilef');
        $response->assertSee('jual beli weda lelilef sekitarnya');
        $response->assertSee('JUAL BELI AREA WEDA - LELILEF ( HALTENG)');
        $response->assertSee('Jual Beli Barang Bacan Labuha');
        $response->assertSee('Jual Beli Area Bacan');
        $response->assertSee('Jual Beli Area Labuha (BACAN)');
    }

    public function test_it_can_update_marketplace_names_and_post_counts_and_accumulate_totals(): void
    {
        $this->seed();

        $manado = Grapari::where('short_name', 'Manado')->firstOrFail();
        $ternate = Grapari::where('short_name', 'Ternate')->firstOrFail();

        $this->withSession(['grapari_authenticated' => true])
            ->put(route('graparis.marketplace.update', $manado->id), [
                'marketplace_1_name' => 'Toko IndiHome Manado A',
                'marketplace_1_posts' => 12,
                'marketplace_2_name' => 'Toko IndiHome Manado B',
                'marketplace_2_posts' => 8,
                'marketplace_3_name' => 'Toko IndiHome Manado C',
                'marketplace_3_posts' => 5,
            ])
            ->assertRedirect(route('dashboard'));

        $this->withSession(['grapari_authenticated' => true])
            ->put(route('graparis.marketplace.update', $ternate->id), [
                'marketplace_1_name' => 'FB Ternate 1',
                'marketplace_1_posts' => 10,
                'marketplace_2_name' => 'FB Ternate 2',
                'marketplace_2_posts' => 4,
                'marketplace_3_name' => 'FB Ternate 3',
                'marketplace_3_posts' => 6,
            ])
            ->assertRedirect(route('dashboard'));

        $manado->refresh();
        $this->assertSame(25, $manado->total_contents);

        $dashboard = $this->withSession(['grapari_authenticated' => true])->get('/');
        $dashboard->assertOk();
        $dashboard->assertSee('Toko IndiHome Manado A');
        $dashboard->assertSee('45');
    }

    public function test_it_can_store_content_with_real_facebook_date_and_readonly_metrics(): void
    {
        $this->seed();

        $fiveDaysAgoTs = now()->subDays(5)->setTime(10, 15, 0)->timestamp;

        Http::fake([
            '*' => Http::response(
                '<html><head><meta property="og:title" content="Promo IndiHome Paket JITU Manado" /></head><body><script type="application/json">{"creation_time":'.$fiveDaysAgoTs.',"reaction_count":{"count":142},"total_comment_count":29,"share_count":{"count":18}}</script></body></html>',
                200
            ),
        ]);

        $grapari = Grapari::firstOrFail();
        $fbUrl = 'https://www.facebook.com/share/p/19xKmLpQ7B/';

        $response = $this->withSession(['grapari_authenticated' => true])
            ->post(route('contents.store'), [
                'grapari_id' => $grapari->id,
                'marketplace_slot' => 2,
                'post_url' => $fbUrl,
                'likes' => 0,
                'comments' => 0,
                'shares' => 0,
            ]);

        $expectedMonthKey = now()->subDays(5)->format('Y-m');
        $currentMonthKey = now()->format('Y-m');
        $expectedRedirectParams = $expectedMonthKey !== $currentMonthKey ? ['month' => $expectedMonthKey] : [];

        $response->assertRedirect(route('dashboard', $expectedRedirectParams));

        $created = SocialContent::where('post_url', $fbUrl)->first();
        $this->assertNotNull($created);
        $this->assertSame(2, (int) $created->marketplace_slot);
        $this->assertSame(142, $created->likes);
        $this->assertSame(29, $created->comments);
        $this->assertSame(18, $created->direct_chats);
        $this->assertSame($fiveDaysAgoTs, $created->published_at?->timestamp);

        $grapari->refresh();
        $this->assertSame(1, (int) $grapari->marketplace_2_posts);
        $this->assertSame(1, (int) $grapari->total_contents);

        $dashboard = $this->withSession(['grapari_authenticated' => true])
            ->get(route('dashboard', $expectedRedirectParams));
        $dashboard->assertOk();
        $dashboard->assertSee('href="'.$fbUrl.'"', false);
        $dashboard->assertSee('142');
        $dashboard->assertSee('29');
        $dashboard->assertSee('18');
    }

    public function test_fetch_link_endpoint_reads_facebook_post_date_and_metrics(): void
    {
        $this->seed();

        $threeDaysAgoTs = now()->subDays(3)->setTime(14, 30, 0)->timestamp;

        Http::fake([
            '*' => Http::response(
                '<html><head><meta property="og:title" content="IndiHome Promo Manado" /></head><body><abbr data-utime="'.$threeDaysAgoTs.'">3 hari yang lalu</abbr><script type="application/json">{"reaction_count":{"count":77},"total_comment_count":15,"share_count":{"count":9}}</script></body></html>',
                200
            ),
        ]);

        $res = $this->withSession(['grapari_authenticated' => true])
            ->postJson(route('contents.fetch-link'), [
                'post_url' => 'https://www.facebook.com/share/p/sample123/',
            ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.likes', 77)
            ->assertJsonPath('data.comments', 15)
            ->assertJsonPath('data.shares', 9)
            ->assertJsonPath('data.has_live_date', true)
            ->assertJsonPath('data.has_live_metrics', true);
    }

    public function test_it_can_save_postingan_1_to_5_slot_with_fb_link_likes_comments_and_shares(): void
    {
        $this->seed();

        $manado = Grapari::where('short_name', 'Manado')->firstOrFail();

        $this->withSession(['grapari_authenticated' => true])
            ->put(route('graparis.posts.save', ['grapari' => $manado->id, 'slot' => 3]), [
                'marketplace_slot' => 1,
                'post_url' => 'https://www.facebook.com/share/p/19xKmLpQ7B/',
                'title' => 'Promo Paket JITU Manado Post 3',
                'likes' => 45,
                'comments' => 12,
                'shares' => 7,
            ])
            ->assertRedirect();

        $saved = SocialContent::where('grapari_id', $manado->id)
            ->where('post_slot', 3)
            ->first();

        $this->assertNotNull($saved);
        $this->assertSame('https://www.facebook.com/share/p/19xKmLpQ7B/', $saved->post_url);
        $this->assertSame(45, $saved->likes);
        $this->assertSame(12, $saved->comments);
        $this->assertSame(7, $saved->direct_chats);

        $detailDashboard = $this->withSession(['grapari_authenticated' => true])
            ->get(route('dashboard', ['grapari' => $manado->id]));
        $detailDashboard->assertOk();
        $detailDashboard->assertSee('Kembali ke Dashboard');
        $detailDashboard->assertSee('Grafik Konten — Marketplace 1');
        $detailDashboard->assertSee('Grafik Konten — Marketplace 2');
        $detailDashboard->assertSee('Grafik Konten — Marketplace 3');
        $detailDashboard->assertDontSee('Grafik Line Konten');
        $detailDashboard->assertSee("borderColor: '#E11D2B'", false);
        $detailDashboard->assertDontSee('Daftar Konten');
    }

    public function test_dashboard_tracks_current_running_month_in_realtime_while_preserving_previous_months(): void
    {
        $this->seed();
        $manado = Grapari::where('short_name', 'Manado')->firstOrFail();

        try {
            Carbon::setTestNow(Carbon::create(2026, 11, 15, 10, 0, 0, config('app.timezone')));

            $novUrl = 'https://www.facebook.com/share/p/novemberPost01/';
            SocialContent::create([
                'grapari_id' => $manado->id,
                'marketplace_slot' => 1,
                'post_slot' => 1,
                'post_url' => $novUrl,
                'title' => 'Promo November Manado',
                'campaign_tag' => 'Paket JITU',
                'banner_subtitle' => 'Promo Nov',
                'platform' => 'Marketplace 1',
                'likes' => 88,
                'comments' => 11,
                'direct_chats' => 5,
                'status' => 'Published',
                'published_at' => now()->copy(),
            ]);

            $novCurrentView = $this->withSession(['grapari_authenticated' => true])->get('/');
            $novCurrentView->assertOk();
            $novCurrentView->assertSee('November 2026');
            $novCurrentView->assertDontSee('Real-Time • Bulan Berjalan');
            $novCurrentView->assertDontSee('(Bulan Berjalan)');
            $novCurrentView->assertSee('href="'.$novUrl.'"', false);

            // Roll forward calendar month to December 2026
            Carbon::setTestNow(Carbon::create(2026, 12, 4, 14, 0, 0, config('app.timezone')));

            $decDefaultView = $this->withSession(['grapari_authenticated' => true])->get('/');
            $decDefaultView->assertOk();
            $decDefaultView->assertSee('Desember 2026');
            $decDefaultView->assertDontSee('Real-Time • Bulan Berjalan');
            $decDefaultView->assertDontSee('(Bulan Berjalan)');
            $decDefaultView->assertDontSee('href="'.$novUrl.'"', false);
            $decDefaultView->assertSee('value="2026-11"', false);
            $decDefaultView->assertSee('value="2026-12"', false);

            // Store a new December post and confirm it gets fresh post_slot = 1 for December
            $desUrl = 'https://www.facebook.com/share/p/desemberPost01/';
            Http::fake([
                '*' => Http::response(
                    '<html><head><meta property="og:title" content="Promo Desember Manado" /></head><body><script type="application/json">{"creation_time":'.now()->timestamp.',"reaction_count":{"count":55},"total_comment_count":8,"share_count":{"count":3}}</script></body></html>',
                    200
                ),
            ]);

            $this->withSession(['grapari_authenticated' => true])
                ->post(route('contents.store'), [
                    'grapari_id' => $manado->id,
                    'marketplace_slot' => 1,
                    'post_url' => $desUrl,
                ])
                ->assertRedirect(route('dashboard'));

            $desContent = SocialContent::where('post_url', $desUrl)->firstOrFail();
            $this->assertSame(1, (int) $desContent->post_slot);

            // Current month (December) shows only desUrl, not novUrl
            $decAfterStore = $this->withSession(['grapari_authenticated' => true])->get('/');
            $decAfterStore->assertOk();
            $decAfterStore->assertSee('href="'.$desUrl.'"', false);
            $decAfterStore->assertDontSee('href="'.$novUrl.'"', false);

            // Archived previous month (November) preserves novUrl cleanly and does not show desUrl
            $novArchiveView = $this->withSession(['grapari_authenticated' => true])
                ->get(route('dashboard', ['month' => '2026-11']));
            $novArchiveView->assertOk();
            $novArchiveView->assertSee('Arsip Bulan: November 2026');
            $novArchiveView->assertSee('href="'.$novUrl.'"', false);
            $novArchiveView->assertDontSee('href="'.$desUrl.'"', false);
        } finally {
            Carbon::setTestNow();
        }
    }
}
