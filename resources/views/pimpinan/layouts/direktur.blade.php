<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ringkasan Eksekutif Direksi') — PNJ Prime DIREKSI</title>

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
            background-color: #F8FAFC;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
    </style>
    @stack('styles')
</head>
<body class="antialiased text-slate-800 bg-[#F8FAFC]">
    @php
        $direkturName = $portalUser->name ?? Auth::user()->nama_lengkap ?? 'Prof. Dr. Syamsurizal, S.E., M.M.';
        $direkturInitials = collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', $direkturName)))
            ->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'DR';
        $activePeriod = request('period', $period ?? '2026');
    @endphp

    <div class="min-h-screen flex">
        {{-- Sidebar Minimalis Putih Persis Mockup 32 (Monitoring-First Read-Only) --}}
        <aside class="sticky top-0 h-screen w-[232px] shrink-0 bg-white border-r border-slate-200/90 flex flex-col justify-between z-30 select-none">
            <div>
                {{-- Brand Direksi --}}
                <div class="h-[60px] px-4 flex items-center gap-2.5 border-b border-slate-100">
                    <div class="w-9 h-9 rounded-xl bg-[#00877A] text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg width="19" height="19" class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18"></path>
                            <path d="M5 21V7l7-4 7 4v14"></path>
                            <path d="M9 21v-6h6v6"></path>
                        </svg>
                    </div>
                    <div class="leading-tight min-w-0">
                        <span class="block text-[13.5px] font-extrabold tracking-tight text-[#006E63] truncate">PNJ Prime DIREKSI</span>
                        <span class="block text-[10px] font-medium text-slate-500 truncate mt-0.5">Kantor Pimpinan &mdash; Direksi</span>
                    </div>
                </div>

                {{-- Navigasi Utama (Hanya 2 Menu Persis Mockup 32) --}}
                <nav class="px-3 pt-4 space-y-1.5 text-[12.5px]">
                    <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                        Navigasi Utama
                    </p>

                    <a href="{{ route('pimpinan.direktur') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-[#ECFAF7] border border-[#00877A]/20 text-[#006E63] font-bold transition-colors">
                        <span class="flex items-center gap-2.5 truncate">
                            <svg width="16" height="16" class="w-4 h-4 text-[#00877A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span class="truncate">Ringkasan Eksekutif</span>
                        </span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00877A] shrink-0"></span>
                    </a>

                    <button type="button" onclick="openDirekturModal('modalDirekturExport')"
                            class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-slate-200/80 bg-white hover:bg-slate-50 hover:border-[#00877A]/40 text-slate-700 font-semibold transition-colors text-left">
                        <svg width="16" height="16" class="w-4 h-4 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="12" y1="18" x2="12" y2="12"></line>
                            <polyline points="9 15 12 18 15 15"></polyline>
                        </svg>
                        <span class="truncate">Unduh Dokumen Eksekutif</span>
                    </button>
                </nav>
            </div>

            {{-- Footer Sidebar: Bantuan & Panduan + Keluar + Versi --}}
            <div class="border-t border-slate-200/80 p-3 space-y-1 text-[12px]">
                <button type="button" onclick="openDirekturModal('modalDirekturGuide')"
                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <svg width="15" height="15" class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                    <span>Bantuan &amp; Panduan</span>
                </button>

                <button type="button" onclick="openDirekturModal('modalDirekturLogout')"
                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-rose-600 hover:bg-rose-50 font-semibold transition-colors">
                    <svg width="15" height="15" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Keluar</span>
                </button>

                <div class="pt-2.5 mt-1 border-t border-slate-100 px-3 text-[10px] text-slate-400 leading-snug">
                    <p class="font-bold text-slate-500">BLU Politeknik Negeri Jakarta</p>
                    <p class="tabular-nums">Sistem Otoritas v2.4 (Terverifikasi)</p>
                </div>
            </div>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Top Navbar Eksekutif Direksi (Persis Mockup 32) --}}
            <header class="sticky top-0 z-20 h-[60px] bg-white border-b border-slate-200/90 px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div class="flex items-center gap-2 shrink-0">
                        <svg width="16" height="16" class="w-4 h-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        <span class="text-[12.5px] font-extrabold text-slate-900 hidden md:inline">Portal Eksekutif Direksi</span>
                    </div>

                    <span class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F0FDFA] border border-[#00877A]/20 text-[#006E63] text-[11px] font-bold tabular-nums shrink-0">
                        <svg width="12" height="12" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Tahun Anggaran 2026/2027 (Ganjil)</span>
                    </span>

                    {{-- Search Bar Cepat Read-Only --}}
                    <form method="GET" action="{{ route('pimpinan.direktur') }}" class="relative flex-1 max-w-xs">
                        <input type="hidden" name="period" value="{{ $activePeriod }}">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari laporan, transaksi, atau unit..."
                               class="w-full h-8 pl-8 pr-3 rounded-lg bg-slate-50 border border-slate-200 text-[11.5px] text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#00877A] focus:outline-none">
                    </form>
                </div>

                {{-- Identitas Direktur + Badge Eksplisit Mode Pantau (Read-Only) --}}
                <div class="flex items-center gap-3 shrink-0">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-300/90 text-slate-700 text-[10.5px] font-extrabold">
                        <svg width="12" height="12" class="w-3 h-3 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span>Mode Pantau (Read-Only)</span>
                    </span>

                    <div class="h-6 w-px bg-slate-200"></div>

                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-[#00877A] text-white text-[11px] font-bold flex items-center justify-center ring-2 ring-[#CCFBF1]">
                            {{ $direkturInitials }}
                        </div>
                        <div class="leading-tight hidden sm:block">
                            <p class="text-[12px] font-extrabold text-slate-900">{{ $direkturName }}</p>
                            <p class="text-[10.5px] font-semibold text-[#00877A]">Direktur PNJ &bull; Mode Pantau (Read-Only)</p>
                        </div>
                    </div>
                </div>
            </header>

            @if (session('info'))
                <div class="px-6 pt-3.5 max-w-[1360px] w-full mx-auto">
                    <div class="flex items-center justify-between gap-3 px-4 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-[12px]">
                        <span class="font-semibold">{{ session('info') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" class="font-bold px-1">&times;</button>
                    </div>
                </div>
            @endif

            {{-- Konten Utama Full Monitoring --}}
            <main class="flex-1 px-6 py-4 max-w-[1360px] w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Modal Unduh Dokumen Eksekutif (PDF A4 1 Halaman & Excel/CSV ;) --}}
    <div id="modalDirekturExport" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="h-1 w-full bg-[#00877A]"></div>
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-[15px] font-extrabold text-slate-900">Unduh Dokumen Eksekutif BLU</h3>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Pilih format laporan resmi untuk periode aktif ({{ $periodLabel ?? 'Tahun Kalender 2026' }})</p>
                </div>
                <button type="button" onclick="closeDirekturModal('modalDirekturExport')" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="p-5 space-y-3">
                <a href="{{ route('pimpinan.direktur.print', array_filter(['period' => $activePeriod, 'q' => request('q')])) }}" target="_blank"
                   onclick="closeDirekturModal('modalDirekturExport')"
                   class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-[#00877A]/30 bg-[#F0FDFA] hover:bg-[#CCFBF1]/60 transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-[#00877A] text-white flex items-center justify-center shrink-0">
                            <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                <rect x="6" y="14" width="12" height="8"></rect>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[13px] font-extrabold text-slate-900">Laporan Eksekutif PDF (1 Halaman A4)</p>
                            <p class="text-[11px] text-slate-600">Dokumen resmi ber-kop Direktorat PNJ siap cetak</p>
                        </div>
                    </div>
                    <span class="text-[#00877A] font-bold text-sm">&rarr;</span>
                </a>

                <a href="{{ route('pimpinan.direktur.export-csv', array_filter(['period' => $activePeriod, 'q' => request('q')])) }}"
                   onclick="closeDirekturModal('modalDirekturExport')"
                   class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="8" y1="13" x2="16" y2="13"></line>
                                <line x1="8" y1="17" x2="16" y2="17"></line>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[13px] font-extrabold text-slate-900">Rekap Transaksi Excel / CSV</p>
                            <p class="text-[11px] text-slate-500">Format UTF-8 BOM pemisah titik koma (;)</p>
                        </div>
                    </div>
                    <span class="text-slate-400 font-bold text-sm">&rarr;</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Modal Bantuan & Panduan Mode Pantau Direksi --}}
    <div id="modalDirekturGuide" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="h-1 w-full bg-[#00877A]"></div>
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-[15px] font-extrabold text-slate-900">Panduan Portal Eksekutif Direksi</h3>
                <button type="button" onclick="closeDirekturModal('modalDirekturGuide')" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="p-5 space-y-2.5 text-[12px] text-slate-600 leading-relaxed">
                <p>Portal ini dirancang khusus bagi <strong>Direktur dan Wakil Direktur PNJ</strong> dalam <strong>Mode Pantau (Read-Only)</strong> untuk memonitor kinerja hilirisasi riset dan perolehan PNBP BLU secara real-time.</p>
                <p>Gunakan tab kategori pada grafik tren untuk meninjau kontribusi <strong>Produk Barang</strong>, <strong>Sewa Lab &amp; Fasilitas</strong>, serta <strong>Layanan Jasa</strong>, atau unduh laporan eksekutif resmi dalam format PDF A4 dan Excel/CSV.</p>
                <p class="text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                    Kewenangan otorisasi SK Tarif &amp; approval transaksi operasional dilaksanakan oleh Kepala Unit UPA-RTPU sesuai tata kelola BLU PNJ.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="closeDirekturModal('modalDirekturGuide')"
                        class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Keluar Direksi --}}
    <div id="modalDirekturLogout" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
        <div class="relative bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[400px] p-6 text-center">
            <button type="button" onclick="closeDirekturModal('modalDirekturLogout')" aria-label="Tutup modal keluar"
                    class="absolute top-4 right-4 w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center">
                <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
            <div class="w-12 h-12 mx-auto rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <svg width="22" height="22" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </div>
            <h3 class="mt-3.5 text-[17px] font-extrabold text-slate-900">Konfirmasi Keluar</h3>
            <p class="mt-1.5 text-[12px] text-slate-500">
                Apakah Anda yakin ingin keluar dari Portal Eksekutif Direksi PNJ Prime?
            </p>
            <form method="POST" action="{{ route('logout') }}" class="mt-5 grid grid-cols-2 gap-3">
                @csrf
                <button type="button" onclick="closeDirekturModal('modalDirekturLogout')"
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
        function openDirekturModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.remove('hidden');
        }
        function closeDirekturModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                ['modalDirekturExport', 'modalDirekturGuide', 'modalDirekturLogout', 'modalJurnalBlu'].forEach(closeDirekturModal);
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
