<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda & Disposisi') — PNJ Prime Pimpinan RTPU</title>

    <script>
        (function () {
            try {
                if (localStorage.getItem('pnj_pimpinan_rtpu_sidebar_collapsed') === '1') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    colors: {
                        pnjteal: {
                            50: '#F0FDFA',
                            100: '#CCFBF1',
                            200: '#99F6E4',
                            500: '#00A88F',
                            600: '#00877A',
                            700: '#006E63',
                            800: '#00564D',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background-color: #F4F7FA;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        #pimpinanSidebar {
            width: 248px;
            transition: width 200ms cubic-bezier(0.4, 0, 0.2, 1);
        }
        html.sidebar-collapsed #pimpinanSidebar {
            width: 72px;
        }
        html.sidebar-collapsed #pimpinanSidebar .sb-label,
        html.sidebar-collapsed #pimpinanSidebar .sb-badge,
        html.sidebar-collapsed #pimpinanSidebar .sb-brand-link,
        html.sidebar-collapsed #pimpinanSidebar .sb-section-title {
            display: none !important;
        }
        html.sidebar-collapsed #pimpinanSidebar .sb-header {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        html.sidebar-collapsed #pimpinanSidebar .sb-item {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        html.sidebar-collapsed #pimpinanSidebar .sb-toggle-icon {
            transform: rotate(180deg);
        }
        #pimpinanSidebar .sb-dot {
            display: none;
        }
        html.sidebar-collapsed #pimpinanSidebar .sb-dot {
            display: block;
        }
        .sb-tooltip {
            pointer-events: none;
            opacity: 0;
            transform: translateX(-4px);
            transition: opacity 140ms ease, transform 140ms ease;
        }
        html.sidebar-collapsed #pimpinanSidebar .has-tip:hover .sb-tooltip {
            opacity: 1;
            transform: translateX(0);
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
        #pimpinanSidebar ::-webkit-scrollbar-thumb { background: #1E3A5F; }
    </style>
    @stack('styles')
