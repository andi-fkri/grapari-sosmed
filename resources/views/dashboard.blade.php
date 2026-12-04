<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>GraPARI Social Media Monitoring - Cluster Northern Manado</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,600;1,700&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        body {
            background: #EEF2F8;
            color: #1E293B;
        }
        .dashboard-shell {
            background: linear-gradient(145deg, #F6F8FC 0%, #EEF2F8 100%);
            min-height: 100vh;
        }
        .card-glass {
            background: #FFFFFF;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 4px 20px -4px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        }
        .nav-active {
            background: linear-gradient(90deg, #E51C28 0%, #D41420 100%);
            color: #FFFFFF !important;
            box-shadow: 0 8px 18px -4px rgba(229, 28, 40, 0.42);
        }
        .pill-active-red {
            background: linear-gradient(90deg, #E51C28 0%, #D41420 100%);
            color: #FFFFFF;
            box-shadow: 0 4px 10px -2px rgba(229, 28, 40, 0.35);
        }
        .row-my-branch {
            background: linear-gradient(90deg, #FEF2F2 0%, #FFF7F7 50%, #FEF2F2 100%);
        }
        .jitu-banner {
            background: radial-gradient(circle at 75% 25%, #EF233C 0%, #B80D1E 55%, #6A040F 100%);
            position: relative;
            overflow: hidden;
        }
        .jitu-banner::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.06) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.06) 1px, transparent 1px);
            background-size: 14px 14px;
            pointer-events: none;
        }
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #F1F5F9;
        }
        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 9999px;
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="antialiased selection:bg-red-600 selection:text-white">

@php
    $displayGraparis = (!empty($isBranchUser) && !empty($branchGrapari))
        ? $graparis->where('id', $branchGrapari->id)
        : $graparis;

    $sumMp1 = (int) $displayGraparis->sum('marketplace_1_posts');
    $sumMp2 = (int) $displayGraparis->sum('marketplace_2_posts');
    $sumMp3 = (int) $displayGraparis->sum('marketplace_3_posts');
    $grandTotalPosts = $sumMp1 + $sumMp2 + $sumMp3;

    $initialSelectedGrapari = !empty($selectedGrapariId)
        ? $displayGraparis->firstWhere('id', (int) $selectedGrapariId)
        : null;

    $jsContents = $contents->map(function ($c) {
        return [
            'id' => $c->id,
            'grapari_id' => $c->grapari_id,
            'marketplace_slot' => $c->marketplace_slot ?? 1,
            'post_slot' => $c->post_slot,
            'title' => $c->title,
            'likes' => (int) $c->likes,
            'comments' => (int) $c->comments,
            'direct_chats' => (int) $c->direct_chats,
            'post_url' => $c->post_url,
            'published_ts' => optional($c->published_at)->timestamp ?? 0,
            'published_display' => optional($c->published_at)->format('d M Y • H:i') ?? '-',
        ];
    })->values();
@endphp

<div class="dashboard-shell flex min-h-screen relative">
    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="mobileSidebarBackdrop" onclick="closeMobileSidebar()"
        class="no-print fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-2xs hidden lg:hidden transition-opacity"></div>

    <!-- ==================== LEFT SIDEBAR ==================== -->
    <aside id="appSidebar" style="background-color: #FFFFFF;"
        class="no-print fixed inset-y-0 left-0 z-50 w-[245px] -translate-x-full lg:translate-x-0 lg:static lg:w-[205px] shrink-0 bg-white border-r border-slate-200/80 flex flex-col justify-between overflow-y-auto lg:overflow-hidden select-none transition-transform duration-300 ease-in-out shadow-2xl lg:shadow-none">
        <div>
            <!-- Telkomsel Official 2021 Wordmark Logo Header -->
            <div class="px-6 lg:px-7 pt-6 lg:pt-7 pb-5 lg:pb-6 flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center group">
                    <img src="{{ asset('telkomsel-logo.svg') }}" alt="Telkomsel" class="h-6 lg:h-[26px] w-auto group-hover:opacity-90 transition">
                </a>
                <button type="button" onclick="closeMobileSidebar()"
                    class="lg:hidden w-8 h-8 rounded-lg bg-slate-100 text-slate-600 hover:text-slate-900 flex items-center justify-center font-bold text-lg">
                    &times;
                </button>
            </div>

            <!-- Navigation Menu -->
            <nav class="px-3.5 space-y-1.5 mt-1">
                @if(!empty($isBranchUser) && !empty($branchGrapari))
                    <button type="button" onclick="switchTab('dashboard'); closeMobileSidebar();" id="nav-dashboard"
                        class="w-full flex items-center gap-3.5 px-4 py-3 rounded-xl text-[14px] font-semibold transition-all duration-200 nav-active cursor-pointer">
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z" />
                            <path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z" />
                        </svg>
                        <span>Dashboard</span>
                    </button>

                    <button type="button" onclick="openAddContentModal({{ $branchGrapari->id }}); closeMobileSidebar();"
                        class="w-full flex items-center gap-3.5 px-4 py-3 rounded-xl text-[14px] font-semibold transition-all duration-200 text-slate-600 hover:bg-slate-100/80 cursor-pointer">
                        <svg class="w-5 h-5 shrink-0 text-[#E11D2B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Tambah Konten</span>
                    </button>
                @else
                    <button type="button" onclick="switchTab('dashboard'); closeMobileSidebar();" id="nav-dashboard"
                        class="w-full flex items-center gap-3.5 px-4 py-3 rounded-xl text-[14px] font-semibold transition-all duration-200 {{ $activeTab === 'dashboard' ? 'nav-active' : 'text-slate-600 hover:bg-slate-100/80' }} cursor-pointer">
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z" />
                            <path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z" />
                        </svg>
                        <span>Dashboard</span>
                    </button>

                    <button type="button" onclick="switchTab('laporan'); closeMobileSidebar();" id="nav-laporan"
                        class="w-full flex items-center gap-3.5 px-4 py-3 rounded-xl text-[14px] font-semibold transition-all duration-200 border-b border-slate-100 {{ $activeTab === 'laporan' ? 'nav-active' : 'text-slate-600 hover:bg-slate-100/80' }} cursor-pointer">
                        <svg class="w-5 h-5 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2.5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m7 14 3.5-3.5 2.5 2.5L17 9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 9h3v3" />
                        </svg>
                        <span>Laporan</span>
                    </button>

                    <button type="button" onclick="switchTab('pengaturan'); closeMobileSidebar();" id="nav-pengaturan"
                        class="w-full flex items-center gap-3.5 px-4 py-3 rounded-xl text-[14px] font-semibold transition-all duration-200 {{ $activeTab === 'pengaturan' ? 'nav-active' : 'text-slate-600 hover:bg-slate-100/80' }} cursor-pointer">
                        <svg class="w-5 h-5 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <span>Pengaturan</span>
                    </button>
                @endif
            </nav>
        </div>

        <!-- Bottom Telkomsel Official Product Logos (IndiHome, Orbit, Halo) + Decorative Red Wave -->
        <div class="relative pt-8 pb-28 px-4">
            <div class="relative z-10 flex flex-col items-center space-y-3">
                <div class="w-full py-2 px-3 rounded-xl bg-slate-50/90 border border-slate-200/70 flex flex-col items-center justify-center shadow-2xs">
                    <div class="inline-flex flex-col items-end leading-none">
                        <span class="text-[21px] font-black tracking-tight text-[#ED0226]" style="letter-spacing: -0.03em;">
                            IndiHome
                        </span>
                        <span class="text-[8.5px] font-bold text-[#001A41] tracking-normal mt-0.5">
                            by <strong class="font-extrabold text-[#ED0226]">Telkomsel</strong>
                        </span>
                    </div>
                </div>

                <div class="w-full grid grid-cols-2 gap-2">
                    <div class="py-2 px-2.5 rounded-xl bg-slate-50/90 border border-slate-200/70 flex flex-col items-center justify-center shadow-2xs">
                        <div class="inline-flex flex-col items-start leading-none">
                            <span class="text-[8px] font-extrabold text-[#001A41] tracking-tight">Telkomsel</span>
                            <span class="text-[17px] font-black text-[#ED0226] tracking-tight -mt-0.5" style="letter-spacing: -0.03em;">
                                Orbit
                            </span>
                        </div>
                    </div>

                    <div class="py-2 px-2.5 rounded-xl bg-slate-50/90 border border-slate-200/70 flex flex-col items-center justify-center shadow-2xs">
                        <div class="inline-flex flex-col items-start leading-none">
                            <span class="text-[8px] font-extrabold text-[#001A41] tracking-tight">Telkomsel</span>
                            <span class="text-[17px] font-black text-[#ED0226] tracking-tight -mt-0.5" style="letter-spacing: -0.03em;">
                                Halo
                            </span>
                        </div>
                    </div>
                </div>

                <span class="text-[10.5px] font-bold text-[#001A41]/80 tracking-tight pt-0.5">
                    #MelayaniSepenuhHati
                </span>
            </div>

            <div class="absolute bottom-0 left-0 right-0 h-28 pointer-events-none overflow-hidden">
                <svg class="w-full h-full" viewBox="0 0 230 120" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="sideWave1" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FCA5A5" stop-opacity="0.35"/>
                            <stop offset="100%" stop-color="#EF4444" stop-opacity="0.1"/>
                        </linearGradient>
                        <linearGradient id="sideWave2" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#E11D2B"/>
                            <stop offset="60%" stop-color="#B91C1C"/>
                            <stop offset="100%" stop-color="#7F1D1D"/>
                        </linearGradient>
                    </defs>
                    <path d="M0,15 C75,25 140,85 230,115 L230,120 L0,120 Z" fill="url(#sideWave1)" />
                    <path d="M0,38 C65,55 125,95 225,120 L0,120 Z" fill="#F87171" fill-opacity="0.35" />
                    <path d="M0,48 C65,68 110,102 185,120 L0,120 Z" fill="url(#sideWave2)" />
                    <path d="M0,78 C45,90 85,108 135,120 L0,120 Z" fill="#FCA5A5" fill-opacity="0.25" />
                </svg>
            </div>
        </div>
    </aside>

    <!-- ==================== MAIN CONTENT AREA ==================== -->
    <div class="flex-1 flex flex-col min-w-0 px-2.5 sm:px-4 py-4 sm:py-5">

        <!-- TOP HEADER BAR -->
        <header class="flex flex-col sm:flex-row sm:flex-wrap items-start sm:items-center justify-between gap-3.5 sm:gap-4 pb-4 sm:pb-5">
            <div class="flex items-center gap-2.5 sm:gap-3.5 w-full sm:w-auto">
                <!-- Mobile Hamburger Button -->
                <button type="button" onclick="openMobileSidebar()"
                    aria-label="Buka Menu"
                    class="no-print lg:hidden w-10 h-10 rounded-xl bg-white border border-slate-200/90 text-slate-700 hover:text-[#E11D2B] flex items-center justify-center shrink-0 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <!-- Official Telkomsel 2021+ Portal Icon -->
                <div class="w-10 h-11 sm:w-11 sm:h-12 shrink-0 flex items-center justify-center">
                    <img src="{{ asset('telkomsel-icon.svg') }}" alt="Telkomsel Portal" class="h-10 sm:h-12 w-auto drop-shadow-xs">
                </div>
                <div class="min-w-0 flex-1">
                    <h1 class="text-[17px] sm:text-[23px] font-extrabold text-slate-900 tracking-tight leading-tight truncate">
                        GraPARI Social Media Monitoring
                    </h1>
                    <p class="text-[11.5px] sm:text-[13.5px] font-medium text-slate-500 mt-0.5 truncate">
                        Cluster Northern Manado <span class="mx-1 text-slate-400">|</span> Facebook Marketplace
                    </p>
                </div>
            </div>

            <!-- Right: Action Buttons & Profile -->
            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2 sm:gap-3.5 w-full sm:w-auto">
                <div class="flex items-center gap-2">
                    <button type="button" onclick="openAddContentModal()"
                        class="no-print pill-active-red px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                        <span>+ Tambah Konten</span>
                    </button>

                    <button type="button" onclick="exportTableToCSV()"
                        class="no-print px-3 py-2 rounded-xl bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold transition cursor-pointer">
                        📥 Export Excel/CSV
                    </button>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3 pl-1">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-slate-400/80 text-white flex items-center justify-center shadow-inner shrink-0">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6 mt-1" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="leading-tight">
                            <div class="flex items-center gap-1">
                                <span class="text-[12.5px] sm:text-[13.5px] font-bold text-slate-800 truncate max-w-[130px] sm:max-w-none">{{ session('grapari_user', 'Admin') }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span>
                                <span class="text-[11px] font-medium text-slate-500">Online</span>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="no-print pl-1 border-l border-slate-200">
                        @csrf
                        <button type="submit" title="Keluar dari Dashboard"
                            class="inline-flex items-center gap-1 px-2.5 sm:px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-red-50 text-slate-600 hover:text-[#E11D2B] text-xs font-bold transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        @if(session('success'))
            <div class="mb-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between">
                <span>✅ {{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- PERIODE BULAN BAR -->
        <div class="no-print mb-4 card-glass rounded-2xl px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2.5">
                @if($isCurrentMonth)
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs font-bold">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>{{ $selectedMonthLabel }}</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-amber-500 inline-block"></span>
                        <span>Arsip Bulan: {{ $selectedMonthLabel }}</span>
                    </span>
                    <button type="button" onclick="changeDashboardMonth('{{ $currentMonth }}')"
                        class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition cursor-pointer">
                        Bulan Ini
                    </button>
                @endif
                <span id="realtimeClockBadge" class="text-[11.5px] font-semibold text-slate-500"></span>
            </div>

            <div class="flex items-center gap-2">
                <label for="monthFilterSelect" class="text-xs font-bold text-slate-600 whitespace-nowrap">Periode Bulan:</label>
                <select id="monthFilterSelect" onchange="changeDashboardMonth(this.value)"
                    class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-[#E11D2B] cursor-pointer">
                    @foreach($availableMonths as $mOption)
                        <option value="{{ $mOption['key'] }}" {{ $mOption['key'] === $selectedMonth ? 'selected' : '' }}>
                            {{ $mOption['label'] }}{{ $mOption['post_count'] > 0 ? ' • ' . $mOption['post_count'] . ' Post' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- ==================== TAB 1: MAIN MARKETPLACE TABLE DASHBOARD ==================== -->
        <main id="tab-dashboard" class="{{ !empty($initialSelectedGrapari) ? 'hidden' : ($activeTab === 'dashboard' ? 'block' : 'hidden') }} space-y-5">

            <!-- Summary Strip Cards -->
            <section class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <!-- Total GraPARI -->
                <div class="card-glass rounded-2xl p-4 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0 font-extrabold text-sm">
                        🏢
                    </div>
                    <div>
                        <p class="text-[11.5px] font-semibold text-slate-500">Total GraPARI</p>
                        <p class="text-2xl font-extrabold text-slate-900 leading-tight">{{ $displayGraparis->count() }}</p>
                    </div>
                </div>

                <!-- Total Marketplace 1 -->
                <div class="card-glass rounded-2xl p-4 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 font-extrabold text-xs">
                        MP 1
                    </div>
                    <div>
                        <p class="text-[11.5px] font-semibold text-slate-500">Postingan MP 1</p>
                        <p id="card-sum-mp1" class="text-2xl font-extrabold text-blue-700 leading-tight">{{ number_format($sumMp1, 0, ',', '.') }}</p>
                    </div>
                </div>

                <!-- Total Marketplace 2 -->
                <div class="card-glass rounded-2xl p-4 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 font-extrabold text-xs">
                        MP 2
                    </div>
                    <div>
                        <p class="text-[11.5px] font-semibold text-slate-500">Postingan MP 2</p>
                        <p id="card-sum-mp2" class="text-2xl font-extrabold text-purple-700 leading-tight">{{ number_format($sumMp2, 0, ',', '.') }}</p>
                    </div>
                </div>

                <!-- Total Marketplace 3 -->
                <div class="card-glass rounded-2xl p-4 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 font-extrabold text-xs">
                        MP 3
                    </div>
                    <div>
                        <p class="text-[11.5px] font-semibold text-slate-500">Postingan MP 3</p>
                        <p id="card-sum-mp3" class="text-2xl font-extrabold text-emerald-700 leading-tight">{{ number_format($sumMp3, 0, ',', '.') }}</p>
                    </div>
                </div>

                <!-- Akumulasi Semua Marketplace -->
                <div class="card-glass rounded-2xl p-4 flex items-center gap-3 col-span-2 lg:col-span-1 border-red-200/80 bg-gradient-to-br from-white to-red-50/40">
                    <div class="w-10 h-10 rounded-xl bg-red-100 text-[#E11D2B] flex items-center justify-center shrink-0 font-extrabold text-xs">
                        Σ
                    </div>
                    <div>
                        <p class="text-[11.5px] font-bold text-[#E11D2B]">Total Semua Postingan</p>
                        <p id="card-grand-total" class="text-2xl font-black text-slate-900 leading-tight">{{ number_format($grandTotalPosts, 0, ',', '.') }}</p>
                    </div>
                </div>
            </section>

            <!-- ==================== SECTION 1: TABEL UTAMA MONITORING MARKETPLACE PER GRAPARI ==================== -->
            <section class="card-glass rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Tabel Monitoring Marketplace per GraPARI
                        </h2>
                    </div>
                    <div class="no-print flex items-center gap-2">
                        <input type="text" id="searchGrapariInput" onkeyup="filterGrapariRows()"
                            placeholder="Cari nama GraPARI / marketplace..."
                            class="w-full sm:w-60 px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:border-[#E11D2B]">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="marketplaceMonitoringTable" class="w-full lg:table-fixed text-left border-collapse min-w-[920px] lg:min-w-0">
                        <colgroup class="hidden lg:table-column-group">
                            <col style="width: 4%;">
                            <col style="width: 15%;">
                            <col style="width: 16%;">
                            <col style="width: 7%;">
                            <col style="width: 16%;">
                            <col style="width: 7%;">
                            <col style="width: 16%;">
                            <col style="width: 7%;">
                            <col style="width: 12%;">
                        </colgroup>
                        <thead>
                            <!-- Top Grouped Header -->
                            <tr class="bg-slate-800 text-white text-[12px] font-extrabold uppercase tracking-wider">
                                <th rowspan="2" class="py-3 px-1.5 text-center border-r border-slate-700">No</th>
                                <th rowspan="2" class="py-3 px-2.5 border-r border-slate-700">Nama GraPARI</th>
                                <th colspan="2" class="py-2.5 px-2 text-center border-r border-b border-slate-700 bg-blue-900/60">Marketplace 1</th>
                                <th colspan="2" class="py-2.5 px-2 text-center border-r border-b border-slate-700 bg-purple-900/60">Marketplace 2</th>
                                <th colspan="2" class="py-2.5 px-2 text-center border-r border-b border-slate-700 bg-emerald-900/60">Marketplace 3</th>
                                <th rowspan="2" class="py-3 px-2 text-center bg-[#B80D1E]">Total Postingan</th>
                            </tr>
                            <!-- Sub-columns Header: Nama Marketplace + Jumlah Postingan beside each Marketplace -->
                            <tr class="bg-slate-100 border-b border-slate-200 text-xs font-extrabold text-slate-700">
                                <th class="py-2 px-2 border-r border-slate-200 bg-blue-50/70 text-blue-900">Nama Marketplace</th>
                                <th class="py-2 px-1 text-center border-r border-slate-200 bg-blue-50/40 text-blue-800">Jml Post</th>

                                <th class="py-2 px-2 border-r border-slate-200 bg-purple-50/70 text-purple-900">Nama Marketplace</th>
                                <th class="py-2 px-1 text-center border-r border-slate-200 bg-purple-50/40 text-purple-800">Jml Post</th>

                                <th class="py-2 px-2 border-r border-slate-200 bg-emerald-50/70 text-emerald-900">Nama Marketplace</th>
                                <th class="py-2 px-1 text-center border-r border-slate-200 bg-emerald-50/40 text-emerald-800">Jml Post</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-200/80 text-[13px]">
                            @foreach($displayGraparis as $g)
                                @php
                                    $rowTotal = (int) $g->marketplace_1_posts + (int) $g->marketplace_2_posts + (int) $g->marketplace_3_posts;
                                    $mp1Label = $g->marketplace_1_name ?: ('FB MP ' . $g->short_name . ' 1');
                                    $mp2Label = $g->marketplace_2_name ?: ('FB MP ' . $g->short_name . ' 2');
                                    $mp3Label = $g->marketplace_3_name ?: ('FB MP ' . $g->short_name . ' 3');
                                @endphp
                                <tr class="grapari-mp-row hover:bg-slate-50/90 transition-colors {{ (!empty($branchGrapari) && $branchGrapari->id === $g->id) ? 'row-my-branch' : '' }}"
                                    data-row-id="{{ $g->id }}"
                                    data-search="{{ strtolower($g->name . ' ' . $mp1Label . ' ' . $mp2Label . ' ' . $mp3Label) }}">
                                    <td class="py-2.5 px-1.5 text-center font-bold text-slate-500 border-r border-slate-100">
                                        {{ $loop->iteration }}
                                    </td>

                                    <!-- Nama GraPARI -->
                                    <td class="py-2.5 px-2.5 border-r border-slate-100">
                                        <div class="font-extrabold text-slate-900 leading-snug">{{ $g->name }}</div>
                                        <div class="text-xs text-slate-400 truncate">{{ $g->short_name }}</div>
                                    </td>

                                    <!-- Marketplace 1 + Jumlah Postingan -->
                                    <td class="py-2.5 px-2 border-r border-slate-100 font-semibold text-slate-700 leading-snug">
                                        {!! str_replace('/', '/<wbr>', e($mp1Label)) !!}
                                    </td>
                                    <td class="py-2.5 px-1 text-center border-r border-slate-100 bg-blue-50/25">
                                        <span class="inline-flex items-center justify-center min-w-[36px] px-2 py-0.5 rounded-lg bg-blue-100/80 text-blue-800 font-extrabold text-[13px]">
                                            {{ number_format($g->marketplace_1_posts, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <!-- Marketplace 2 + Jumlah Postingan -->
                                    <td class="py-2.5 px-2 border-r border-slate-100 font-semibold text-slate-700 leading-snug">
                                        {!! str_replace('/', '/<wbr>', e($mp2Label)) !!}
                                    </td>
                                    <td class="py-2.5 px-1 text-center border-r border-slate-100 bg-purple-50/25">
                                        <span class="inline-flex items-center justify-center min-w-[36px] px-2 py-0.5 rounded-lg bg-purple-100/80 text-purple-800 font-extrabold text-[13px]">
                                            {{ number_format($g->marketplace_2_posts, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <!-- Marketplace 3 + Jumlah Postingan -->
                                    <td class="py-2.5 px-2 border-r border-slate-100 font-semibold text-slate-700 leading-snug">
                                        {!! str_replace('/', '/<wbr>', e($mp3Label)) !!}
                                    </td>
                                    <td class="py-2.5 px-1 text-center border-r border-slate-100 bg-emerald-50/25">
                                        <span class="inline-flex items-center justify-center min-w-[36px] px-2 py-0.5 rounded-lg bg-emerald-100/80 text-emerald-800 font-extrabold text-[13px]">
                                            {{ number_format($g->marketplace_3_posts, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <!-- Total per GraPARI -->
                                    <td class="py-2.5 px-1.5 text-center bg-red-50/30">
                                        <span class="inline-flex items-center justify-center min-w-[42px] px-2.5 py-0.5 rounded-lg bg-[#E11D2B]/10 text-[#E11D2B] font-black text-[13.5px]">
                                            {{ number_format($rowTotal, 0, ',', '.') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                        <!-- BOTTOM ACCUMULATION FOOTER -->
                        <tfoot>
                            <tr class="bg-slate-100/95 border-t-2 border-slate-300 text-[13px] font-extrabold text-slate-900">
                                <td colspan="2" class="py-3 px-2.5 text-right uppercase tracking-wide text-slate-700 border-r border-slate-200">
                                    Subtotal Postingan
                                </td>
                                <td class="py-3 px-2 text-right text-xs font-bold text-blue-800 border-r border-slate-200 bg-blue-50/50">
                                    Total MP 1:
                                </td>
                                <td id="footer-sum-mp1" class="py-3 px-1 text-center text-blue-800 font-black text-sm border-r border-slate-200 bg-blue-100/60">
                                    {{ number_format($sumMp1, 0, ',', '.') }}
                                </td>

                                <td class="py-3 px-2 text-right text-xs font-bold text-purple-800 border-r border-slate-200 bg-purple-50/50">
                                    Total MP 2:
                                </td>
                                <td id="footer-sum-mp2" class="py-3 px-1 text-center text-purple-800 font-black text-sm border-r border-slate-200 bg-purple-100/60">
                                    {{ number_format($sumMp2, 0, ',', '.') }}
                                </td>

                                <td class="py-3 px-2 text-right text-xs font-bold text-emerald-800 border-r border-slate-200 bg-emerald-50/50">
                                    Total MP 3:
                                </td>
                                <td id="footer-sum-mp3" class="py-3 px-1 text-center text-emerald-800 font-black text-sm border-r border-slate-200 bg-emerald-100/60">
                                    {{ number_format($sumMp3, 0, ',', '.') }}
                                </td>

                                <td id="footer-col-grand-total" class="py-3 px-1.5 text-center text-[#E11D2B] font-black text-base bg-red-50">
                                    {{ number_format($grandTotalPosts, 0, ',', '.') }}
                                </td>
                            </tr>

                            <!-- Grand Total Accumulation Banner Row -->
                            <tr class="bg-gradient-to-r from-slate-900 via-slate-800 to-[#991B1B] text-white">
                                <td colspan="8" class="py-3.5 px-4 text-right text-xs sm:text-sm font-extrabold uppercase tracking-wider border-r border-white/15">
                                    Total Postingan
                                </td>
                                <td id="footer-banner-grand-total" class="py-3.5 px-2 text-center text-lg sm:text-xl font-black text-amber-300">
                                    {{ number_format($grandTotalPosts, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <!-- ==================== SECTION 2: PECAHAN SETIAP GRAPARI (TABEL MARKETPLACE x POSTINGAN 1 S/D 5) ==================== -->
            <section class="space-y-4 pt-2">
                <div class="card-glass rounded-2xl px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Postingan Marketplace per GraPARI
                        </h2>
                    </div>

                    @if($displayGraparis->count() > 1)
                        <div class="no-print flex items-center gap-2">
                            <label for="filterBreakdownGrapari" class="text-xs font-bold text-slate-600 shrink-0">Pilih GraPARI:</label>
                            <select id="filterBreakdownGrapari" onchange="filterBreakdownTables(this.value)"
                                class="px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-[#E11D2B] cursor-pointer">
                                <option value="all">Semua GraPARI ({{ $displayGraparis->count() }})</option>
                                @foreach($displayGraparis as $g)
                                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                @php
                    $postSlotColors = [
                        1 => ['head' => 'bg-blue-900/75', 'sub' => 'bg-blue-50/80 text-blue-900'],
                        2 => ['head' => 'bg-indigo-900/75', 'sub' => 'bg-indigo-50/80 text-indigo-900'],
                        3 => ['head' => 'bg-purple-900/75', 'sub' => 'bg-purple-50/80 text-purple-900'],
                        4 => ['head' => 'bg-teal-900/75', 'sub' => 'bg-teal-50/80 text-teal-900'],
                        5 => ['head' => 'bg-emerald-900/75', 'sub' => 'bg-emerald-50/80 text-emerald-900'],
                    ];

                    $mpBadgeStyles = [
                        1 => 'bg-blue-100 text-blue-800 border-blue-200',
                        2 => 'bg-purple-100 text-purple-800 border-purple-200',
                        3 => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    ];
                @endphp

                <!-- Individual Breakdown Table per GraPARI -->
                @foreach($displayGraparis as $g)
                    @php
                        $branchContents = $contents->where('grapari_id', $g->id)->sortBy('id')->values();
                        $marketplaces = [
                            1 => $g->marketplace_1_name ?: ('FB MP ' . $g->short_name . ' 1'),
                            2 => $g->marketplace_2_name ?: ('FB MP ' . $g->short_name . ' 2'),
                            3 => $g->marketplace_3_name ?: ('FB MP ' . $g->short_name . ' 3'),
                        ];

                        // Build [mpSlot][postSlot] map (1..3 x 1..5)
                        $mpPostMatrix = [];
                        $branchActivePostsCount = 0;
                        $branchLikesSum = 0;
                        $branchCommentsSum = 0;
                        $branchSharesSum = 0;
                        $perSlotSums = [
                            1 => ['likes' => 0, 'comments' => 0, 'shares' => 0],
                            2 => ['likes' => 0, 'comments' => 0, 'shares' => 0],
                            3 => ['likes' => 0, 'comments' => 0, 'shares' => 0],
                            4 => ['likes' => 0, 'comments' => 0, 'shares' => 0],
                            5 => ['likes' => 0, 'comments' => 0, 'shares' => 0],
                        ];

                        foreach ([1, 2, 3] as $mpSlot) {
                            $mpPostMatrix[$mpSlot] = [];
                            $mpRecords = $branchContents->where('marketplace_slot', $mpSlot)->values();

                            foreach ($mpRecords as $rec) {
                                $ps = (int) ($rec->post_slot ?? 0);
                                if ($ps >= 1 && $ps <= 5 && !isset($mpPostMatrix[$mpSlot][$ps])) {
                                    $mpPostMatrix[$mpSlot][$ps] = $rec;
                                }
                            }

                            $unslottedRecords = $mpRecords->filter(fn ($r) => empty($r->post_slot))->values();
                            $uIndex = 0;
                            for ($ps = 1; $ps <= 5; $ps++) {
                                if (!isset($mpPostMatrix[$mpSlot][$ps]) && isset($unslottedRecords[$uIndex])) {
                                    $mpPostMatrix[$mpSlot][$ps] = $unslottedRecords[$uIndex++];
                                }

                                $cellItem = $mpPostMatrix[$mpSlot][$ps] ?? null;
                                if ($cellItem) {
                                    if (!empty($cellItem->post_url)) {
                                        $branchActivePostsCount++;
                                    }
                                    $cLikes = (int) ($cellItem->likes ?? 0);
                                    $cComments = (int) ($cellItem->comments ?? 0);
                                    $cShares = (int) ($cellItem->direct_chats ?? 0);

                                    $branchLikesSum += $cLikes;
                                    $branchCommentsSum += $cComments;
                                    $branchSharesSum += $cShares;

                                    $perSlotSums[$ps]['likes'] += $cLikes;
                                    $perSlotSums[$ps]['comments'] += $cComments;
                                    $perSlotSums[$ps]['shares'] += $cShares;
                                }
                            }
                        }
                    @endphp

                    <div id="grapari-posts-{{ $g->id }}"
                        class="grapari-breakdown-card card-glass rounded-2xl overflow-hidden"
                        data-breakdown-grapari="{{ $g->id }}">

                        <!-- Header Card Nama GraPARI -->
                        <div class="px-5 py-3.5 bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-[#E11D2B] text-white text-xs font-black flex items-center justify-center shrink-0">
                                    {{ $loop->iteration }}
                                </span>
                                <div>
                                    <h3 class="text-sm sm:text-base font-extrabold tracking-tight text-white">
                                        {{ $g->name }}
                                    </h3>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                <span class="px-2.5 py-1 rounded-lg bg-blue-500/20 text-blue-200">
                                    Like: <strong class="text-white">{{ number_format($branchLikesSum, 0, ',', '.') }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-purple-500/20 text-purple-200">
                                    Komen: <strong class="text-white">{{ number_format($branchCommentsSum, 0, ',', '.') }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-200">
                                    Share: <strong class="text-white">{{ number_format($branchSharesSum, 0, ',', '.') }}</strong>
                                </span>
                                <a href="{{ route('dashboard', array_filter(['grapari' => $g->id, 'month' => !$isCurrentMonth ? $selectedMonth : null])) }}"
                                   onclick="event.preventDefault(); openGrapariDetail({{ $g->id }});"
                                   class="no-print inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#E11D2B] hover:bg-[#c81623] text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                                    <span>Lihat Detail</span>
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </div>
                        </div>

                        <!-- Tabel Marketplace 1..3 x Postingan 1..5 (Lebar Kolom Ramping Tanpa Geser Samping di Desktop) -->
                        <div class="overflow-x-auto">
                            <table class="w-full lg:table-fixed text-left border-collapse min-w-[1060px] lg:min-w-0">
                                <colgroup class="hidden lg:table-column-group">
                                    <col style="width: 13.5%;">
                                    @for($slot = 1; $slot <= 5; $slot++)
                                        <col style="width: 5.9%;">
                                        <col style="width: 3.4%;">
                                        <col style="width: 4.4%;">
                                        <col style="width: 3.6%;">
                                    @endfor
                                </colgroup>

                                <thead>
                                    <tr class="bg-slate-800 text-white text-[11px] xl:text-xs font-extrabold uppercase tracking-wide border-t border-slate-700">
                                        <th rowspan="2" class="py-2.5 px-1.5 xl:px-2 border-r border-slate-700 leading-tight">
                                            Nama<br>Marketplace
                                        </th>
                                        @for($slot = 1; $slot <= 5; $slot++)
                                            <th colspan="4" class="py-2 px-1 text-center border-r last:border-r-0 border-b border-slate-700 {{ $postSlotColors[$slot]['head'] }}">
                                                Postingan {{ $slot }}
                                            </th>
                                        @endfor
                                    </tr>
                                    <tr class="border-b border-slate-200 text-[10px] xl:text-[11.5px] font-extrabold">
                                        @for($slot = 1; $slot <= 5; $slot++)
                                            <th class="py-2 px-0.5 text-center border-r border-slate-200 whitespace-nowrap {{ $postSlotColors[$slot]['sub'] }}">
                                                Link FB
                                            </th>
                                            <th class="py-2 px-0 text-center border-r border-slate-200 bg-slate-50 text-blue-700 whitespace-nowrap">Like</th>
                                            <th class="py-2 px-0 text-center border-r border-slate-200 bg-slate-50 text-purple-700 whitespace-nowrap">Komen</th>
                                            <th class="py-2 px-0 text-center border-r last:border-r-0 border-slate-300 bg-slate-50 text-emerald-700 whitespace-nowrap">Share</th>
                                        @endfor
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-200/80 text-[12.5px] xl:text-[13px]">
                                    @foreach($marketplaces as $mpSlot => $mpName)
                                        <tr class="hover:bg-slate-50/90 transition-colors">
                                            <!-- Nama Marketplace -->
                                            <td class="py-2.5 px-1.5 xl:px-2 border-r border-slate-200 font-extrabold text-slate-900 leading-snug">
                                                {!! str_replace('/', '/<wbr>', e($mpName)) !!}
                                            </td>

                                            <!-- Postingan 1 s/d Postingan 5 untuk Marketplace Ini -->
                                            @for($pSlot = 1; $pSlot <= 5; $pSlot++)
                                                @php
                                                    $postItem = $mpPostMatrix[$mpSlot][$pSlot] ?? null;
                                                    $hasPostUrl = $postItem && !empty($postItem->post_url);
                                                    $pLikes = (int) ($postItem->likes ?? 0);
                                                    $pComments = (int) ($postItem->comments ?? 0);
                                                    $pShares = (int) ($postItem->direct_chats ?? 0);
                                                @endphp

                                                <!-- Link to Facebook: Aktif hanya jika ada konten/postingan, tanpa menu isi link & tanpa tombol edit -->
                                                <td class="py-2 px-0.5 xl:px-1 text-center border-r border-slate-100">
                                                    @if($hasPostUrl)
                                                        <a href="{{ $postItem->post_url }}"
                                                           target="_blank"
                                                           rel="noopener noreferrer"
                                                           title="{{ $postItem->title }}"
                                                           class="w-full inline-flex items-center justify-center px-0.5 py-1.5 rounded-lg bg-[#1877F2] hover:bg-[#166FE5] text-white font-bold text-[10.5px] xl:text-xs leading-tight text-center shadow-2xs transition">
                                                            Link to Facebook
                                                        </a>
                                                    @else
                                                        <button type="button"
                                                                disabled
                                                                aria-disabled="true"
                                                                class="w-full inline-flex items-center justify-center px-0.5 py-1.5 rounded-lg bg-slate-100 text-slate-400 border border-slate-200/90 font-semibold text-[10.5px] xl:text-xs leading-tight text-center cursor-not-allowed select-none opacity-80">
                                                            Link to Facebook
                                                        </button>
                                                    @endif
                                                </td>

                                                <!-- Jumlah Like -->
                                                <td class="py-2.5 px-0.5 text-center border-r border-slate-100 font-bold text-[13px] {{ $pLikes > 0 ? 'text-blue-700 bg-blue-50/30' : 'text-slate-400' }}">
                                                    {{ number_format($pLikes, 0, ',', '.') }}
                                                </td>

                                                <!-- Jumlah Komen -->
                                                <td class="py-2.5 px-0.5 text-center border-r border-slate-100 font-bold text-[13px] {{ $pComments > 0 ? 'text-purple-700 bg-purple-50/30' : 'text-slate-400' }}">
                                                    {{ number_format($pComments, 0, ',', '.') }}
                                                </td>

                                                <!-- Jumlah Share -->
                                                <td class="py-2.5 px-0.5 text-center border-r last:border-r-0 border-slate-300 font-bold text-[13px] {{ $pShares > 0 ? 'text-emerald-700 bg-emerald-50/30' : 'text-slate-400' }}">
                                                    {{ number_format($pShares, 0, ',', '.') }}
                                                </td>
                                            @endfor
                                        </tr>
                                    @endforeach
                                </tbody>

                                <!-- Footer Total per GraPARI -->
                                <tfoot>
                                    <tr class="bg-slate-100/90 border-t-2 border-slate-300 text-xs font-extrabold text-slate-800">
                                        <td class="py-2.5 px-2 uppercase tracking-wide border-r border-slate-200">
                                            Total {{ $g->short_name }}
                                        </td>
                                        @for($slot = 1; $slot <= 5; $slot++)
                                            <td class="py-2.5 px-1 text-center text-xs text-slate-500 border-r border-slate-200">
                                                Post {{ $slot }}
                                            </td>
                                            <td class="py-2.5 px-0.5 text-center text-[13px] text-blue-800 bg-blue-50/60 border-r border-slate-200">
                                                {{ number_format($perSlotSums[$slot]['likes'], 0, ',', '.') }}
                                            </td>
                                            <td class="py-2.5 px-0.5 text-center text-[13px] text-purple-800 bg-purple-50/60 border-r border-slate-200">
                                                {{ number_format($perSlotSums[$slot]['comments'], 0, ',', '.') }}
                                            </td>
                                            <td class="py-2.5 px-0.5 text-center text-[13px] text-emerald-800 bg-emerald-50/60 border-r last:border-r-0 border-slate-300">
                                                {{ number_format($perSlotSums[$slot]['shares'], 0, ',', '.') }}
                                            </td>
                                        @endfor
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @endforeach
            </section>
        </main>

        <!-- ==================== DASHBOARD MASING-MASING GRAPARI (DRILL-DOWN DETAIL VIEW) ==================== -->
        @php
            $detailInitial = $initialSelectedGrapari ?? $displayGraparis->first();
        @endphp
        <section id="tab-grapari-detail" class="{{ !empty($initialSelectedGrapari) ? 'block' : 'hidden' }} space-y-4">
            <!-- Top Header & Branch Switcher Card -->
            <div class="card-glass rounded-2xl p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:flex-wrap items-start sm:items-center justify-between gap-3.5 pb-4 border-b border-slate-100">
                    <div class="flex items-start sm:items-center gap-3 w-full sm:w-auto">
                        <button type="button" onclick="closeGrapariDetail()"
                            class="no-print inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition cursor-pointer shadow-2xs shrink-0">
                            <span>←</span>
                            <span>Kembali ke Dashboard</span>
                        </button>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 id="detail-grapari-title" class="text-base sm:text-lg font-extrabold text-slate-900">
                                    {{ $detailInitial->name ?? 'GraPARI Manado' }}
                                </h2>
                                <span id="detail-grapari-rank-badge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-[#E11D2B]">
                                    Rank #{{ $detailInitial->rank ?? 1 }}
                                </span>
                            </div>
                            <p id="detail-grapari-address" class="text-xs text-slate-500 mt-0.5 line-clamp-2">
                                {{ $detailInitial->address ?? 'Cluster Northern Manado' }}
                            </p>
                        </div>
                    </div>

                    <div class="no-print flex items-center gap-2 w-full sm:w-auto">
                        @if($displayGraparis->count() > 1)
                            <select id="detailGrapariSwitcher" onchange="openGrapariDetail(Number(this.value))"
                                class="flex-1 sm:flex-none px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-red-500 cursor-pointer">
                                @foreach($displayGraparis as $g)
                                    <option value="{{ $g->id }}" {{ ($detailInitial && $detailInitial->id === $g->id) ? 'selected' : '' }}>
                                        {{ $g->name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        <button type="button" onclick="openAddContentModal(currentSelectedGrapariId)"
                            class="pill-active-red flex-1 sm:flex-none justify-center px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                            <span>+ Tambah Konten</span>
                        </button>
                    </div>
                </div>

                <!-- 5 Branch Summary KPI Boxes -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 sm:gap-3 mt-4">
                    <div class="p-3 rounded-xl bg-purple-50/70 border border-purple-100 text-center">
                        <span class="text-xs font-semibold text-slate-500 block">Total Postingan</span>
                        <span id="detail-kpi-contents" class="text-lg sm:text-xl font-extrabold text-purple-700 mt-0.5 block">
                            {{ number_format($detailInitial->total_contents ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-100 text-center">
                        <span class="text-xs font-semibold text-slate-500 block">Total Likes</span>
                        <span id="detail-kpi-likes" class="text-lg sm:text-xl font-extrabold text-blue-700 mt-0.5 block">
                            {{ number_format($detailInitial->likes ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-red-50/70 border border-red-100 text-center">
                        <span class="text-xs font-semibold text-slate-500 block">Total Komentar</span>
                        <span id="detail-kpi-comments" class="text-lg sm:text-xl font-extrabold text-[#E11D2B] mt-0.5 block">
                            {{ number_format($detailInitial->comments ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-100 text-center">
                        <span class="text-xs font-semibold text-slate-500 block">Total Share</span>
                        <span id="detail-kpi-shares" class="text-lg sm:text-xl font-extrabold text-emerald-700 mt-0.5 block">
                            {{ number_format($detailInitial->direct_chats ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-center col-span-2 sm:col-span-1">
                        <span class="text-xs font-semibold text-slate-500 block">Engagement Rate</span>
                        <span id="detail-kpi-rate" class="text-lg sm:text-xl font-extrabold text-slate-800 mt-0.5 block">
                            {{ number_format($detailInitial->engagement_rate ?? 0, 1) }}%
                        </span>
                    </div>
                </div>

                <!-- 3 Marketplace Summary Boxes for Selected GraPARI -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
                    <div class="px-3.5 py-2.5 rounded-xl bg-blue-50/50 border border-blue-100 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-extrabold uppercase text-blue-700 block">Marketplace 1</span>
                            <span id="detail-mp1-name" class="text-sm font-bold text-slate-800">
                                {{ $detailInitial ? ($detailInitial->marketplace_1_name ?: ('FB MP ' . $detailInitial->short_name . ' 1')) : '-' }}
                            </span>
                        </div>
                        <span id="detail-mp1-posts" class="px-3 py-1 rounded-lg bg-blue-100 text-blue-800 text-sm font-extrabold">
                            {{ $detailInitial->marketplace_1_posts ?? 0 }} Post
                        </span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-purple-50/50 border border-purple-100 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-extrabold uppercase text-purple-700 block">Marketplace 2</span>
                            <span id="detail-mp2-name" class="text-sm font-bold text-slate-800">
                                {{ $detailInitial ? ($detailInitial->marketplace_2_name ?: ('FB MP ' . $detailInitial->short_name . ' 2')) : '-' }}
                            </span>
                        </div>
                        <span id="detail-mp2-posts" class="px-3 py-1 rounded-lg bg-purple-100 text-purple-800 text-sm font-extrabold">
                            {{ $detailInitial->marketplace_2_posts ?? 0 }} Post
                        </span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-emerald-50/50 border border-emerald-100 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-extrabold uppercase text-emerald-700 block">Marketplace 3</span>
                            <span id="detail-mp3-name" class="text-sm font-bold text-slate-800">
                                {{ $detailInitial ? ($detailInitial->marketplace_3_name ?: ('FB MP ' . $detailInitial->short_name . ' 3')) : '-' }}
                            </span>
                        </div>
                        <span id="detail-mp3-posts" class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-sm font-extrabold">
                            {{ $detailInitial->marketplace_3_posts ?? 0 }} Post
                        </span>
                    </div>
                </div>
            </div>

            <!-- 3 Grafik Konten Berdasarkan Like, Komen, dan Share per Marketplace (MP 1, MP 2, MP 3) -->
            <div class="space-y-4">
                @foreach([
                    1 => ['badge' => 'bg-blue-50 text-blue-700 border-blue-200', 'accent' => 'text-blue-700', 'name' => $detailInitial ? ($detailInitial->marketplace_1_name ?: ('FB MP ' . $detailInitial->short_name . ' 1')) : 'Marketplace 1'],
                    2 => ['badge' => 'bg-purple-50 text-purple-700 border-purple-200', 'accent' => 'text-purple-700', 'name' => $detailInitial ? ($detailInitial->marketplace_2_name ?: ('FB MP ' . $detailInitial->short_name . ' 2')) : 'Marketplace 2'],
                    3 => ['badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'accent' => 'text-emerald-700', 'name' => $detailInitial ? ($detailInitial->marketplace_3_name ?: ('FB MP ' . $detailInitial->short_name . ' 3')) : 'Marketplace 3'],
                ] as $mpNum => $mpMeta)
                    <div class="card-glass rounded-2xl p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <svg class="w-5 h-5 text-[#E11D2B] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941" />
                                    </svg>
                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900">
                                        Grafik Konten — Marketplace {{ $mpNum }}
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-md border text-[11px] font-extrabold shrink-0 {{ $mpMeta['badge'] }}">
                                        MP {{ $mpNum }}
                                    </span>
                                </div>
                                <p id="chart-mp{{ $mpNum }}-account" class="text-xs sm:text-sm font-bold {{ $mpMeta['accent'] }} mt-0.5 pl-7 truncate">
                                    {{ $mpMeta['name'] }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 sm:gap-5 text-xs font-bold">
                                <span class="inline-flex items-center gap-1.5 text-blue-700">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#2563EB] inline-block"></span>
                                    Like: <strong id="chart-mp{{ $mpNum }}-likes">0</strong>
                                </span>
                                <span class="inline-flex items-center gap-1.5 text-[#E11D2B]">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2B] inline-block"></span>
                                    Komen: <strong id="chart-mp{{ $mpNum }}-comments">0</strong>
                                </span>
                                <span class="inline-flex items-center gap-1.5 text-emerald-700">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981] inline-block"></span>
                                    Share: <strong id="chart-mp{{ $mpNum }}-shares">0</strong>
                                </span>
                                <span id="chart-mp{{ $mpNum }}-date-range" class="text-[11px] font-semibold text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-full">
                                    {{ $dailyMetrics->first()->label ?? '' }} – {{ $dailyMetrics->last()->label ?? '' }}
                                </span>
                            </div>
                        </div>

                        <div class="relative h-[235px] sm:h-[260px] w-full mt-3.5">
                            <canvas id="grapariMp{{ $mpNum }}LineChart"></canvas>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- ==================== TAB 2: LAPORAN VIEW ==================== -->
        <section id="tab-laporan" class="{{ $activeTab === 'laporan' ? 'block' : 'hidden' }} space-y-4">
            <div class="card-glass rounded-2xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Laporan Rekapitulasi Marketplace GraPARI</h2>
                        <p class="text-sm text-slate-500">Rekapitulasi postingan Marketplace 1, 2, dan 3 — Cluster Northern Manado • Periode {{ $selectedMonthLabel }}</p>
                    </div>
                    <div class="no-print flex items-center gap-2.5">
                        <button type="button" onclick="exportTableToCSV()"
                            class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition cursor-pointer">
                            📥 Download CSV / Excel
                        </button>
                        <button type="button" onclick="window.print()"
                            class="pill-active-red px-4 py-2 rounded-xl text-sm font-bold cursor-pointer">
                            🖨️ Cetak Laporan PDF
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto mt-5">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-100 text-slate-700 font-bold">
                                <th class="p-3">No</th>
                                <th class="p-3">Nama GraPARI</th>
                                <th class="p-3">Marketplace 1</th>
                                <th class="p-3 text-center">Post MP 1</th>
                                <th class="p-3">Marketplace 2</th>
                                <th class="p-3 text-center">Post MP 2</th>
                                <th class="p-3">Marketplace 3</th>
                                <th class="p-3 text-center">Post MP 3</th>
                                <th class="p-3 text-center">Total Postingan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70">
                            @foreach($displayGraparis as $g)
                                @php
                                    $rTot = (int) $g->marketplace_1_posts + (int) $g->marketplace_2_posts + (int) $g->marketplace_3_posts;
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-bold">{{ $loop->iteration }}</td>
                                    <td class="p-3 font-bold text-slate-900">{{ $g->name }}</td>
                                    <td class="p-3 text-slate-600">{{ $g->marketplace_1_name ?: ('FB MP ' . $g->short_name . ' 1') }}</td>
                                    <td class="p-3 text-center font-bold text-blue-600">{{ $g->marketplace_1_posts }}</td>
                                    <td class="p-3 text-slate-600">{{ $g->marketplace_2_name ?: ('FB MP ' . $g->short_name . ' 2') }}</td>
                                    <td class="p-3 text-center font-bold text-purple-600">{{ $g->marketplace_2_posts }}</td>
                                    <td class="p-3 text-slate-600">{{ $g->marketplace_3_name ?: ('FB MP ' . $g->short_name . ' 3') }}</td>
                                    <td class="p-3 text-center font-bold text-emerald-600">{{ $g->marketplace_3_posts }}</td>
                                    <td class="p-3 text-center font-extrabold text-[#E11D2B]">{{ $rTot }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-900 text-white font-extrabold">
                                <td colspan="3" class="p-3 text-right">TOTAL AKUMULASI:</td>
                                <td class="p-3 text-center text-blue-300">{{ $sumMp1 }}</td>
                                <td class="p-3"></td>
                                <td class="p-3 text-center text-purple-300">{{ $sumMp2 }}</td>
                                <td class="p-3"></td>
                                <td class="p-3 text-center text-emerald-300">{{ $sumMp3 }}</td>
                                <td class="p-3 text-center text-amber-300 text-base">{{ $grandTotalPosts }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </section>

        <!-- ==================== TAB 3: PENGATURAN VIEW ==================== -->
        <section id="tab-pengaturan" class="{{ $activeTab === 'pengaturan' ? 'block' : 'hidden' }} space-y-4">
            <div class="card-glass rounded-2xl p-6 max-w-3xl">
                <h2 class="text-lg font-extrabold text-slate-900">Pengaturan Sistem Monitoring GraPARI</h2>
                <p class="text-sm text-slate-500 mt-1">Konfigurasi wilayah operasional dan reset data jumlah postingan Marketplace.</p>

                <div class="mt-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Wilayah Operasional</label>
                            <input type="text" value="Cluster Northern Manado" readonly class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm font-semibold text-slate-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Channel Monitoring</label>
                            <input type="text" value="Facebook Marketplace (MP 1, MP 2, MP 3)" readonly class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm font-semibold text-slate-700">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Reset Seluruh Data Postingan ke 0</h3>
                            <p class="text-xs text-slate-500">Mengembalikan jumlah postingan Marketplace 1, 2, dan 3 pada 9 GraPARI kembali ke 0.</p>
                        </div>
                        <form action="{{ route('demo.reset') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition cursor-pointer">
                                🔄 Reset Data ke 0
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

    </div>
</div>

<!-- ==================== MODAL TAMBAH KONTEN / POSTINGAN BARU ==================== -->
<div id="modalAddContent" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-xl w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Tambah Konten</h3>
            </div>
            <button type="button" onclick="document.getElementById('modalAddContent').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('contents.store') }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">1. Nama GraPARI</label>
                    @if(!empty($isBranchUser) && !empty($branchGrapari))
                        <input type="hidden" id="modalGrapariSelect" name="grapari_id" value="{{ $branchGrapari->id }}">
                        <div class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-xs font-bold text-slate-800 truncate">
                            {{ $branchGrapari->name }}
                        </div>
                    @else
                        <select id="modalGrapariSelect" name="grapari_id" onchange="syncAddModalMarketplaceNames()" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:border-red-500">
                            @foreach($graparis as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">2. Pilih Marketplace</label>
                    <select id="modalMarketplaceSlot" name="marketplace_slot" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:border-red-500">
                        <option value="1">Marketplace 1</option>
                        <option value="2">Marketplace 2</option>
                        <option value="3">Marketplace 3</option>
                    </select>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-2.5">
                <div class="flex items-center justify-between">
                    <label for="inputPostUrl" class="block text-xs font-bold text-slate-800">
                        3. Link Postingan Facebook
                    </label>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="url" id="inputPostUrl" name="post_url" required
                        onpaste="setTimeout(() => fetchAddModalFbMetrics(), 80)"
                        onchange="fetchAddModalFbMetrics()"
                        placeholder="https://www.facebook.com/share/p/... atau link postingan FB"
                        class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-base sm:text-sm focus:outline-none focus:border-red-500">
                    <button type="button" onclick="fetchAddModalFbMetrics()"
                        class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shrink-0 transition cursor-pointer">
                        Baca Link
                    </button>
                </div>

                <div id="addFetchStatus" class="hidden rounded-xl px-3 py-2 text-xs font-semibold"></div>
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">4. Data Interaksi Langsung dari Facebook</span>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="p-2.5 rounded-xl bg-blue-50/60 border border-blue-100">
                        <label class="block text-[11px] font-bold text-blue-700 mb-1">Jumlah Like</label>
                        <input type="number" id="inputLikes" name="likes" min="0" value="0" readonly tabindex="-1"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-blue-200 bg-slate-100 text-sm font-extrabold text-slate-700 cursor-not-allowed pointer-events-none select-none">
                    </div>
                    <div class="p-2.5 rounded-xl bg-purple-50/60 border border-purple-100">
                        <label class="block text-[11px] font-bold text-purple-700 mb-1">Jumlah Komen</label>
                        <input type="number" id="inputComments" name="comments" min="0" value="0" readonly tabindex="-1"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-purple-200 bg-slate-100 text-sm font-extrabold text-slate-700 cursor-not-allowed pointer-events-none select-none">
                    </div>
                    <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100">
                        <label class="block text-[11px] font-bold text-emerald-700 mb-1">Jumlah Share</label>
                        <input type="number" id="inputShares" name="shares" min="0" value="0" readonly tabindex="-1"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-slate-100 text-sm font-extrabold text-slate-700 cursor-not-allowed pointer-events-none select-none">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalAddContent').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="pill-active-red px-5 py-2.5 rounded-xl text-xs font-bold cursor-pointer">+ Simpan Konten</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== JAVASCRIPT ==================== -->
<script>
    const grapariList = @json($graparis->values());
    const contentList = @json($jsContents);
    const dailyMetrics = @json($dailyMetrics->values());
    const selectedMonthKey = @json($selectedMonth);
    const currentMonthKey = @json($currentMonth);
    let activeMainTab = @json($activeTab ?? 'dashboard');
    let currentSelectedGrapariId = {{ $initialSelectedGrapari ? (int) $initialSelectedGrapari->id : ($displayGraparis->first()->id ?? 1) }};
    let isDetailViewActive = {{ !empty($initialSelectedGrapari) ? 'true' : 'false' }};
    const grapariMarketplaceCharts = { 1: null, 2: null, 3: null };

    function buildDashboardUrl(params = {}) {
        const url = new URL('{{ route('dashboard') }}', window.location.origin);
        const monthVal = params.month !== undefined ? params.month : selectedMonthKey;
        if (monthVal && monthVal !== currentMonthKey) {
            url.searchParams.set('month', monthVal);
        }
        if (params.grapari) {
            url.searchParams.set('grapari', params.grapari);
        } else if (params.tab && params.tab !== 'dashboard') {
            url.searchParams.set('tab', params.tab);
        }
        return url.toString();
    }

    function changeDashboardMonth(monthKey) {
        if (!monthKey) return;
        const params = { month: monthKey };
        if (isDetailViewActive && currentSelectedGrapariId) {
            params.grapari = currentSelectedGrapariId;
        } else if (activeMainTab && activeMainTab !== 'dashboard') {
            params.tab = activeMainTab;
        }
        window.location.href = buildDashboardUrl(params);
    }

    (function startRealtimeMonthClock() {
        const clockEl = document.getElementById('realtimeClockBadge');
        function updateClock() {
            const now = new Date();
            const monthStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
            if (clockEl) {
                const formatted = now.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                }) + ' • ' + now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                }) + ' WITA';
                clockEl.textContent = formatted;
            }

            // Otomatis mengikuti bulan berjalan secara real-time saat pergantian bulan kalender
            if (selectedMonthKey === currentMonthKey && monthStr !== currentMonthKey) {
                window.location.href = '{{ route('dashboard') }}';
            }
        }
        updateClock();
        setInterval(updateClock, 1000);
    })();

    function formatIDNumber(num) {
        return Number(num || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    // Initialize 3 Per-Marketplace Line Charts (MP 1, MP 2, MP 3) if Chart.js is loaded
    (function initMarketplaceDetailCharts() {
        if (typeof Chart === 'undefined') return;
        const baseLabels = dailyMetrics.map(d => d.label);
        const baseZeros = dailyMetrics.map(() => 0);

        [1, 2, 3].forEach(mpNum => {
            const canvas = document.getElementById(`grapariMp${mpNum}LineChart`);
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const blueGrad = ctx.createLinearGradient(0, 0, 0, 210);
            blueGrad.addColorStop(0, 'rgba(37, 99, 235, 0.15)');
            blueGrad.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

            grapariMarketplaceCharts[mpNum] = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [...baseLabels],
                    datasets: [
                        {
                            label: 'Likes',
                            data: [...baseZeros],
                            borderColor: '#2563EB',
                            backgroundColor: blueGrad,
                            borderWidth: 2.4,
                            tension: 0.38,
                            fill: true,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#2563EB',
                            pointBorderWidth: 2,
                            pointRadius: 3.5,
                            pointHoverRadius: 5.5
                        },
                        {
                            label: 'Komentar',
                            data: [...baseZeros],
                            borderColor: '#E11D2B',
                            backgroundColor: 'transparent',
                            borderWidth: 2.2,
                            tension: 0.38,
                            fill: false,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#E11D2B',
                            pointBorderWidth: 2,
                            pointRadius: 3.5,
                            pointHoverRadius: 5.5
                        },
                        {
                            label: 'Share',
                            data: [...baseZeros],
                            borderColor: '#10B981',
                            backgroundColor: 'transparent',
                            borderWidth: 2.2,
                            tension: 0.38,
                            fill: false,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#10B981',
                            pointBorderWidth: 2,
                            pointRadius: 3.5,
                            pointHoverRadius: 5.5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                afterTitle: function(items) {
                                    const chart = items[0] && items[0].chart;
                                    const titles = (chart && chart.$recordTitles) || [];
                                    const title = titles[items[0].dataIndex];
                                    return title ? title.substring(0, 60) : '';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 25,
                            ticks: {
                                stepSize: 5,
                                precision: 0,
                                color: '#475569',
                                font: { size: 11, weight: '600' },
                                callback: value => formatIDNumber(value)
                            },
                            grid: { color: '#F1F5F9' },
                            border: { display: false }
                        },
                        x: {
                            ticks: {
                                color: '#475569',
                                font: { size: 11, weight: '600' },
                                autoSkip: false,
                                maxRotation: 0,
                                minRotation: 0,
                                callback: function(val, index, ticks) {
                                    const total = ticks.length;
                                    if (total <= 12) {
                                        return this.getLabelForValue(val);
                                    }
                                    const dayNum = index + 1;
                                    if (dayNum === 1 || dayNum === 7 || dayNum === 14 || dayNum === 21 || index === total - 1) {
                                        return this.getLabelForValue(val);
                                    }
                                    return '';
                                }
                            },
                            grid: { color: '#F8FAFC' },
                            border: { color: '#E2E8F0' }
                        }
                    }
                }
            });
        });
    })();

    function updateGrapariDetailLineChart(grapariId) {
        const grapari = grapariList.find(g => Number(g.id) === Number(grapariId));
        const isMobile = window.innerWidth < 640;

        [1, 2, 3].forEach(mpNum => {
            if (grapari) {
                const mpName = grapari[`marketplace_${mpNum}_name`] || `FB MP ${grapari.short_name} ${mpNum}`;
                const accEl = document.getElementById(`chart-mp${mpNum}-account`);
                if (accEl) accEl.textContent = mpName;
            }

            // Konten milik marketplace ini, diurutkan secara kronologis berdasarkan tanggal publikasi
            const mpRecords = contentList
                .filter(c => Number(c.grapari_id) === Number(grapariId) && Number(c.marketplace_slot || 1) === mpNum)
                .slice()
                .sort((a, b) => (Number(a.published_ts || 0) - Number(b.published_ts || 0)) || (Number(a.id) - Number(b.id)));

            let labels;
            let likesArr;
            let commentsArr;
            let sharesArr;
            const dateRangeEl = document.getElementById(`chart-mp${mpNum}-date-range`);

            if (mpRecords.length > 0) {
                labels = mpRecords.map((c, idx) => {
                    const datePart = (c.published_display || '').split('•')[0].trim();
                    if (isMobile) {
                        return `#${idx + 1} (${datePart})`;
                    }
                    const shortTitle = (c.title || 'Konten').substring(0, 14);
                    return `#${idx + 1} ${shortTitle}.. (${datePart})`;
                });
                likesArr = mpRecords.map(c => Number(c.likes));
                commentsArr = mpRecords.map(c => Number(c.comments));
                sharesArr = mpRecords.map(c => Number(c.direct_chats));

                if (dateRangeEl) {
                    const firstDate = (mpRecords[0].published_display || '').split('•')[0].trim();
                    const lastDate = (mpRecords[mpRecords.length - 1].published_display || '').split('•')[0].trim();
                    dateRangeEl.textContent = firstDate === lastDate ? firstDate : `${firstDate} – ${lastDate}`;
                }
            } else {
                labels = dailyMetrics.map(d => d.label);
                likesArr = dailyMetrics.map(() => 0);
                commentsArr = dailyMetrics.map(() => 0);
                sharesArr = dailyMetrics.map(() => 0);

                if (dateRangeEl && dailyMetrics.length > 0) {
                    dateRangeEl.textContent = `${dailyMetrics[0].label} – ${dailyMetrics[dailyMetrics.length - 1].label}`;
                }
            }

            const recordTitles = mpRecords.map(c => c.title || 'Konten');

            const sumLikes = likesArr.reduce((a, b) => a + b, 0);
            const sumComments = commentsArr.reduce((a, b) => a + b, 0);
            const sumShares = sharesArr.reduce((a, b) => a + b, 0);

            const elLikes = document.getElementById(`chart-mp${mpNum}-likes`);
            const elComments = document.getElementById(`chart-mp${mpNum}-comments`);
            const elShares = document.getElementById(`chart-mp${mpNum}-shares`);
            if (elLikes) elLikes.textContent = formatIDNumber(sumLikes);
            if (elComments) elComments.textContent = formatIDNumber(sumComments);
            if (elShares) elShares.textContent = formatIDNumber(sumShares);

            const chart = grapariMarketplaceCharts[mpNum];
            if (chart) {
                chart.$recordTitles = recordTitles;
                chart.data.labels = labels;
                chart.data.datasets[0].data = likesArr;
                chart.data.datasets[1].data = commentsArr;
                chart.data.datasets[2].data = sharesArr;
                chart.update();
            }
        });
    }

    function openGrapariDetail(grapariId) {
        const grapari = grapariList.find(g => Number(g.id) === Number(grapariId));
        if (!grapari) return;

        currentSelectedGrapariId = Number(grapari.id);
        isDetailViewActive = true;

        document.getElementById('detail-grapari-title').textContent = grapari.name;
        document.getElementById('detail-grapari-rank-badge').textContent = `Rank #${grapari.rank}`;
        document.getElementById('detail-grapari-address').textContent = grapari.address || 'Cluster Northern Manado';

        const switcher = document.getElementById('detailGrapariSwitcher');
        if (switcher) {
            switcher.value = grapari.id;
        }

        const totalPosts = Number(grapari.marketplace_1_posts || 0) + Number(grapari.marketplace_2_posts || 0) + Number(grapari.marketplace_3_posts || 0);
        document.getElementById('detail-kpi-contents').textContent = formatIDNumber(totalPosts);
        document.getElementById('detail-kpi-likes').textContent = formatIDNumber(grapari.likes);
        document.getElementById('detail-kpi-comments').textContent = formatIDNumber(grapari.comments);
        document.getElementById('detail-kpi-shares').textContent = formatIDNumber(grapari.direct_chats);
        document.getElementById('detail-kpi-rate').textContent = Number(grapari.engagement_rate || 0).toFixed(1) + '%';

        document.getElementById('detail-mp1-name').textContent = grapari.marketplace_1_name || `FB MP ${grapari.short_name} 1`;
        document.getElementById('detail-mp1-posts').textContent = `${grapari.marketplace_1_posts || 0} Post`;
        document.getElementById('detail-mp2-name').textContent = grapari.marketplace_2_name || `FB MP ${grapari.short_name} 2`;
        document.getElementById('detail-mp2-posts').textContent = `${grapari.marketplace_2_posts || 0} Post`;
        document.getElementById('detail-mp3-name').textContent = grapari.marketplace_3_name || `FB MP ${grapari.short_name} 3`;
        document.getElementById('detail-mp3-posts').textContent = `${grapari.marketplace_3_posts || 0} Post`;

        document.getElementById('tab-dashboard').classList.add('hidden');
        document.getElementById('tab-dashboard').classList.remove('block');
        document.getElementById('tab-laporan').classList.add('hidden');
        document.getElementById('tab-pengaturan').classList.add('hidden');

        const detailSection = document.getElementById('tab-grapari-detail');
        detailSection.classList.remove('hidden');
        detailSection.classList.add('block');

        updateGrapariDetailLineChart(grapari.id);
        [1, 2, 3].forEach(mpNum => {
            if (grapariMarketplaceCharts[mpNum]) {
                grapariMarketplaceCharts[mpNum].resize();
            }
        });

        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', buildDashboardUrl({ grapari: grapari.id }));
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function closeGrapariDetail() {
        isDetailViewActive = false;
        const detailSection = document.getElementById('tab-grapari-detail');
        detailSection.classList.add('hidden');
        detailSection.classList.remove('block');

        const dashSection = document.getElementById('tab-dashboard');
        dashSection.classList.remove('hidden');
        dashSection.classList.add('block');

        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', buildDashboardUrl({}));
        }
    }

    // Mobile Sidebar Drawer Controls
    function openMobileSidebar() {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('mobileSidebarBackdrop');
        if (sidebar) sidebar.classList.remove('-translate-x-full');
        if (backdrop) backdrop.classList.remove('hidden');
    }

    function closeMobileSidebar() {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('mobileSidebarBackdrop');
        if (sidebar) sidebar.classList.add('-translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
    }

    // Sidebar Tab Navigation
    function switchTab(tabName) {
        activeMainTab = tabName;
        isDetailViewActive = false;
        const detailSection = document.getElementById('tab-grapari-detail');
        if (detailSection) {
            detailSection.classList.add('hidden');
            detailSection.classList.remove('block');
        }
        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', buildDashboardUrl({ tab: tabName }));
        }

        const tabs = ['dashboard', 'laporan', 'pengaturan'];
        tabs.forEach(t => {
            const section = document.getElementById('tab-' + t);
            const navBtn = document.getElementById('nav-' + t);
            if (!section) return;
            if (t === tabName) {
                section.classList.remove('hidden');
                section.classList.add('block');
                if (navBtn) {
                    navBtn.classList.add('nav-active');
                    navBtn.classList.remove('text-slate-600');
                }
            } else {
                section.classList.remove('block');
                section.classList.add('hidden');
                if (navBtn) {
                    navBtn.classList.remove('nav-active');
                    navBtn.classList.add('text-slate-600');
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateGrapariDetailLineChart(currentSelectedGrapariId);
    });

    // Search / Filter Main Summary Table Rows
    function filterGrapariRows() {
        const q = ((document.getElementById('searchGrapariInput') || {}).value || '').toLowerCase();
        document.querySelectorAll('.grapari-mp-row').forEach(row => {
            const text = row.getAttribute('data-search') || '';
            row.style.display = text.includes(q) ? '' : 'none';
        });
    }

    // Filter Per-GraPARI Breakdown Table Cards
    function filterBreakdownTables(grapariId) {
        document.querySelectorAll('.grapari-breakdown-card').forEach(card => {
            if (grapariId === 'all' || card.getAttribute('data-breakdown-grapari') === String(grapariId)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function syncAddModalMarketplaceNames() {
        const grapariEl = document.getElementById('modalGrapariSelect');
        const mpSelect = document.getElementById('modalMarketplaceSlot');
        if (!grapariEl || !mpSelect) return;

        const g = grapariList.find(item => Number(item.id) === Number(grapariEl.value));
        if (!g) return;

        const mp1 = g.marketplace_1_name || `FB MP ${g.short_name} 1`;
        const mp2 = g.marketplace_2_name || `FB MP ${g.short_name} 2`;
        const mp3 = g.marketplace_3_name || `FB MP ${g.short_name} 3`;

        mpSelect.options[0].textContent = `MP 1 — ${mp1}`;
        mpSelect.options[1].textContent = `MP 2 — ${mp2}`;
        mpSelect.options[2].textContent = `MP 3 — ${mp3}`;
    }

    function openAddContentModal(grapariId = null) {
        const select = document.getElementById('modalGrapariSelect');
        if (select && grapariId) {
            select.value = grapariId;
        }
        syncAddModalMarketplaceNames();

        const urlEl = document.getElementById('inputPostUrl');
        if (urlEl) urlEl.value = '';
        document.getElementById('inputLikes').value = 0;
        document.getElementById('inputComments').value = 0;
        document.getElementById('inputShares').value = 0;

        const statusEl = document.getElementById('addFetchStatus');
        if (statusEl) {
            statusEl.className = 'hidden';
            statusEl.textContent = '';
        }

        document.getElementById('modalAddContent').classList.remove('hidden');
    }

    async function fetchAddModalFbMetrics() {
        const urlInput = document.getElementById('inputPostUrl');
        const postUrl = (urlInput.value || '').trim();
        const statusEl = document.getElementById('addFetchStatus');

        if (!postUrl.startsWith('http://') && !postUrl.startsWith('https://')) {
            statusEl.className = 'rounded-xl px-3 py-2 text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200';
            statusEl.textContent = '⚠️ Masukkan URL Facebook yang valid (diawali https://)';
            return;
        }

        statusEl.className = 'rounded-xl px-3 py-2 text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200';
        statusEl.textContent = '🔄 Membaca tanggal posting, Like, Komen, dan Share langsung dari Facebook...';

        try {
            const response = await fetch('{{ route('contents.fetch-link') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ post_url: postUrl })
            });

            const result = await response.json();
            if (response.ok && result.success && result.data) {
                const d = result.data;
                document.getElementById('inputLikes').value = d.likes;
                document.getElementById('inputComments').value = d.comments;
                document.getElementById('inputShares').value = d.shares;

                const dateLabel = d.has_live_date && d.published_display
                    ? ` • Tanggal FB: ${d.published_display}`
                    : '';

                if (d.has_live_metrics) {
                    statusEl.className = 'rounded-xl px-3 py-2 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200';
                    statusEl.textContent = `✅ Data asli Facebook: ${d.likes} Like • ${d.comments} Komen • ${d.shares} Share${dateLabel}`;
                } else if (d.has_live_date) {
                    statusEl.className = 'rounded-xl px-3 py-2 text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200';
                    statusEl.textContent = `⚠️ Tanggal FB terbaca (${d.published_display}), namun angka interaksi dibatasi privasi FB.`;
                } else {
                    statusEl.className = 'rounded-xl px-3 py-2 text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200';
                    statusEl.textContent = '⚠️ ' + (d.message || 'Facebook membatasi pembacaan data publik pada link ini tanpa login.');
                }
            }
        } catch (e) {
            statusEl.className = 'rounded-xl px-3 py-2 text-xs font-semibold bg-red-50 text-red-700 border border-red-200';
            statusEl.textContent = '❌ Gagal membaca link Facebook.';
        }
    }

    // Export Table to CSV / Excel
    function exportTableToCSV() {
        let csv = 'No,Nama GraPARI,Marketplace 1,Jumlah Postingan MP 1,Marketplace 2,Jumlah Postingan MP 2,Marketplace 3,Jumlah Postingan MP 3,Total Postingan\n';
        let sum1 = 0, sum2 = 0, sum3 = 0;

        grapariList.forEach((g, idx) => {
            const mp1Name = (g.marketplace_1_name || `FB MP ${g.short_name} 1`).replace(/"/g, '""');
            const mp2Name = (g.marketplace_2_name || `FB MP ${g.short_name} 2`).replace(/"/g, '""');
            const mp3Name = (g.marketplace_3_name || `FB MP ${g.short_name} 3`).replace(/"/g, '""');
            const p1 = Number(g.marketplace_1_posts || 0);
            const p2 = Number(g.marketplace_2_posts || 0);
            const p3 = Number(g.marketplace_3_posts || 0);
            const rowTot = p1 + p2 + p3;

            sum1 += p1;
            sum2 += p2;
            sum3 += p3;

            csv += `${idx + 1},"${g.name}","${mp1Name}",${p1},"${mp2Name}",${p2},"${mp3Name}",${p3},${rowTot}\n`;
        });

        csv += `,"TOTAL AKUMULASI SEMUA MARKETPLACE","",${sum1},"",${sum2},"",${sum3},${sum1 + sum2 + sum3}\n`;

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `Rekap_Postingan_Marketplace_GraPARI_Cluster_Northern_Manado_${selectedMonthKey}.csv`;
        a.click();
    }
</script>
</body>
</html>
