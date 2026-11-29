@extends('admin-rtpu.layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
@php
    $activeQueryParams = array_filter([
        'start_date' => $startDate !== '' ? $startDate : null,
        'end_date' => $endDate !== '' ? $endDate : null,
        'segment' => $segment !== 'semua' ? $segment : null,
        'payment_status' => $paymentStatus !== 'semua' ? $paymentStatus : null,
        'q' => $search !== '' ? $search : null,
    ]);
    $pdfQueryParams = array_merge($activeQueryParams, ['source' => 'keuangan']);
@endphp

<div class="space-y-5">
    {{-- Breadcrumb & Header Halaman (Frame 06) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500 mb-1">
                <a href="{{ route('admin.rtpu.dashboard') }}" class="inline-flex items-center gap-1 hover:text-[#00877A]">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Beranda Dashboard</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-[#00877A]">Laporan Keuangan</span>
            </nav>
            <h1 class="text-[22px] font-extrabold text-slate-900 tracking-tight leading-snug">
                Laporan Keuangan &amp; Rekap Transaksi
            </h1>
            <p class="text-[13px] text-slate-500 mt-0.5">
                Pantau aliran dana masuk Kas BLU (100% Lunas), pemisahan segmen B2B vs B2C, estimasi pajak resmi BLU, dan rekonsiliasi invoice.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.rtpu.laporan-keuangan.export-csv', $activeQueryParams) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200/90 text-[12.5px] font-bold text-slate-700 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-all active:scale-95">
                <svg width="15" height="15" class="w-4 h-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Ekspor CSV (.csv)</span>
            </a>

            <a href="{{ route('admin.rtpu.laporan.cetak', $pdfQueryParams) }}"
               target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95">
                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>Cetak Laporan Resmi (.PDF)</span>
            </a>
        </div>
    </div>

    {{-- 3 KPI Card Utama (tabular-nums + hover micro-interaction) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- KPI 1: Total Pendapatan BLU Lunas (100% Lunas) --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[12px] font-semibold text-slate-500">Total Pendapatan BLU Lunas</p>
                    <p class="text-[26px] font-extrabold text-slate-900 leading-tight mt-2 tabular-nums">
                        Rp {{ number_format($kpis['paid_revenue'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11.5px] tabular-nums">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold">
                    <span>100% Lunas</span>
                </span>
                <span class="text-slate-500 font-medium">
                    <strong class="text-slate-800">{{ $kpis['paid_count'] }}</strong> invoice tervalidasi Kas BLU
                </span>
            </div>
        </div>

        {{-- KPI 2: Rekap Transaksi B2B vs B2C --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[12px] font-semibold text-slate-500">Rekap Transaksi B2B vs B2C</p>
                    <p class="text-[22px] font-extrabold text-slate-900 leading-tight mt-2 tabular-nums">
                        {{ $kpis['b2b_count'] + $kpis['b2c_count'] }} <span class="text-[13px] font-semibold text-slate-400">Transaksi</span>
                    </p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-sky-50 border border-sky-200/70 text-sky-600 flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2.5 text-[11.5px] tabular-nums">
                <div class="rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] px-2.5 py-1.5">
                    <p class="text-[10px] font-extrabold uppercase text-[#00877A]">Mitra B2B ({{ $kpis['b2b_count'] }})</p>
                    <p class="font-extrabold text-slate-900 truncate mt-0.5">Rp {{ number_format($kpis['b2b_value'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1.5">
                    <p class="text-[10px] font-extrabold uppercase text-slate-500">Sivitas B2C ({{ $kpis['b2c_count'] }})</p>
                    <p class="font-extrabold text-slate-900 truncate mt-0.5">Rp {{ number_format($kpis['b2c_value'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        {{-- KPI 3: Estimasi Pajak BLU & Menunggu Pelunasan --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[12px] font-semibold text-slate-500">Estimasi Pajak BLU &amp; Piutang</p>
                    <p class="text-[24px] font-extrabold text-amber-600 leading-tight mt-2 tabular-nums">
                        Rp {{ number_format($kpis['total_ppn'], 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] text-slate-500 mt-1 tabular-nums leading-snug">
                        <span class="font-semibold text-slate-600">Total PPN 11%</span> &bull; PPh 23: <strong class="text-slate-800">Rp {{ number_format($kpis['total_pph23'], 0, ',', '.') }}</strong> &bull; e-Meterai: <strong class="text-slate-800">Rp {{ number_format($kpis['total_emeterai'], 0, ',', '.') }}</strong>
                    </p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11.5px] tabular-nums">
                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-700 font-bold">
                    Menunggu Pelunasan ({{ $kpis['unpaid_count'] }})
                </span>
                <span class="font-extrabold text-amber-700">
                    Rp {{ number_format($kpis['unpaid_revenue'], 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Pill Status Pembayaran Cepat --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-[12px] tabular-nums">
            @php
                $payPills = [
                    'semua' => ['Semua Transaksi', $pillCounts['semua']],
                    'paid' => ['Lunas 100%', $pillCounts['paid']],
                    'unpaid' => ['Menunggu Pembayaran', $pillCounts['unpaid']],
                ];
            @endphp
            @foreach ($payPills as $pKey => [$pLabel, $pCount])
                <a href="{{ route('admin.rtpu.laporan-keuangan', array_filter(['start_date' => $startDate !== '' ? $startDate : null, 'end_date' => $endDate !== '' ? $endDate : null, 'segment' => $segment !== 'semua' ? $segment : null, 'payment_status' => $pKey !== 'semua' ? $pKey : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3.5 py-1.5 rounded-full font-semibold transition-all active:scale-95 {{ $paymentStatus === $pKey ? 'bg-[#00877A] text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    {{ $pLabel }} ({{ $pCount }})
                </a>
            @endforeach
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-slate-200 text-[11.5px] text-slate-600 tabular-nums">
            <span class="w-2 h-2 rounded-full bg-[#00A88F]"></span>
            <span>Skema Penerimaan BLU: <strong class="text-[#00877A]">100% Lunas &bull; PPN 11%</strong></span>
        </div>
    </div>

    {{-- Card Tabel Rincian Transaksi Keuangan --}}
    <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
        {{-- Toolbar Filter Lengkap (2 Baris Terpisah: Judul di Atas, Toolbar Filter 1 Baris Penuh di Bawah) --}}
        <div class="px-5 py-4 border-b border-slate-100 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-[15px] font-extrabold text-slate-900">Rincian Transaksi Keuangan BLU</h2>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Rekonsiliasi pembayaran produk riset, jasa pengujian, dan reservasi fasilitas lab PNJ.</p>
                </div>
                <span class="text-[11px] font-semibold text-slate-400 tabular-nums shrink-0">
                    Total PPN 11%: <strong class="text-slate-700">Rp {{ number_format($kpis['total_ppn'], 0, ',', '.') }}</strong> &bull; PPh 23: <strong class="text-slate-700">Rp {{ number_format($kpis['total_pph23'], 0, ',', '.') }}</strong>
                </span>
            </div>

            <form method="GET" action="{{ route('admin.rtpu.laporan-keuangan') }}" class="flex flex-wrap lg:flex-nowrap items-center gap-2 pt-3 border-t border-slate-100 text-[12px]">
                @if ($paymentStatus !== 'semua')
                    <input type="hidden" name="payment_status" value="{{ $paymentStatus }}">
                @endif

                <div class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 tabular-nums shrink-0">
                    <span class="text-[11px] font-semibold text-slate-400">Periode:</span>
                    <input type="date" name="start_date" value="{{ $startDate }}" aria-label="Tanggal mulai"
                           class="bg-transparent text-[11.5px] font-semibold text-slate-700 focus:outline-none w-[112px]">
                    <span class="text-slate-400">&ndash;</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" aria-label="Tanggal selesai"
                           class="bg-transparent text-[11.5px] font-semibold text-slate-700 focus:outline-none w-[112px]">
                </div>

                <select name="segment" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 font-semibold focus:outline-none focus:border-[#00877A] shrink-0">
                    <option value="semua" {{ $segment === 'semua' ? 'selected' : '' }}>Semua Segmen</option>
                    <option value="b2b" {{ $segment === 'b2b' ? 'selected' : '' }}>Mitra B2B</option>
                    <option value="b2c" {{ $segment === 'b2c' ? 'selected' : '' }}>Sivitas B2C</option>
                </select>

                <div class="relative flex-1 min-w-[180px]">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input id="localSearchInput" type="text" name="q" value="{{ $search }}" autocomplete="off"
                           placeholder="Cari invoice, order, pemesan..."
                           class="w-full pl-8 pr-3 py-1.5 text-[12px] bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                </div>

                <button type="submit"
                        class="px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[12px] font-semibold transition-all active:scale-95 shrink-0 whitespace-nowrap">
                    Terapkan
                </button>

                @if ($startDate !== '' || $endDate !== '' || $segment !== 'semua' || $paymentStatus !== 'semua' || $search !== '')
                    <a href="{{ route('admin.rtpu.laporan-keuangan') }}" class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 font-semibold shrink-0 whitespace-nowrap">Reset</a>
                @endif
            </form>
        </div>

        {{-- Live Search Banner --}}
        <div id="liveSearchBanner" class="hidden px-5 py-2 bg-slate-50 border-b border-slate-200/70 flex items-center justify-between text-[12px] text-slate-600">
            <span>Menampilkan <strong id="liveSearchCount" class="text-slate-900 tabular-nums">0</strong> hasil untuk "<strong id="liveSearchQuery" class="text-slate-900"></strong>"</span>
            <button type="button" onclick="clearGlobalSearch()" class="text-[11.5px] font-semibold text-[#00877A] hover:underline">Reset Pencarian</button>
        </div>

        {{-- Tabel Transaksi Keuangan (Compact & Bebas Horizontal Scroll di 1366px) --}}
        <div class="overflow-x-auto lg:overflow-x-visible">
            <table class="w-full lg:table-fixed text-[12px] border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[10.5px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="lg:w-[17%] px-4 py-3 text-left">NO. INVOICE / ORDER</th>
                        <th class="lg:w-[10%] px-2.5 py-3 text-left">TANGGAL</th>
                        <th class="lg:w-[21%] px-2.5 py-3 text-left">PEMESAN &amp; INSTANSI</th>
                        <th class="lg:w-[12%] px-2.5 py-3 text-right">DPP (RP)</th>
                        <th class="lg:w-[11%] px-2.5 py-3 text-right">PPN 11%</th>
                        <th class="lg:w-[13%] px-2.5 py-3 text-right">TOTAL 100% LUNAS</th>
                        <th class="lg:w-[10%] px-2.5 py-3 text-center">STATUS</th>
                        <th class="lg:w-[6%] px-3 py-3 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $ord)
                        @php
                            $payload = $orderPayloads[$ord->id];
                            $fin = $transactionFinancials[$ord->id];
                            $inv = $ord->invoice;
                            $isB2b = $ord->segment === 'b2b';
                            $customerTitle = $isB2b
                                ? ($ord->user?->company_name ?: ($ord->user?->name ?? '-'))
                                : ($ord->user?->name ?? '-');
                            $customerSub = $isB2b
                                ? ('PIC: ' . ($ord->user?->name ?? '-'))
                                : ($ord->user?->prodi_unit ?? 'Sivitas PNJ');

                            $payStatusKey = $inv?->payment_status ?? 'unpaid';
                            $payPill = match ($payStatusKey) {
                                'paid' => ['Lunas 100%', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500'],
                                'expired' => ['Kedaluwarsa', 'bg-rose-50 text-rose-700 border-rose-200', 'bg-rose-500'],
                                default => ['Menunggu Bayar', 'bg-amber-50 text-amber-700 border-amber-200', 'bg-amber-500'],
                            };

                            $searchBlob = strtolower(implode(' ', [
                                $inv?->invoice_number ?? '',
                                $ord->order_code,
                                $customerTitle,
                                $customerSub,
                                $ord->segment,
                                $payPill[0],
                            ]));
                        @endphp
                        <tr data-searchable="true" data-search-text="{{ $searchBlob }}" class="hover:bg-slate-50/70 transition-colors">
                            {{-- No. Invoice / Kode Pesanan --}}
                            <td class="px-4 py-3 align-middle tabular-nums">
                                <p class="font-mono font-bold text-slate-900 text-[11.5px] leading-snug break-all">
                                    {{ $inv?->invoice_number ?? 'Belum Terbit' }}
                                </p>
                                <p class="font-mono text-[10.5px] text-[#00877A] font-semibold mt-0.5">#{{ $ord->order_code }}</p>
                            </td>

                            {{-- Tanggal --}}
                            <td class="px-2.5 py-3 align-middle tabular-nums">
                                <p class="font-semibold text-slate-800 text-[11.5px]">{{ optional($ord->created_at)->translatedFormat('d M Y') }}</p>
                                <p class="text-[10px] text-slate-400">{{ optional($ord->created_at)->format('H:i') }} WIB</p>
                            </td>

                            {{-- Pemesan & Instansi + Segmen --}}
                            <td class="px-2.5 py-3 align-middle">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="font-bold text-slate-900 leading-snug line-clamp-1">{{ $customerTitle }}</p>
                                </div>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-extrabold uppercase {{ $isB2b ? 'bg-[#F0FDFA] text-[#00877A] border border-[#99F6E4]' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                                        {{ $isB2b ? 'B2B' : 'B2C' }}
                                    </span>
                                    <span class="text-[10.5px] text-slate-500 truncate">{{ $customerSub }}</span>
                                </div>
                            </td>

                            {{-- Nominal DPP --}}
                            <td class="px-2.5 py-3 align-middle text-right tabular-nums">
                                <p class="font-semibold text-slate-800">Rp {{ number_format($fin['dpp_net'], 0, ',', '.') }}</p>
                                @if ($fin['discount_b2b'] > 0)
                                    <p class="text-[10px] text-[#00877A]">Disc -Rp {{ number_format($fin['discount_b2b'], 0, ',', '.') }}</p>
                                @endif
                            </td>

                            {{-- PPN 11% --}}
                            <td class="px-2.5 py-3 align-middle text-right tabular-nums">
                                <p class="font-semibold text-slate-800">Rp {{ number_format($fin['ppn_amount'], 0, ',', '.') }}</p>
                                @if ($fin['pph23_amount'] > 0)
                                    <p class="text-[10px] text-rose-600">PPh23 -{{ number_format($fin['pph23_amount'], 0, ',', '.') }}</p>
                                @endif
                            </td>

                            {{-- Total Tagihan 100% Lunas --}}
                            <td class="px-2.5 py-3 align-middle text-right tabular-nums">
                                <p class="font-extrabold {{ $payStatusKey === 'paid' ? 'text-slate-900' : 'text-amber-700' }}">
                                    Rp {{ number_format($fin['grand_total'], 0, ',', '.') }}
                                </p>
                                <p class="text-[10px] text-slate-400">
                                    {{ ($inv?->payment_method ?? ($isB2b ? 'va_mandiri_blu' : 'qris')) === 'qris' ? 'QRIS BLU' : 'VA Mandiri' }}
                                </p>
                            </td>

                            {{-- Status Pembayaran --}}
                            <td class="px-2.5 py-3 align-middle text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-bold whitespace-nowrap {{ $payPill[1] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $payPill[2] }}"></span>
                                    <span>{{ $payPill[0] }}</span>
                                </span>
                            </td>

                            {{-- Aksi Cepat --}}
                            <td class="px-3 py-3 align-middle text-right">
                                <div class="inline-flex items-center justify-end gap-0.5">
                                    <button type="button" onclick='openDetailBerkasModal(@json($payload))'
                                            title="Lihat Detail Transaksi"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00877A] hover:bg-[#F0FDFA] transition-colors active:scale-95">
                                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                    @if ($inv)
                                        <a href="{{ route('admin.rtpu.print.invoice', $ord) }}" target="_blank" rel="noopener noreferrer"
                                           title="Cetak Invoice Resmi (.PDF)"
                                           class="p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors active:scale-95">
                                            <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <p class="text-[13.5px] font-bold text-slate-800">Tidak ada transaksi keuangan pada filter periode ini</p>
                                <p class="text-[12px] text-slate-500 mt-1">Ubah rentang tanggal, segmen, atau status pembayaran untuk melihat transaksi lain.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Empty State Live Search --}}
        <div id="liveSearchEmptyState" class="hidden p-10 text-center border-t border-slate-100">
            <p class="text-[13.5px] font-bold text-slate-800">Tidak ada hasil untuk "<span id="liveSearchEmptyQuery"></span>"</p>
            <button type="button" onclick="clearGlobalSearch()"
                    class="mt-3 px-3.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[12px] font-semibold text-slate-700 active:scale-95">
                Reset Pencarian
            </button>
        </div>

        {{-- Footer Pagination --}}
        <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-[12px] text-slate-500 tabular-nums">
            <span>Menampilkan <strong class="text-slate-800">{{ $transactions->count() }}</strong> dari <strong class="text-slate-800">{{ $transactions->total() }}</strong> transaksi keuangan BLU</span>
            <div>{{ $transactions->links() }}</div>
        </div>
    </div>
</div>
@endsection