</head>
<body class="antialiased text-slate-800 bg-[#F4F7FA]">
    <div class="min-h-screen flex">
        {{-- Sidebar Kiri Gelap Command Center Khusus Pimpinan Unit UPA-RTPU --}}
        <aside id="pimpinanSidebar" class="sticky top-0 h-screen shrink-0 bg-[#0B192C] text-slate-300 border-r border-slate-800/90 flex flex-col justify-between z-30 select-none">
            <div class="flex flex-col min-h-0 flex-1">
                {{-- Brand & Collapse Toggle --}}
                <div class="sb-header h-[60px] px-4 flex items-center justify-between border-b border-slate-800/80 shrink-0">
                    <a href="{{ route('pimpinan.dashboard') }}" class="sb-brand-link flex items-center gap-2.5 min-w-0 group">
                        <div class="w-9 h-9 rounded-xl bg-[#00877A] text-white flex items-center justify-center shrink-0 shadow-sm transition-transform group-hover:scale-105">
                            <svg width="19" height="19" class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <polyline points="9 12 11 14 15 10"></polyline>
                            </svg>
                        </div>
                        <div class="sb-label leading-tight truncate">
                            <span class="block text-[14px] font-extrabold tracking-tight text-white">PNJ Prime RTPU</span>
                            <span class="block text-[10px] font-semibold text-[#5EEAD4] uppercase tracking-wider mt-0.5">Pimpinan Unit UPA-RTPU</span>
                        </div>
                    </a>

                    <button type="button" onclick="togglePimpinanSidebar()" title="Kecilkan / Lebarkan Sidebar" aria-label="Kecilkan atau lebarkan sidebar"
                            class="w-7 h-7 rounded-lg bg-slate-800/90 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center shrink-0 transition-all">
                        <svg width="14" height="14" class="sb-toggle-icon w-3.5 h-3.5 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                    </button>
                </div>

                @php
                    $isDashboard = request()->routeIs('pimpinan.dashboard', 'pimpinan.index', 'pimpinan.entry');
                    $isSkTarif = request()->routeIs('pimpinan.sk-tarif*');
                    $isApprovalB2b = request()->routeIs('pimpinan.approval-b2b*');
                    $isLaporan = request()->routeIs('pimpinan.laporan*');
                @endphp

                {{-- Navigasi Command Center Pimpinan RTPU --}}
                <nav class="px-3 pt-4 pb-3 space-y-1 text-[12.5px] overflow-y-auto flex-1">
                    <p class="sb-section-title px-3 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        Ruang Keputusan
                    </p>

                    {{-- 1. Beranda & Disposisi --}}
                    <a href="{{ route('pimpinan.dashboard') }}"
                       class="sb-item has-tip relative flex items-center justify-between px-3 py-2.5 rounded-lg transition-all {{ $isDashboard ? 'bg-[#00877A] text-white font-bold shadow-sm' : 'font-medium text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0 {{ $isDashboard ? 'text-white' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span class="sb-label truncate">Beranda &amp; Disposisi</span>
                        </span>
                        <span class="sb-tooltip absolute left-[calc(100%+12px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-50">
                            Beranda &amp; Disposisi
                        </span>
                    </a>

                    {{-- 2. Otorisasi SK Tarif & HPP --}}
                    <a href="{{ route('pimpinan.sk-tarif') }}"
                       class="sb-item has-tip relative flex items-center justify-between px-3 py-2.5 rounded-lg transition-all {{ $isSkTarif ? 'bg-[#00877A] text-white font-bold shadow-sm' : 'font-medium text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0 {{ $isSkTarif ? 'text-white' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <path d="m9 15 2 2 4-4"></path>
                            </svg>
                            <span class="sb-label truncate">Otorisasi SK Tarif &amp; HPP</span>
                        </span>
                        @if (($skQueueCount ?? 0) > 0)
                            <span class="sb-badge tabular-nums shrink-0 min-w-[20px] h-5 px-1.5 rounded-full text-[10.5px] font-bold inline-flex items-center justify-center {{ $isSkTarif ? 'bg-white/20 text-white' : 'bg-amber-500 text-white' }}">
                                {{ $skQueueCount }}
                            </span>
                            <span class="sb-dot absolute top-1.5 right-3 w-2 h-2 rounded-full bg-amber-400 ring-2 ring-[#0B192C]"></span>
                        @endif
                        <span class="sb-tooltip absolute left-[calc(100%+12px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-50">
                            Otorisasi SK Tarif &amp; HPP ({{ $skQueueCount ?? 0 }})
                        </span>
                    </a>

                    {{-- 3. Approval Pre-Order B2B --}}
                    <a href="{{ route('pimpinan.approval-b2b') }}"
                       class="sb-item has-tip relative flex items-center justify-between px-3 py-2.5 rounded-lg transition-all {{ $isApprovalB2b ? 'bg-[#00877A] text-white font-bold shadow-sm' : 'font-medium text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0 {{ $isApprovalB2b ? 'text-white' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                            </svg>
                            <span class="sb-label truncate">Approval Pre-Order B2B</span>
                        </span>
                        @if (($b2bQueueCount ?? 0) > 0)
                            <span class="sb-badge tabular-nums shrink-0 min-w-[20px] h-5 px-1.5 rounded-full text-[10.5px] font-bold inline-flex items-center justify-center {{ $isApprovalB2b ? 'bg-white/20 text-white' : 'bg-rose-500 text-white' }}">
                                {{ $b2bQueueCount }}
                            </span>
                            <span class="sb-dot absolute top-1.5 right-3 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-[#0B192C]"></span>
                        @endif
                        <span class="sb-tooltip absolute left-[calc(100%+12px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-50">
                            Approval Pre-Order B2B ({{ $b2bQueueCount ?? 0 }})
                        </span>
                    </a>

                    <p class="sb-section-title px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        Pelaporan BLU
                    </p>

                    {{-- 4. Laporan Pendapatan BLU --}}
                    <a href="{{ route('pimpinan.laporan') }}"
                       class="sb-item has-tip relative flex items-center justify-between px-3 py-2.5 rounded-lg transition-all {{ $isLaporan ? 'bg-[#00877A] text-white font-bold shadow-sm' : 'font-medium text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0 {{ $isLaporan ? 'text-white' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="20" x2="18" y2="10"></line>
                                <line x1="12" y1="20" x2="12" y2="4"></line>
                                <line x1="6" y1="20" x2="6" y2="14"></line>
                            </svg>
                            <span class="sb-label truncate">Laporan Pendapatan BLU</span>
                        </span>
                        <span class="sb-tooltip absolute left-[calc(100%+12px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-50">
                            Laporan Pendapatan BLU
                        </span>
                    </a>
                </nav>
            </div>

            {{-- Footer Sidebar: Bantuan & Panduan + Keluar --}}
            <div class="border-t border-slate-800/90 p-3 space-y-1 text-[12px] shrink-0">
                <button type="button" onclick="openPimpinanModal('modalPimpinanGuide')"
                        class="sb-item has-tip relative w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-300 hover:bg-slate-800/80 hover:text-white transition-colors">
                    <svg width="16" height="16" class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                    <span class="sb-label truncate font-medium">Bantuan &amp; Panduan</span>
                    <span class="sb-tooltip absolute left-[calc(100%+12px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-50">
                        Bantuan &amp; Panduan
                    </span>
                </button>

                <button type="button" onclick="openPimpinanModal('modalPimpinanLogout')"
                        class="sb-item has-tip relative w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition-colors">
                    <svg width="16" height="16" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span class="sb-label truncate font-semibold">Keluar</span>
                    <span class="sb-tooltip absolute left-[calc(100%+12px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-700 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-50">
                        Keluar
                    </span>
                </button>
            </div>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Top Header Bar Khusus Kepala Unit UPA-RTPU --}}
            <header class="sticky top-0 z-20 h-[60px] bg-white border-b border-slate-200 px-5 flex items-center justify-between gap-4">
                {{-- Pencarian Cepat --}}
                <div class="flex items-center gap-3 flex-1 max-w-md">
                    @php
                        $searchAction = match (true) {
                            request()->routeIs('pimpinan.sk-tarif*') => route('pimpinan.sk-tarif'),
                            request()->routeIs('pimpinan.approval-b2b*') => route('pimpinan.approval-b2b'),
                            request()->routeIs('pimpinan.laporan*') => route('pimpinan.laporan'),
                            default => route('pimpinan.dashboard'),
                        };
                    @endphp
                    <form method="GET" action="{{ $searchAction }}" class="relative flex-1">
                        @foreach (['tab', 'unit_id', 'period', 'source', 'start_date', 'end_date'] as $keepKey)
                            @if (request()->filled($keepKey))
                                <input type="hidden" name="{{ $keepKey }}" value="{{ request($keepKey) }}">
                            @endif
                        @endforeach
                        <svg width="15" height="15" class="w-[15px] h-[15px] text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input id="pimpinanQuickSearch" type="text" name="q" value="{{ request('q') }}" autocomplete="off"
                               placeholder="Cari produk SK Tarif, mitra B2B, atau kode pesanan..."
                               class="w-full h-9 pl-9 pr-8 text-[12px] bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white transition-all">
                        @if (request()->filled('q'))
                            <a href="{{ $searchAction }}" title="Reset pencarian"
                               class="absolute right-2 top-1/2 -translate-y-1/2 w-5 h-5 rounded text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm">&times;</a>
                        @endif
                    </form>
                </div>

                {{-- Kanan: Badge Otorisasi Aktif + Identitas Kepala Unit UPA-RTPU --}}
                <div class="flex items-center gap-3 shrink-0">
                    <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Otorisasi Aktif</span>
                    </span>

                    <a href="{{ route('pimpinan.sk-tarif') }}" title="Antrean Membutuhkan Otorisasi"
                       class="relative p-2 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
                        <svg width="17" height="17" class="w-[17px] h-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        @if (($totalDispositionQueue ?? 0) > 0)
                            <span class="tabular-nums absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[9.5px] font-bold flex items-center justify-center ring-2 ring-white">
                                {{ $totalDispositionQueue }}
                            </span>
                        @endif
                    </a>

                    <div class="h-6 w-px bg-slate-200"></div>

                    @php
                        $pimpinanName = $portalUser->name ?? Auth::user()->nama_lengkap ?? 'Kepala Unit UPA-RTPU';
                        $pimpinanInitials = collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', $pimpinanName)))
                            ->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'PR';
                    @endphp
                    <div class="flex items-center gap-2.5">
                        <div class="text-right leading-tight hidden sm:block">
                            <p class="text-[12px] font-bold text-slate-900">{{ $pimpinanName }}</p>
                            <p class="text-[10.5px] text-[#00877A] font-semibold">Kepala Unit UPA-RTPU PNJ</p>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-[#0B192C] text-white text-[11px] font-bold flex items-center justify-center ring-2 ring-[#00877A]/20">
                            {{ $pimpinanInitials }}
                        </div>
                    </div>
                </div>
            </header>

            {{-- Flash Messages & Banner Cetak SK Tarif Baru Terbit --}}
            @if (session('success') || session('error') || session('info') || $errors->any())
                <div class="px-5 pt-3.5 max-w-[1440px] w-full mx-auto space-y-2">
                    @if (session('success'))
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[12px]">
                            <div class="flex items-center gap-2">
                                <svg width="16" height="16" class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                                <span class="font-semibold">{{ session('success') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if (session('approved_sk_product_id'))
                                    <a href="{{ route('pimpinan.sk-tarif.print', session('approved_sk_product_id')) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[11px] font-bold shadow-sm transition-colors">
                                        <svg width="13" height="13" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                            <rect x="6" y="14" width="12" height="8"></rect>
                                        </svg>
                                        <span>Cetak SK Tarif (PDF A4)</span>
                                    </a>
                                @endif
                                <button type="button" onclick="this.closest('.rounded-xl').remove()" class="text-emerald-700 hover:text-emerald-950 font-bold px-1">&times;</button>
                            </div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[12px]">
                            <div class="flex items-center gap-2">
                                <svg width="16" height="16" class="w-4 h-4 text-rose-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg>
                                <span class="font-semibold">{{ session('error') }}</span>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 font-bold px-1">&times;</button>
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-[12px]">
                            <div class="flex items-center gap-2">
                                <svg width="16" height="16" class="w-4 h-4 text-sky-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="16" x2="12" y2="12"></line>
                                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                </svg>
                                <span class="font-semibold">{{ session('info') }}</span>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-sky-600 hover:text-sky-900 font-bold px-1">&times;</button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="flex items-start justify-between gap-3 px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[12px]">
                            <div class="flex items-start gap-2">
                                <svg width="16" height="16" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg>
                                <div>
                                    <p class="font-bold">Validasi Otorisasi Gagal:</p>
                                    <ul class="list-disc list-inside mt-0.5 space-y-0.5">
                                        @foreach ($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 font-bold px-1">&times;</button>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Konten Utama Kompak Desktop 1366x768 --}}
            <main class="flex-1 px-5 py-4 max-w-[1440px] w-full mx-auto">
                @yield('content')
            </main>

            <footer class="px-5 py-3 border-t border-slate-200/80 bg-white text-[11px] text-slate-500">
                <div class="max-w-[1440px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#00877A] inline-block"></span>
                        <span>Portal Otorisasi Pimpinan Unit UPA-RTPU &bull; Sistem BLU PNJ Prime</span>
                    </div>
                    <div class="tabular-nums">&copy; 2026 Politeknik Negeri Jakarta &bull; Protokol Enkripsi TLS 1.3</div>
                </div>
            </footer>
        </div>
    </div>

    {{-- Modal Bantuan & Panduan Pimpinan RTPU --}}
    <div id="modalPimpinanGuide" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
            <div class="h-1 w-full bg-[#00877A]"></div>
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-[15px] font-extrabold text-slate-900">Panduan Otorisasi Pimpinan RTPU</h3>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Prosedur penetapan SK Tarif, Approval B2B, dan pelaporan BLU PNJ</p>
                </div>
                <button type="button" onclick="closePimpinanModal('modalPimpinanGuide')" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="p-5 space-y-3 text-[12px] text-slate-600 leading-relaxed">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <p class="font-bold text-slate-900 mb-1">1. Otorisasi SK Tarif &amp; HPP Produk</p>
                    <p>Tinjau rincian HPP hasil kurasi Admin RTPU, konfirmasi harga katalog B2B/B2C (skema royalti otomatis 70% Inovator / 15% Kas RTPU / 15% Lab sesuai SK Direktur No. 128/2026), lalu sahkan untuk menerbitkan SK Tarif PDF A4 dan menayangkan produk ke etalase publik.</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <p class="font-bold text-slate-900 mb-1">2. Approval Pre-Order &amp; Kemitraan B2B</p>
                    <p>Evaluasi kelayakan kontrak B2B termasuk PPN 11%, PPh 23 2% (untuk jasa/lab), dan e-Meterai Rp 10.000. Persetujuan mengaktifkan izin penerbitan Invoice BLU 100% Lunas.</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <p class="font-bold text-slate-900 mb-1">3. Ekspor Laporan Pendapatan BLU</p>
                    <p>Gunakan menu Laporan Pendapatan BLU untuk menyaring transaksi berdasarkan periode dan sumber pendapatan, lalu unduh Excel/CSV (pemisah titik koma UTF-8 BOM) atau cetak PDF 1 halaman A4 resmi.</p>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="closePimpinanModal('modalPimpinanGuide')"
                        class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold transition-colors">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Keluar --}}
    <div id="modalPimpinanLogout" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
        <div class="relative bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[420px] p-6 text-center">
            <button type="button" onclick="closePimpinanModal('modalPimpinanLogout')" aria-label="Tutup modal keluar"
                    class="absolute top-4 right-4 w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center">
                <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
            <div class="w-12 h-12 mx-auto rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <svg width="22" height="22" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </div>
            <h3 class="mt-3.5 text-[17px] font-extrabold text-slate-900">Konfirmasi Keluar Sesi</h3>
            <p class="mt-1.5 text-[12px] text-slate-500 leading-relaxed">
                Anda akan mengakhiri sesi otorisasi Pimpinan Unit UPA-RTPU pada PNJ Prime. Login ulang melalui SSO PNJ diperlukan untuk masuk kembali.
            </p>
            <form method="POST" action="{{ route('logout') }}" class="mt-5 grid grid-cols-2 gap-3">
                @csrf
                <button type="button" onclick="closePimpinanModal('modalPimpinanLogout')"
                        class="w-full py-2.5 px-4 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12.5px] font-bold">
                    Batal
                </button>
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm">
                    Ya, Keluar
                </button>
            </form>
        </div>
    </div>

    @stack('modals')

    <script>
        function togglePimpinanSidebar() {
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('pnj_pimpinan_rtpu_sidebar_collapsed', collapsed ? '1' : '0');
            } catch (e) {}
        }

        function openPimpinanModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.remove('hidden');
        }

        function closePimpinanModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                ['modalPimpinanGuide', 'modalPimpinanLogout', 'modalOtorisasiSkTarif', 'modalApprovalB2b'].forEach(closePimpinanModal);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('pimpinanQuickSearch');
            if (!searchInput) return;
            searchInput.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                document.querySelectorAll('[data-searchable="true"]').forEach(function (row) {
                    const hay = (row.getAttribute('data-search-text') || '').toLowerCase();
                    row.classList.toggle('hidden', q !== '' && !hay.includes(q));
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
