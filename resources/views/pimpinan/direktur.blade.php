@extends('pimpinan.layouts.direktur')

@section('title', 'Ringkasan Eksekutif Kinerja & Pendapatan BLU')

@section('content')
@php
    $kpis = $analytics['kpis'];
    $monthLabels = $analytics['month_labels'];
    $datasets = $analytics['chart_datasets'];
    $defaultChart = $datasets['semua'];
@endphp

<div class="space-y-4">
    {{-- Header Eksekutif Persis Mockup 32 --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#E6F7F5] border border-[#00877A]/20 text-[#006E63] text-[10.5px] font-bold">
                    BLU Terintegrasi
                </span>
                <span class="text-[11px] font-medium text-slate-400 tabular-nums">
                    &bull; Terakhir disinkronisasi: Hari ini, {{ now()->format('H:i') }} WIB
                </span>
            </div>
            <h1 class="mt-1 text-[21px] font-extrabold text-slate-900 tracking-tight">
                Ringkasan Eksekutif Kinerja &amp; Pendapatan BLU
            </h1>
            <p class="text-[12px] text-slate-500 max-w-2xl">
                Monitoring real-time komersialisasi hilirisasi riset terapan, pendapatan kemitraan B2B Industri, dan perolehan PNBP Politeknik Negeri Jakarta.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{-- Filter Periode --}}
            <form method="GET" action="{{ route('pimpinan.direktur') }}">
                @if ($search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif
                <select name="period" onchange="this.form.submit()" aria-label="Pilih periode laporan"
                        class="h-10 px-3.5 rounded-lg border border-slate-200 bg-white text-[12px] font-bold text-slate-800 shadow-xs focus:outline-none focus:border-[#00877A]">
                    <option value="2026" {{ $period === '2026' ? 'selected' : '' }}>Tahun Kalender 2026 (Jan &ndash; Des)</option>
                    <option value="semua" {{ $period === 'semua' ? 'selected' : '' }}>Seluruh Periode Tercatat</option>
                    <option value="semester_1" {{ $period === 'semester_1' ? 'selected' : '' }}>Semester I 2026 (Jan &ndash; Jun)</option>
                    <option value="semester_2" {{ $period === 'semester_2' ? 'selected' : '' }}>Semester II 2026 (Jul &ndash; Des)</option>
                </select>
            </form>

            {{-- Tombol Utama Ekspor Laporan Pendapatan (PDF/Excel) --}}
            <button type="button" onclick="openDirekturModal('modalDirekturExport')"
                    class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-colors">
                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Ekspor Laporan Pendapatan (PDF/Excel)</span>
            </button>
        </div>
    </div>

    {{-- BARIS 1: 4 Kartu KPI Finansial BLU (Persis Mockup 32) --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5 tabular-nums">
        {{-- KPI 1: Total Pendapatan Hilirisasi --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11.5px] font-semibold text-slate-500 leading-snug">Total Pendapatan<br>Hilirisasi</span>
                    <span class="w-8 h-8 rounded-lg bg-[#E6F7F5] text-[#00877A] flex items-center justify-center shrink-0">
                        <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-[23px] font-extrabold text-slate-900 tracking-tight leading-tight">
                    {{ $kpis['realized_short'] }}
                </p>
                <p class="text-[10.5px] text-slate-400 mt-0.5">Nilai kontrak total: {{ $kpis['total_contract_short'] }}</p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-bold">
                    <svg width="11" height="11" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                    </svg>
                    <span>{{ number_format($kpis['target_percent'], 1) }}% dari Target RBA</span>
                </span>
                <p class="mt-1 text-[11px] text-slate-500">Akumulasi realisasi kas BLU masuk</p>
            </div>
        </div>

        {{-- KPI 2: Total Transaksi B2B & B2C --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11.5px] font-semibold text-slate-500 leading-snug">Total Transaksi B2B &amp;<br>B2C</span>
                    <span class="w-8 h-8 rounded-lg bg-[#E6F7F5] text-[#006E63] flex items-center justify-center shrink-0">
                        <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <polyline points="17 11 19 13 23 9"></polyline>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-[23px] font-extrabold text-slate-900 tracking-tight leading-tight">
                    {{ $kpis['total_transactions'] }} Transaksi
                </p>
                <p class="text-[10.5px] text-slate-400 mt-0.5">{{ $kpis['paid_transactions'] }} lunas 100% terverifikasi</p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-sky-50 border border-sky-200 text-sky-700 text-[10.5px] font-bold">
                    {{ $kpis['b2b_count'] }} Mitra B2B &bull; {{ $kpis['b2c_count'] }} Sivitas B2C
                </span>
                <p class="mt-1 text-[11px] text-slate-500">Produk riset, pre-order, &amp; sewa lab</p>
            </div>
        </div>

        {{-- KPI 3: Realisasi Target PNBP BLU --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11.5px] font-semibold text-slate-500 leading-snug">Realisasi Target PNBP<br>BLU</span>
                    <span class="w-8 h-8 rounded-lg bg-[#E6F7F5] text-[#00877A] flex items-center justify-center shrink-0">
                        <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <polyline points="9 12 11 14 15 10"></polyline>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-[25px] font-extrabold text-[#00877A] tracking-tight leading-tight">
                    {{ number_format($kpis['target_percent'], 1) }}%
                </p>
                <p class="text-[10.5px] text-slate-400 mt-0.5">Katalog aktif: {{ $kpis['active_products'] }} produk</p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md {{ $kpis['target_percent'] >= 100 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-[#F0FDFA] border-[#00877A]/25 text-[#006E63]' }} border text-[10.5px] font-bold">
                    <svg width="11" height="11" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span>{{ $kpis['target_percent'] >= 100 ? 'Melampaui Target' : 'Progres Aktif RBA' }}</span>
                </span>
                <p class="mt-1 text-[11px] text-slate-500">Target {{ $kpis['target_short'] }} periode berjalan</p>
            </div>
        </div>

        {{-- KPI 4: Mitra Industri Aktif & Loyal --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11.5px] font-semibold text-slate-500 leading-snug">Mitra Industri Aktif &amp;<br>Loyal</span>
                    <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                        <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect>
                            <path d="M9 22v-4h6v4"></path>
                            <path d="M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01"></path>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-[23px] font-extrabold text-slate-900 tracking-tight leading-tight">
                    {{ $kpis['total_mitra'] }} Perusahaan
                </p>
                <p class="text-[10.5px] text-slate-400 mt-0.5">Terdaftar di kanal B2B PNJ Prime</p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#E6F7F5] border border-[#00877A]/20 text-[#006E63] text-[10.5px] font-bold">
                    {{ $kpis['verified_mitra'] }} Mitra Terverifikasi KYC
                </span>
                <p class="mt-1 text-[11px] text-slate-500">Pembeli aktif produk riset &amp; sewa lab</p>
            </div>
        </div>
    </section>

    {{-- BARIS 2: Grafik Tren Pertumbuhan Pendapatan Tahunan — FULL-WIDTH (Persis Mockup 32) --}}
    <section class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-[16px] font-extrabold text-slate-900 tracking-tight">
                        Tren Pertumbuhan Pendapatan Tahunan (2026)
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#E6F7F5] text-[#006E63] text-[10.5px] font-bold">
                        Real-Time BLU Ledger
                    </span>
                </div>
                <p class="text-[11.5px] text-slate-500 mt-0.5">
                    Komparasi komparatif realisasi kas masuk bulanan terhadap baseline proyeksi Rencana Bisnis &amp; Anggaran.
                </p>
            </div>

            {{-- Filter Kategori Sumber Pendapatan (Interaktif Real-Time) --}}
            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80 text-[11.5px]">
                <button type="button" data-chart-cat="semua" onclick="renderDirekturChart('semua')"
                        class="dir-cat-btn px-3 py-1.5 rounded-lg font-bold bg-white text-[#00877A] shadow-xs transition-all">
                    Semua Sumber Pendapatan
                </button>
                <button type="button" data-chart-cat="barang" onclick="renderDirekturChart('barang')"
                        class="dir-cat-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:text-slate-900 transition-all">
                    Produk Barang
                </button>
                <button type="button" data-chart-cat="lab" onclick="renderDirekturChart('lab')"
                        class="dir-cat-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:text-slate-900 transition-all">
                    Sewa Lab &amp; Fasilitas
                </button>
                <button type="button" data-chart-cat="jasa" onclick="renderDirekturChart('jasa')"
                        class="dir-cat-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:text-slate-900 transition-all">
                    Layanan Jasa
                </button>
            </div>
        </div>

        {{-- Legend & Rerata Bulanan --}}
        <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-[11.5px] tabular-nums">
            <div class="flex flex-wrap items-center gap-5">
                <span class="inline-flex items-center gap-2 font-bold text-slate-800">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#00877A]"></span>
                    <span>Realisasi Kas Masuk (Bulanan)</span>
                </span>
                <span class="inline-flex items-center gap-2 text-slate-500 font-medium">
                    <span class="w-4 border-t-2 border-dashed border-slate-400"></span>
                    <span>Target Proyeksi Rencana Bisnis &amp; Anggaran (RBA)</span>
                </span>
            </div>
            <div class="text-slate-500">
                Satuan: <strong>Rupiah (IDR)</strong> &bull; Rerata Aktif:
                <strong id="dirChartAvg" class="text-[#00877A]">{{ $defaultChart['avg_short'] }}</strong>
            </div>
        </div>

        {{-- Area SVG Grafik Full-Width + Callout Puncak Dinamis --}}
        <div class="relative w-full overflow-x-auto pt-2 pb-1">
            <div class="relative min-w-[700px]">
                <div id="dirPeakCallout" class="absolute right-8 top-1 z-10 rounded-lg border border-[#00877A]/30 bg-white px-3 py-1.5 shadow-sm tabular-nums">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#00877A]"></span>
                        <span class="text-[11px] font-extrabold text-slate-900">Puncak Realisasi: <span id="dirPeakVal">{{ $defaultChart['peak_short'] }}</span></span>
                    </div>
                    <p id="dirPeakSub" class="text-[10px] font-semibold text-[#00877A] mt-0.5">
                        Bulan {{ $defaultChart['peak_month'] }} (Rekap Transaksi BLU PNJ Prime)
                    </p>
                </div>

                <svg id="dirTrendSvg" width="920" height="232" viewBox="0 0 920 232" class="w-full h-auto" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="dirTealGradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#00877A" stop-opacity="0.25"></stop>
                            <stop offset="85%" stop-color="#00877A" stop-opacity="0.04"></stop>
                            <stop offset="100%" stop-color="#00877A" stop-opacity="0.00"></stop>
                        </linearGradient>
                    </defs>
                    <g stroke="#E2E8F0" stroke-width="1" stroke-dasharray="3 3">
                        <line x1="56" y1="24" x2="896" y2="24"></line>
                        <line x1="56" y1="68" x2="896" y2="68"></line>
                        <line x1="56" y1="112" x2="896" y2="112"></line>
                        <line x1="56" y1="156" x2="896" y2="156"></line>
                        <line x1="56" y1="196" x2="896" y2="196" stroke-dasharray="0" stroke="#CBD5E1"></line>
                    </g>
                    <g id="dirYAxisLabels" font-size="10.5" fill="#94A3B8" text-anchor="end"></g>
                    <path id="dirTargetPath" d="" stroke="#94A3B8" stroke-width="1.8" stroke-dasharray="4 4" fill="none"></path>
                    <path id="dirActualArea" d="" fill="url(#dirTealGradient)"></path>
                    <path id="dirActualLine" d="" stroke="#00877A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"></path>
                    <g id="dirDataPoints"></g>
                    <g id="dirXAxisLabels" font-size="11.5" fill="#64748B" text-anchor="middle"></g>
                </svg>
            </div>
        </div>

        {{-- Footer Grafik --}}
        <div class="mt-2 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11.5px] tabular-nums">
            <div class="flex items-center gap-2 text-slate-600">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-[#00877A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span id="dirVarianceNote">
                    Total realisasi tercatat kategori aktif: <strong>Rp {{ number_format($defaultChart['total_value'], 0, ',', '.') }}</strong> terhadap proyeksi RBA tahun berjalan.
                </span>
            </div>
            <button type="button" onclick="openDirekturModal('modalJurnalBlu')"
                    class="font-bold text-[#00877A] hover:underline whitespace-nowrap">
                Lihat Rincian Jurnal Akuntansi BLU &rarr;
            </button>
        </div>
    </section>

    {{-- BARIS 3: Distribusi 4 Pilar Pendapatan Komersialisasi — FULL-WIDTH + Proyeksi Penutupan Kas Akhir Tahun (Persis Mockup 32) --}}
    <section class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
            <div>
                <h2 class="text-[16px] font-extrabold text-slate-900 tracking-tight">
                    Distribusi Sumber Pendapatan Komersialisasi
                </h2>
                <p class="text-[11.5px] text-slate-500 mt-0.5">
                    Komposisi 4 pilar penghasil PNBP &amp; kemitraan terbesar Politeknik Negeri Jakarta.
                </p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-bold tabular-nums">
                Total Realisasi 100%
            </span>
        </div>

        <div class="mt-4 space-y-4 tabular-nums">
            @foreach ($analytics['pillars'] as $pillar)
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[13px]">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-xs shrink-0" style="background-color: {{ $pillar['color'] }};"></span>
                            <span class="font-bold text-slate-900">{{ $pillar['title'] }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="font-extrabold text-slate-900">Rp {{ number_format($pillar['amount'], 0, ',', '.') }}</span>
                            <span class="text-[11.5px] font-semibold text-slate-500">({{ number_format($pillar['percent'], 1) }}%)</span>
                        </div>
                    </div>
                    <div class="mt-1.5 h-2.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-300"
                             style="width: {{ max($pillar['amount'] > 0 ? 3 : 0, $pillar['percent']) }}%; background-color: {{ $pillar['color'] }};"></div>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500">{{ $pillar['subtitle'] }}</span>
                        <span class="font-bold text-[#00877A]">{{ $pillar['count'] }} transaksi tercatat</span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Strip Proyeksi Penutupan Kas Akhir Tahun (Persis Mockup 32) --}}
        <div class="mt-5 rounded-xl border border-[#00877A]/20 bg-[#F0FDFA] px-4 py-3 flex flex-wrap items-center justify-between gap-2 tabular-nums">
            <div class="flex items-center gap-2">
                <svg width="16" height="16" class="w-4 h-4 text-[#00877A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                    <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
                <span class="text-[12.5px] font-bold text-slate-800">Proyeksi Penutupan Kas Akhir Tahun:</span>
            </div>
            <span class="text-[16px] font-extrabold text-[#00877A]">
                Rp {{ number_format($kpis['projected_year_end'], 0, ',', '.') }} (Est.)
            </span>
        </div>
    </section>
</div>
@endsection

@push('modals')
{{-- Modal Rincian Jurnal Akuntansi BLU (100% Read-Only) --}}
<div id="modalJurnalBlu" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl overflow-hidden">
        <div class="h-1 w-full bg-[#00877A]"></div>
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-[15px] font-extrabold text-slate-900">Rincian Jurnal Akuntansi &amp; Transaksi BLU (Read-Only)</h3>
                <p class="text-[11px] text-slate-500">Daftar transaksi tercatat dari basis data PNJ Prime &bull; Periode: {{ $periodLabel }}</p>
            </div>
            <button type="button" onclick="closeDirekturModal('modalJurnalBlu')" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center">
                <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="max-h-[65vh] overflow-auto">
            <table class="w-full text-[11.5px] tabular-nums">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase text-slate-500 sticky top-0">
                        <th class="text-left px-4 py-2.5">Invoice / Kode</th>
                        <th class="text-left px-3 py-2.5">Pemesan / Mitra</th>
                        <th class="text-left px-3 py-2.5">Produk / Layanan</th>
                        <th class="text-right px-3 py-2.5">DPP (Rp)</th>
                        <th class="text-right px-3 py-2.5">PPN 11%</th>
                        <th class="text-right px-3 py-2.5">Total BLU (Rp)</th>
                        <th class="text-center px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $ord)
                        @php
                            $fin = $orderFinancials[$ord->id] ?? ['dpp_net' => 0, 'ppn_amount' => 0, 'grand_total' => 0];
                            $cust = $ord->segment === 'b2b' ? ($ord->user?->company_name ?: ($ord->user?->name ?? '-')) : ($ord->user?->name ?? '-');
                            $prodName = $ord->items->first()?->product?->name ?? '-';
                            $paySt = $ord->invoice?->payment_status ?? 'unpaid';
                        @endphp
                        <tr>
                            <td class="px-4 py-2 font-mono font-bold text-slate-800 whitespace-nowrap">{{ $ord->invoice?->invoice_number ?? $ord->order_code }}</td>
                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $cust }} <span class="text-[10px] text-slate-400">({{ strtoupper($ord->segment) }})</span></td>
                            <td class="px-3 py-2 text-slate-700">{{ $prodName }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($fin['dpp_net'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right text-slate-600">{{ number_format($fin['ppn_amount'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right font-extrabold text-slate-900">{{ number_format($fin['grand_total'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $paySt === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $paySt === 'paid' ? 'Lunas 100%' : 'Tagihan Aktif' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada entri jurnal transaksi tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11.5px]">
            <span class="text-slate-500">Mode Pantau (Read-Only) &mdash; Hanya untuk peninjauan eksekutif.</span>
            <button type="button" onclick="closeDirekturModal('modalJurnalBlu')"
                    class="px-4 py-1.5 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white font-bold">
                Tutup
            </button>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    (function () {
        const DATASETS = @json($datasets);
        const MONTHS = @json($monthLabels);

        function fmtAxis(val) {
            if (val >= 1000000000) return (val / 1000000000).toFixed(1) + 'M';
            if (val >= 1000000) return (val / 1000000).toFixed(1) + 'Jt';
            if (val >= 1000) return Math.round(val / 1000) + 'Rb';
            return '0';
        }

        function fmtRp(val) {
            return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
        }

        window.renderDirekturChart = function (category) {
            const ds = DATASETS[category] || DATASETS.semua;
            if (!ds) return;

            document.querySelectorAll('.dir-cat-btn').forEach(function (btn) {
                const active = btn.getAttribute('data-chart-cat') === category;
                btn.className = 'dir-cat-btn px-3 py-1.5 rounded-lg transition-all ' +
                    (active ? 'font-bold bg-white text-[#00877A] shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900');
            });

            const xStart = 64;
            const xStep = 75;
            const yTop = 24;
            const yBottom = 196;
            const ySpan = yBottom - yTop;
            const maxScale = Math.max(1, Number(ds.max_scale) || 1);

            const yLabels = document.getElementById('dirYAxisLabels');
            yLabels.innerHTML = [
                { y: 28, v: maxScale },
                { y: 72, v: maxScale * 0.75 },
                { y: 116, v: maxScale * 0.50 },
                { y: 160, v: maxScale * 0.25 },
                { y: 200, v: 0 },
            ].map(function (r) {
                return '<text x="48" y="' + r.y + '">' + (r.v === 0 ? '0' : fmtAxis(r.v)) + '</text>';
            }).join('');

            const actualPts = ds.values.map(function (val, idx) {
                return {
                    x: xStart + (idx * xStep),
                    y: Number((yBottom - ((val / maxScale) * ySpan)).toFixed(1)),
                    v: val
                };
            });

            const targetPts = ds.targets.map(function (val, idx) {
                return {
                    x: xStart + (idx * xStep),
                    y: Number((yBottom - ((val / maxScale) * ySpan)).toFixed(1))
                };
            });

            const actualLineD = actualPts.map(function (p, i) { return (i === 0 ? 'M ' : 'L ') + p.x + ' ' + p.y; }).join(' ');
            const actualAreaD = actualLineD + ' L ' + actualPts[actualPts.length - 1].x + ' ' + yBottom + ' L ' + actualPts[0].x + ' ' + yBottom + ' Z';
            const targetLineD = targetPts.map(function (p, i) { return (i === 0 ? 'M ' : 'L ') + p.x + ' ' + p.y; }).join(' ');

            document.getElementById('dirTargetPath').setAttribute('d', targetLineD);
            document.getElementById('dirActualArea').setAttribute('d', actualAreaD);
            document.getElementById('dirActualLine').setAttribute('d', actualLineD);

            const pointsG = document.getElementById('dirDataPoints');
            pointsG.innerHTML = actualPts.map(function (p, idx) {
                if (idx === ds.peak_index) {
                    return '<circle cx="' + p.x + '" cy="' + p.y + '" r="10" fill="none" stroke="#00877A" stroke-width="1.5" stroke-opacity="0.35"></circle>' +
                           '<circle cx="' + p.x + '" cy="' + p.y + '" r="5.5" fill="#00877A" stroke="#FFFFFF" stroke-width="2"></circle>';
                }
                return '<circle cx="' + p.x + '" cy="' + p.y + '" r="3.8" fill="#FFFFFF" stroke="#00877A" stroke-width="2"></circle>';
            }).join('');

            const xLabels = document.getElementById('dirXAxisLabels');
            xLabels.innerHTML = MONTHS.map(function (m, idx) {
                const isPeak = idx === ds.peak_index;
                return '<text x="' + (xStart + (idx * xStep)) + '" y="220" font-weight="' + (isPeak ? '700' : '500') + '" fill="' + (isPeak ? '#00877A' : '#64748B') + '">' + m + '</text>';
            }).join('');

            document.getElementById('dirChartAvg').textContent = ds.avg_short;
            document.getElementById('dirPeakVal').textContent = ds.peak_short;
            document.getElementById('dirPeakSub').textContent = 'Bulan ' + ds.peak_month + ' (Rekap Transaksi BLU PNJ Prime)';
            document.getElementById('dirVarianceNote').innerHTML =
                'Total realisasi tercatat kategori aktif: <strong>' + fmtRp(ds.total_value) + '</strong> terhadap proyeksi RBA tahun berjalan.';
        };

        document.addEventListener('DOMContentLoaded', function () {
            renderDirekturChart('semua');
        });
    })();
</script>
@endpush
