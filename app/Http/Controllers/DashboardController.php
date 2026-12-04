<?php

namespace App\Http\Controllers;

use App\Models\DailyMetric;
use App\Models\Grapari;
use App\Models\SocialContent;
use App\Services\FacebookPostExtractor;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $this->recalculateAllGrapariAndTrendMetrics();

        $selectedMonthStart = $this->resolveSelectedMonth($request->query('month'));
        $monthlyData = $this->buildMonthlyDashboardData($selectedMonthStart);

        $graparis = $monthlyData['graparis'];
        $contents = $monthlyData['contents'];
        $featuredContent = $monthlyData['featuredContent'];
        $dailyMetrics = $monthlyData['dailyMetrics'];
        $summary = $monthlyData['summary'];
        $topGrapari = $monthlyData['topGrapari'];
        $selectedMonth = $monthlyData['selectedMonth'];
        $currentMonth = $monthlyData['currentMonth'];
        $selectedMonthLabel = $monthlyData['selectedMonthLabel'];
        $isCurrentMonth = $monthlyData['isCurrentMonth'];
        $availableMonths = $monthlyData['availableMonths'];

        $activeTab = $request->query('tab', 'dashboard');

        $isBranchUser = $request->session()->get('grapari_role') === 'branch'
            && $request->session()->get('grapari_branch_id');
        $branchGrapariId = $isBranchUser ? (int) $request->session()->get('grapari_branch_id') : null;
        $branchGrapari = $branchGrapariId ? $graparis->firstWhere('id', $branchGrapariId) : null;
        $selectedGrapariId = $request->query('grapari');

        return view('dashboard', compact(
            'graparis',
            'contents',
            'featuredContent',
            'dailyMetrics',
            'summary',
            'topGrapari',
            'activeTab',
            'selectedGrapariId',
            'isBranchUser',
            'branchGrapari',
            'selectedMonth',
            'currentMonth',
            'selectedMonthLabel',
            'isCurrentMonth',
            'availableMonths'
        ));
    }

    /**
     * Compute summary KPI & Marketplace accumulation totals across all 10 GraPARI branches.
     *
     * @param  Collection<int, Grapari>  $graparis
     * @return array<string, int|string>
     */
    protected function buildSummaryMetrics(Collection $graparis): array
    {
        $mp1Total = (int) $graparis->sum('marketplace_1_posts');
        $mp2Total = (int) $graparis->sum('marketplace_2_posts');
        $mp3Total = (int) $graparis->sum('marketplace_3_posts');
        $totalPosts = $mp1Total + $mp2Total + $mp3Total;

        $totalLikes = (int) $graparis->sum('likes');
        $totalComments = (int) $graparis->sum('comments');
        $totalShares = (int) $graparis->sum('direct_chats');

        return [
            'total_grapari' => $graparis->count(),
            'total_mp1_posts' => max(0, $mp1Total),
            'total_mp2_posts' => max(0, $mp2Total),
            'total_mp3_posts' => max(0, $mp3Total),
            'total_konten' => max(0, $totalPosts),
            'total_likes' => max(0, $totalLikes),
            'total_komentar' => max(0, $totalComments),
            'total_direct_chat' => max(0, $totalShares),
            'total_share' => max(0, $totalShares),
            'growth_konten' => $totalPosts > 0 ? '+100%' : '0%',
            'growth_likes' => $totalLikes > 0 ? '+100%' : '0%',
            'growth_komentar' => $totalComments > 0 ? '+100%' : '0%',
            'growth_direct_chat' => $totalShares > 0 ? '+100%' : '0%',
            'growth_share' => $totalShares > 0 ? '+100%' : '0%',
        ];
    }

    /**
     * Update Marketplace 1, 2, 3 account names and post counts for a GraPARI branch.
     */
    public function updateMarketplace(Request $request, Grapari $grapari): RedirectResponse|JsonResponse
    {
        if ($request->session()->get('grapari_role') === 'branch') {
            $branchId = (int) $request->session()->get('grapari_branch_id');
            if ($branchId !== (int) $grapari->id) {
                abort(403, 'Anda hanya dapat mengubah data Marketplace GraPARI Anda sendiri.');
            }
        }

        $validated = $request->validate([
            'marketplace_1_name' => 'nullable|string|max:100',
            'marketplace_1_posts' => 'required|integer|min:0|max:999999',
            'marketplace_2_name' => 'nullable|string|max:100',
            'marketplace_2_posts' => 'required|integer|min:0|max:999999',
            'marketplace_3_name' => 'nullable|string|max:100',
            'marketplace_3_posts' => 'required|integer|min:0|max:999999',
        ]);

        $mp1Posts = (int) $validated['marketplace_1_posts'];
        $mp2Posts = (int) $validated['marketplace_2_posts'];
        $mp3Posts = (int) $validated['marketplace_3_posts'];
        $rowTotal = $mp1Posts + $mp2Posts + $mp3Posts;

        $grapari->update([
            'marketplace_1_name' => trim((string) ($validated['marketplace_1_name'] ?? '')) ?: null,
            'marketplace_1_posts' => $mp1Posts,
            'marketplace_2_name' => trim((string) ($validated['marketplace_2_name'] ?? '')) ?: null,
            'marketplace_2_posts' => $mp2Posts,
            'marketplace_3_name' => trim((string) ($validated['marketplace_3_name'] ?? '')) ?: null,
            'marketplace_3_posts' => $mp3Posts,
            'total_contents' => $rowTotal,
        ]);

        if ($request->expectsJson()) {
            $allGraparis = Grapari::orderBy('rank')->get();

            return response()->json([
                'success' => true,
                'message' => "Data Marketplace {$grapari->name} berhasil disimpan!",
                'grapari' => $grapari->fresh(),
                'summary' => $this->buildSummaryMetrics($allGraparis),
            ]);
        }

        return redirect()->route('dashboard')
            ->with('success', "Data Marketplace & jumlah postingan {$grapari->name} berhasil diperbarui!");
    }

    /**
     * Save or update Postingan 1..5 slot (Facebook link, Likes, Komentar, Share) for a GraPARI branch.
     */
    public function saveGrapariPostSlot(Request $request, Grapari $grapari, int $slot, FacebookPostExtractor $extractor): RedirectResponse
    {
        if ($slot < 1 || $slot > 5) {
            abort(404);
        }

        if ($request->session()->get('grapari_role') === 'branch') {
            $branchId = (int) $request->session()->get('grapari_branch_id');
            if ($branchId !== (int) $grapari->id) {
                abort(403, 'Anda hanya dapat mengubah postingan GraPARI Anda sendiri.');
            }
        }

        $validated = $request->validate([
            'marketplace_slot' => 'nullable|integer|in:1,2,3',
            'post_url' => 'nullable|url|max:500',
            'fb_cookie' => 'nullable|string|max:4000',
            'title' => 'nullable|string|max:180',
            'likes' => 'nullable|integer|min:0',
            'comments' => 'nullable|integer|min:0',
            'shares' => 'nullable|integer|min:0',
        ]);

        $mpSlot = (int) ($validated['marketplace_slot'] ?? 1);

        $extracted = ! empty($validated['post_url'])
            ? $extractor->extractFromUrl($validated['post_url'], $validated['fb_cookie'] ?? null)
            : null;

        $selectedMonthFallback = $request->filled('selected_month')
            ? $this->resolveSelectedMonth((string) $request->input('selected_month'))
            : null;

        $targetPublishedAt = ! empty($extracted['published_at'])
            ? Carbon::parse($extracted['published_at'], config('app.timezone'))
            : ($selectedMonthFallback && $selectedMonthFallback->format('Y-m') !== Carbon::now()->format('Y-m')
                ? $selectedMonthFallback->copy()->startOfMonth()->setTime(now()->hour, now()->minute)
                : now());

        $targetMonthStart = $targetPublishedAt->copy()->startOfMonth();
        $targetMonthEnd = $targetPublishedAt->copy()->endOfMonth();

        $existing = SocialContent::where('grapari_id', $grapari->id)
            ->where('marketplace_slot', $mpSlot)
            ->where('post_slot', $slot)
            ->whereBetween('published_at', [$targetMonthStart, $targetMonthEnd])
            ->first();

        $title = ! empty($validated['title'])
            ? $validated['title']
            : ($extracted['title'] ?? ($existing->title ?? "Postingan {$slot} — {$grapari->name}"));

        $likes = isset($validated['likes']) && $validated['likes'] !== ''
            ? (int) $validated['likes']
            : ($extracted['likes'] ?? 0);

        $comments = isset($validated['comments']) && $validated['comments'] !== ''
            ? (int) $validated['comments']
            : ($extracted['comments'] ?? 0);

        $shares = isset($validated['shares']) && $validated['shares'] !== ''
            ? (int) $validated['shares']
            : ($extracted['shares'] ?? 0);

        $publishedAt = ! empty($extracted['published_at'])
            ? $targetPublishedAt
            : ($existing->published_at ?? $targetPublishedAt);

        $payload = [
            'grapari_id' => $grapari->id,
            'marketplace_slot' => $mpSlot,
            'post_slot' => $slot,
            'post_url' => $validated['post_url'] ?? null,
            'title' => $title,
            'campaign_tag' => $extracted['campaign_tag'] ?? ($existing->campaign_tag ?? 'Paket JITU'),
            'banner_subtitle' => $extracted['banner_subtitle'] ?? ($existing->banner_subtitle ?? 'Internet Lebih Cepat Harga Lebih Hemat!'),
            'platform' => "Marketplace {$mpSlot}",
            'likes' => $likes,
            'comments' => $comments,
            'direct_chats' => $shares,
            'status' => 'Published',
            'published_at' => $publishedAt,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            SocialContent::create($payload);
            $slotCol = "marketplace_{$mpSlot}_posts";
            $grapari->increment($slotCol);
        }

        $this->recalculateAllGrapariAndTrendMetrics();

        $postMonthKey = $publishedAt->format('Y-m');
        $redirectParams = $postMonthKey !== Carbon::now()->format('Y-m') ? ['month' => $postMonthKey] : [];

        return redirect()->to(route('dashboard', $redirectParams)."#grapari-posts-{$grapari->id}")
            ->with('success', "Postingan {$slot} pada {$grapari->name} berhasil disimpan!");
    }

    /**
     * Automatically extract title, likes, comments, and shares from a pasted Facebook URL.
     */
    public function fetchLinkMetrics(Request $request, FacebookPostExtractor $extractor): JsonResponse
    {
        $validated = $request->validate([
            'post_url' => 'required|url|max:500',
            'fb_cookie' => 'nullable|string|max:4000',
        ]);

        $extracted = $extractor->extractFromUrl(
            $validated['post_url'],
            $validated['fb_cookie'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $extracted,
        ]);
    }

    /**
     * Store a new Facebook Marketplace / Personal post content item.
     * Automatically increments the selected Marketplace slot's post count.
     */
    public function storeContent(Request $request, FacebookPostExtractor $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'grapari_id' => 'required|exists:graparis,id',
            'marketplace_slot' => 'nullable|integer|in:1,2,3',
            'post_slot' => 'nullable|integer|in:1,2,3,4,5',
            'post_url' => 'nullable|url|max:500',
            'fb_cookie' => 'nullable|string|max:4000',
            'title' => 'nullable|string|max:180',
            'campaign_tag' => 'nullable|string|max:50',
            'banner_subtitle' => 'nullable|string|max:120',
            'likes' => 'nullable|integer|min:0',
            'comments' => 'nullable|integer|min:0',
            'shares' => 'nullable|integer|min:0',
            'direct_chats' => 'nullable|integer|min:0',
            'set_featured' => 'nullable|boolean',
        ]);

        $extracted = ! empty($validated['post_url'])
            ? $extractor->extractFromUrl($validated['post_url'], $validated['fb_cookie'] ?? null)
            : null;

        $title = ! empty($validated['title'])
            ? $validated['title']
            : ($extracted['title'] ?? 'Promo IndiHome Paket JITU Terbaru untuk Anda!');

        $campaignTag = ! empty($validated['campaign_tag'])
            ? $validated['campaign_tag']
            : ($extracted['campaign_tag'] ?? 'Paket JITU');

        $bannerSubtitle = ! empty($validated['banner_subtitle'])
            ? $validated['banner_subtitle']
            : ($extracted['banner_subtitle'] ?? 'Internet Lebih Cepat Harga Lebih Hemat!');

        $likes = $extracted
            ? (int) $extracted['likes']
            : (int) ($validated['likes'] ?? 0);

        $comments = $extracted
            ? (int) $extracted['comments']
            : (int) ($validated['comments'] ?? 0);

        $sharesInput = $validated['shares'] ?? $validated['direct_chats'] ?? null;
        $shares = $extracted
            ? (int) $extracted['shares']
            : (int) ($sharesInput ?? 0);

        $extractedPublishedAt = ! empty($extracted['published_at'])
            ? Carbon::parse($extracted['published_at'], config('app.timezone'))
            : null;

        if (! empty($validated['set_featured'])) {
            SocialContent::query()->update(['is_featured' => false]);
        }

        $targetGrapariId = ($request->session()->get('grapari_role') === 'branch' && $request->session()->get('grapari_branch_id'))
            ? (int) $request->session()->get('grapari_branch_id')
            : (int) $validated['grapari_id'];

        $slot = (int) ($validated['marketplace_slot'] ?? 1);

        $requestedPostSlot = ! empty($validated['post_slot']) ? (int) $validated['post_slot'] : null;

        $targetPublishedAt = $extractedPublishedAt ?? now();
        $targetMonthStart = $targetPublishedAt->copy()->startOfMonth();
        $targetMonthEnd = $targetPublishedAt->copy()->endOfMonth();

        if ($requestedPostSlot) {
            $existingSlotContent = SocialContent::where('grapari_id', $targetGrapariId)
                ->where('marketplace_slot', $slot)
                ->where('post_slot', $requestedPostSlot)
                ->whereBetween('published_at', [$targetMonthStart, $targetMonthEnd])
                ->first();

            $slotPayload = [
                'grapari_id' => $targetGrapariId,
                'marketplace_slot' => $slot,
                'post_slot' => $requestedPostSlot,
                'post_url' => $validated['post_url'] ?? null,
                'title' => $title,
                'campaign_tag' => $campaignTag,
                'banner_subtitle' => $bannerSubtitle,
                'platform' => "Marketplace {$slot}",
                'likes' => $likes,
                'comments' => $comments,
                'direct_chats' => $shares,
                'status' => 'Published',
                'is_featured' => ! empty($validated['set_featured']),
                'published_at' => $extractedPublishedAt ?? ($existingSlotContent->published_at ?? $targetPublishedAt),
            ];

            if ($existingSlotContent) {
                $existingSlotContent->update($slotPayload);
            } else {
                SocialContent::create($slotPayload);
            }

            $targetGrapari = Grapari::find($targetGrapariId);
            if ($targetGrapari && ! $existingSlotContent) {
                $slotCol = "marketplace_{$slot}_posts";
                $targetGrapari->increment($slotCol);
            }
        } else {
            // Assign next available post_slot (1..5) for this GraPARI + Marketplace slot within the post's month
            $usedPostSlots = SocialContent::where('grapari_id', $targetGrapariId)
                ->where('marketplace_slot', $slot)
                ->whereNotNull('post_slot')
                ->whereBetween('published_at', [$targetMonthStart, $targetMonthEnd])
                ->pluck('post_slot')
                ->map(fn ($s) => (int) $s)
                ->all();

            $assignedPostSlot = null;
            for ($s = 1; $s <= 5; $s++) {
                if (! in_array($s, $usedPostSlots, true)) {
                    $assignedPostSlot = $s;
                    break;
                }
            }

            SocialContent::create([
                'grapari_id' => $targetGrapariId,
                'marketplace_slot' => $slot,
                'post_slot' => $assignedPostSlot,
                'post_url' => $validated['post_url'] ?? null,
                'title' => $title,
                'campaign_tag' => $campaignTag,
                'banner_subtitle' => $bannerSubtitle,
                'platform' => "Marketplace {$slot}",
                'likes' => $likes,
                'comments' => $comments,
                'direct_chats' => $shares,
                'status' => 'Published',
                'is_featured' => ! empty($validated['set_featured']),
                'published_at' => $targetPublishedAt,
            ]);

            $targetGrapari = Grapari::find($targetGrapariId);
            if ($targetGrapari) {
                $slotCol = "marketplace_{$slot}_posts";
                $targetGrapari->increment($slotCol);
            }
        }

        $this->recalculateAllGrapariAndTrendMetrics();

        $postMonthKey = $targetPublishedAt->format('Y-m');
        $postMonthLabel = $this->formatIndonesianMonthLabel($targetPublishedAt);
        $redirectParams = $postMonthKey !== Carbon::now()->format('Y-m') ? ['month' => $postMonthKey] : [];

        return redirect()->route('dashboard', $redirectParams)
            ->with('success', "Postingan berhasil ditambahkan ke Marketplace {$slot} ({$targetGrapari?->name}) untuk periode {$postMonthLabel}!");
    }

    /**
     * Delete a content item and recalculate all GraPARI and chart metrics.
     */
    public function destroyContent(SocialContent $content): RedirectResponse
    {
        $grapari = $content->grapari;
        $slot = in_array((int) $content->marketplace_slot, [1, 2, 3], true) ? (int) $content->marketplace_slot : 1;
        $content->delete();

        if ($grapari) {
            $col = "marketplace_{$slot}_posts";
            $grapari->update([
                $col => max(0, (int) $grapari->{$col} - 1),
            ]);
        }

        $this->recalculateAllGrapariAndTrendMetrics();

        return redirect()->route('dashboard')
            ->with('success', 'Postingan berhasil dihapus & jumlah postingan telah diperbarui.');
    }

    /**
     * Re-sync a single content item's Likes, Comments, and Shares from its saved Facebook link.
     */
    public function syncContentMetrics(Request $request, SocialContent $content, FacebookPostExtractor $extractor): RedirectResponse
    {
        if (empty($content->post_url)) {
            return redirect()->route('dashboard')
                ->with('success', 'Konten tidak memiliki link Facebook untuk disinkronkan.');
        }

        $fbCookie = $request->input('fb_cookie');
        $updated = $this->syncSingleContentRecord($content, $extractor, is_string($fbCookie) ? $fbCookie : null);

        $msg = $updated
            ? "Metrik untuk \"{$content->title}\" berhasil diperbarui secara real-time dari Facebook!"
            : "Metrik untuk \"{$content->title}\" sudah sesuai.";

        return redirect()->route('dashboard')
            ->with('success', $msg);
    }

    /**
     * Real-time background Auto-Sync endpoint that checks saved Facebook URLs and returns updated dashboard state.
     */
    public function syncAllMetrics(Request $request, FacebookPostExtractor $extractor): JsonResponse
    {
        $fbCookie = $request->input('fb_cookie');
        $updatedCount = $this->performBulkFacebookSync($extractor, is_string($fbCookie) ? $fbCookie : null);

        $this->recalculateAllGrapariAndTrendMetrics();

        $selectedMonthStart = $this->resolveSelectedMonth($request->input('month'));
        $monthlyData = $this->buildMonthlyDashboardData($selectedMonthStart);

        return response()->json([
            'success' => true,
            'updated_count' => $updatedCount,
            'synced_at' => now()->format('H:i:s'),
            'selected_month' => $monthlyData['selectedMonth'],
            'summary' => $monthlyData['summary'],
            'featured_content' => $monthlyData['featuredContent'],
            'graparis' => $monthlyData['graparis'],
            'contents' => $monthlyData['contents'],
            'daily_metrics' => $monthlyData['dailyMetrics'],
        ]);
    }

    /**
     * Sync all non-demo Facebook URLs and update content & GraPARI aggregates if live numbers changed.
     */
    public function performBulkFacebookSync(FacebookPostExtractor $extractor, ?string $fbCookie = null): int
    {
        $contentsToSync = SocialContent::with('grapari')
            ->whereNotNull('post_url')
            ->where('post_url', '!=', '')
            ->orderByDesc('published_at')
            ->limit(15)
            ->get();

        $updatedCount = 0;

        foreach ($contentsToSync as $content) {
            if ($this->syncSingleContentRecord($content, $extractor, $fbCookie)) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Sync a single SocialContent record with live Facebook metrics.
     */
    protected function syncSingleContentRecord(SocialContent $content, FacebookPostExtractor $extractor, ?string $fbCookie = null): bool
    {
        if (empty($content->post_url)) {
            return false;
        }

        $extracted = $extractor->extractFromUrl($content->post_url, $fbCookie);

        if (! $extracted['has_live_metrics'] && ! $extracted['has_live_date']) {
            return false;
        }

        $extractedDate = ! empty($extracted['published_at'])
            ? Carbon::parse($extracted['published_at'], config('app.timezone'))
            : null;

        $hasMetricChanges = $extracted['has_live_metrics'] && (
            $extracted['likes'] !== $content->likes
            || $extracted['comments'] !== $content->comments
            || $extracted['shares'] !== $content->direct_chats
        );

        $hasDateChanges = $extractedDate !== null
            && (! $content->published_at || $extractedDate->timestamp !== $content->published_at->timestamp);

        $hasChanges = $hasMetricChanges || $hasDateChanges;

        $updatePayload = [];
        if ($extracted['has_live_metrics']) {
            $updatePayload['likes'] = $extracted['likes'];
            $updatePayload['comments'] = $extracted['comments'];
            $updatePayload['direct_chats'] = $extracted['shares'];
        }
        if ($extractedDate !== null) {
            $updatePayload['published_at'] = $extractedDate;
        }

        if ($updatePayload !== []) {
            $content->update($updatePayload);
        }

        if ($hasChanges) {
            $this->recalculateAllGrapariAndTrendMetrics();
        }

        return $hasChanges;
    }

    /**
     * Recalculate every GraPARI's totals, marketplace post counts, and engagement metrics.
     */
    public function recalculateAllGrapariAndTrendMetrics(): void
    {
        $allContents = SocialContent::all();
        $allGraparis = Grapari::orderBy('rank')->get();

        foreach ($allGraparis as $g) {
            $branchContents = $allContents->where('grapari_id', $g->id);

            $linkedMp1 = $branchContents->where('marketplace_slot', 1)->count();
            $linkedMp2 = $branchContents->where('marketplace_slot', 2)->count();
            $linkedMp3 = $branchContents->where('marketplace_slot', 3)->count();

            // Preserve manual post counts if higher than linked contents, otherwise sync at least linked count
            $mp1Posts = max((int) $g->marketplace_1_posts, $linkedMp1);
            $mp2Posts = max((int) $g->marketplace_2_posts, $linkedMp2);
            $mp3Posts = max((int) $g->marketplace_3_posts, $linkedMp3);
            $totalPosts = $mp1Posts + $mp2Posts + $mp3Posts;

            $likes = (int) $branchContents->sum('likes');
            $comments = (int) $branchContents->sum('comments');
            $shares = (int) $branchContents->sum('direct_chats');
            $branchInteractions = $likes + $comments + $shares;

            $rate = $totalPosts > 0
                ? round($branchInteractions / $totalPosts, 1)
                : 0.0;

            $g->update([
                'marketplace_1_posts' => $mp1Posts,
                'marketplace_2_posts' => $mp2Posts,
                'marketplace_3_posts' => $mp3Posts,
                'total_contents' => $totalPosts,
                'likes' => $likes,
                'comments' => $comments,
                'direct_chats' => $shares,
                'chart_likes' => $likes,
                'chart_comments' => $comments,
                'chart_direct_chats' => $shares,
                'engagement_rate' => min(9999.9, $rate),
            ]);
        }

        $this->rebuildRealTimeDailyMetrics($allContents);
    }

    /**
     * Rebuild the monthly daily_metrics table for the current calendar month.
     *
     * @param  Collection<int, SocialContent>  $allContents
     */
    protected function rebuildRealTimeDailyMetrics(Collection $allContents): void
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $today = Carbon::now()->startOfDay();
        $startOfMonth = $today->copy()->startOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        $groupedByDate = $allContents->groupBy(function (SocialContent $content) use ($today) {
            return ($content->published_at ?? $today)->toDateString();
        });

        DailyMetric::query()->delete();

        $rows = [];
        $nowTimestamp = now();

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $startOfMonth->copy()->day($day);
            $dateStr = $date->toDateString();
            $label = $date->day.' '.$months[$date->month];

            /** @var Collection<int, SocialContent> $dayContents */
            $dayContents = $groupedByDate->get($dateStr, collect());

            $rows[] = [
                'metric_date' => $dateStr,
                'label' => $label,
                'likes' => (int) $dayContents->sum('likes'),
                'comments' => (int) $dayContents->sum('comments'),
                'direct_chats' => (int) $dayContents->sum('direct_chats'),
                'created_at' => $nowTimestamp,
                'updated_at' => $nowTimestamp,
            ];
        }

        DailyMetric::insert($rows);
    }

    /**
     * Resolve a requested YYYY-MM string into the start of that month, defaulting to the current running month.
     */
    protected function resolveSelectedMonth(mixed $requestedMonth): Carbon
    {
        if (is_string($requestedMonth) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedMonth) === 1) {
            return Carbon::createFromFormat('Y-m', $requestedMonth, config('app.timezone'))->startOfMonth();
        }

        return Carbon::now()->startOfMonth();
    }

    /**
     * Format a month date into Indonesian Month + Year (e.g. "Desember 2026").
     */
    protected function formatIndonesianMonthLabel(Carbon $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($months[$date->month] ?? $date->format('F')).' '.$date->year;
    }

    /**
     * Build monthly dashboard datasets for the selected calendar month while preserving all previous months.
     *
     * @return array{
     *     graparis: Collection<int, Grapari>,
     *     contents: Collection<int, SocialContent>,
     *     featuredContent: ?SocialContent,
     *     dailyMetrics: Collection<int, object>,
     *     summary: array<string, int|float>,
     *     topGrapari: ?Grapari,
     *     selectedMonth: string,
     *     currentMonth: string,
     *     selectedMonthLabel: string,
     *     isCurrentMonth: bool,
     *     availableMonths: array<int, array<string, mixed>>
     * }
     */
    protected function buildMonthlyDashboardData(Carbon $selectedMonthStart): array
    {
        $monthStart = $selectedMonthStart->copy()->startOfMonth();
        $monthEnd = $selectedMonthStart->copy()->endOfMonth();
        $currentMonthStart = Carbon::now()->startOfMonth();
        $selectedMonthKey = $monthStart->format('Y-m');
        $currentMonthKey = $currentMonthStart->format('Y-m');
        $isCurrentMonth = $selectedMonthKey === $currentMonthKey;

        $dbGraparis = Grapari::orderBy('rank')->get();
        $allContents = SocialContent::with('grapari')
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->get();

        $monthContents = $allContents->filter(function (SocialContent $content) use ($monthStart, $monthEnd): bool {
            return $content->published_at !== null
                && $content->published_at->betweenIncluded($monthStart, $monthEnd);
        })->values();

        $monthlyGraparis = $dbGraparis->map(function (Grapari $g) use ($allContents, $monthContents, $isCurrentMonth): Grapari {
            $clone = clone $g;
            $allBranch = $allContents->where('grapari_id', $g->id);
            $monthBranch = $monthContents->where('grapari_id', $g->id);

            $manualOffsetMp1 = max(0, (int) $g->marketplace_1_posts - $allBranch->where('marketplace_slot', 1)->count());
            $manualOffsetMp2 = max(0, (int) $g->marketplace_2_posts - $allBranch->where('marketplace_slot', 2)->count());
            $manualOffsetMp3 = max(0, (int) $g->marketplace_3_posts - $allBranch->where('marketplace_slot', 3)->count());

            $mp1Posts = $monthBranch->where('marketplace_slot', 1)->count() + ($isCurrentMonth ? $manualOffsetMp1 : 0);
            $mp2Posts = $monthBranch->where('marketplace_slot', 2)->count() + ($isCurrentMonth ? $manualOffsetMp2 : 0);
            $mp3Posts = $monthBranch->where('marketplace_slot', 3)->count() + ($isCurrentMonth ? $manualOffsetMp3 : 0);
            $totalContents = $mp1Posts + $mp2Posts + $mp3Posts;

            $likes = (int) $monthBranch->sum('likes');
            $comments = (int) $monthBranch->sum('comments');
            $shares = (int) $monthBranch->sum('direct_chats');
            $engTotal = $likes + $comments + $shares;

            $clone->marketplace_1_posts = $mp1Posts;
            $clone->marketplace_2_posts = $mp2Posts;
            $clone->marketplace_3_posts = $mp3Posts;
            $clone->total_contents = $totalContents;
            $clone->likes = $likes;
            $clone->comments = $comments;
            $clone->direct_chats = $shares;
            $clone->engagement_rate = $totalContents > 0
                ? round(min(25, ($engTotal / max(1, $totalContents * 80)) * 100), 1)
                : 0.0;

            return $clone;
        })->values();

        $featuredContent = $monthContents->firstWhere('is_featured', true) ?? $monthContents->first();
        $dailyMetrics = $this->buildMonthlyDailyMetrics($monthStart, $monthContents);
        $summary = $this->buildSummaryMetrics($monthlyGraparis);
        $topGrapari = $monthlyGraparis->sortByDesc(fn (Grapari $g): int => (int) $g->total_contents)->first()
            ?? $monthlyGraparis->first();

        $availableMonths = $this->buildAvailableMonths($allContents, $currentMonthStart, $monthStart);

        return [
            'graparis' => $monthlyGraparis,
            'contents' => $monthContents,
            'featuredContent' => $featuredContent,
            'dailyMetrics' => $dailyMetrics,
            'summary' => $summary,
            'topGrapari' => $topGrapari,
            'selectedMonth' => $selectedMonthKey,
            'currentMonth' => $currentMonthKey,
            'selectedMonthLabel' => $this->formatIndonesianMonthLabel($monthStart),
            'isCurrentMonth' => $isCurrentMonth,
            'availableMonths' => $availableMonths,
        ];
    }

    /**
     * Build daily chart baseline rows for any selected calendar month.
     *
     * @param  Collection<int, SocialContent>  $monthContents
     * @return Collection<int, object>
     */
    protected function buildMonthlyDailyMetrics(Carbon $monthStart, Collection $monthContents): Collection
    {
        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $daysInMonth = $monthStart->daysInMonth;
        $groupedByDate = $monthContents->groupBy(function (SocialContent $content) use ($monthStart): string {
            return ($content->published_at ?? $monthStart)->toDateString();
        });

        $rows = collect();
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $monthStart->copy()->day($day);
            $dateStr = $date->toDateString();
            $dayContents = $groupedByDate->get($dateStr, collect());

            $rows->push((object) [
                'metric_date' => $dateStr,
                'label' => $date->day.' '.$shortMonths[$date->month],
                'likes' => (int) $dayContents->sum('likes'),
                'comments' => (int) $dayContents->sum('comments'),
                'direct_chats' => (int) $dayContents->sum('direct_chats'),
            ]);
        }

        return $rows;
    }

    /**
     * Build selectable list of current running month + previous months + all archived months with data.
     *
     * @param  Collection<int, SocialContent>  $allContents
     * @return array<int, array<string, mixed>>
     */
    protected function buildAvailableMonths(Collection $allContents, Carbon $currentMonthStart, Carbon $selectedMonthStart): array
    {
        $monthMap = [];
        $currentKey = $currentMonthStart->format('Y-m');

        $registerMonth = function (Carbon $date) use (&$monthMap, $currentKey, $allContents): void {
            $mStart = $date->copy()->startOfMonth();
            $key = $mStart->format('Y-m');
            if (isset($monthMap[$key])) {
                return;
            }

            $postCount = $allContents->filter(function (SocialContent $c) use ($key): bool {
                return $c->published_at !== null && $c->published_at->format('Y-m') === $key;
            })->count();

            $monthMap[$key] = [
                'key' => $key,
                'label' => $this->formatIndonesianMonthLabel($mStart),
                'is_current' => $key === $currentKey,
                'post_count' => $postCount,
            ];
        };

        $registerMonth($currentMonthStart);
        $registerMonth($selectedMonthStart);

        for ($i = 1; $i <= 5; $i++) {
            $registerMonth($currentMonthStart->copy()->subMonths($i));
        }

        foreach ($allContents as $content) {
            if ($content->published_at !== null) {
                $registerMonth($content->published_at);
            }
        }

        krsort($monthMap);

        return array_values($monthMap);
    }

    public function resetDemo(): RedirectResponse
    {
        Artisan::call('db:seed', ['--force' => true]);

        return redirect()->route('dashboard')
            ->with('success', 'Seluruh data Marketplace GraPARI telah di-reset ke 0!');
    }
}
