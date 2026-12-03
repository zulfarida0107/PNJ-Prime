@extends('pimpinan.layouts.rtpu')

@section('title', 'Beranda & Disposisi Pimpinan RTPU')

@section('content')
@php
    $chartData = $analytics['chart_datasets']['semua'];
    $monthLabels = $analytics['month_labels'];
    $values = $chartData['values'];
    $targets = $chartData['targets'];
    $maxScale = max(1, (float) $chartData['max_scale']);

    // Koordinat SVG grafik ringkas (width=560, height=168)
    $xStart = 42;
    $xStep = 45;
    $yTop = 16;
    $yBottom = 136;
    $ySpan = $yBottom - $yTop;

    $actualPoints = [];
    $targetPoints = [];
    foreach ($values as $idx => $v) {
        $x = $xStart + ($idx * $xStep);
        $y = $yBottom - (($v / $maxScale) * $ySpan);
        $actualPoints[] = ['x' => $x, 'y' => round($y, 1), 'v' => $v];
    }
    foreach ($targets as $idx => $t) {
        $x = $xStart + ($idx * $xStep);
        $y = $yBottom - (($t / $maxScale) * $ySpan);
        $targetPoints[] = ['x' => $x, 'y' => round($y, 1)];
    }

    $actualLine = collect($actualPoints)->map(fn ($p, $i) => ($i === 0 ? 'M ' : 'L ') . $p['x'] . ' ' . $p['y'])->implode(' ');
    $actualArea = $actualLine . ' L ' . end($actualPoints)['x'] . ' ' . $yBottom . ' L ' . $actualPoints[0]['x'] . ' ' . $yBottom . ' Z';
    $targetLine = collect($targetPoints)->map(fn ($p, $i) => ($i === 0 ? 'M ' : 'L ') . $p['x'] . ' ' . $p['y'])->implode(' ');
@endphp

<div class="space-y-4">
    {{-- Header Command Center Pimpinan RTPU --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#E6F7F5] border border-[#00877A]/20 text-[#006E63] text-[10.5px] font-bold uppercase tracking-wider">
                    Command Center Otorisasi
                </span>
                <span class="text-[11px] font-medium text-slate-500 tabular-nums">Tahun Anggaran 2026/2027</span>
            </div>
            <h1 class="mt-1 text-[20px] font-extrabold text-slate-900 tracking-tight">
                Beranda &amp; Meja Disposisi Pimpinan RTPU
            </h1>
            <p class="text-[12px] text-slate-500">
                Pusat tindakan cepat penetapan SK Tarif produk inovasi, approval kemitraan B2B, dan kendali realisasi kas BLU.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pimpinan.sk-tarif') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-bold shadow-xs transition-colors">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <path d="m9 15 2 2 4-4"></path>
                </svg>
                <span>Semua SK Tarif</span>
            </a>
            <a href="{{ route('pimpinan.laporan') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-colors">
                <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Laporan Pendapatan BLU</span>
            </a>
        </div>
    </div>

    {{-- BARIS 1: 4 Kartu KPI Campuran Aksi & Kinerja --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        {{-- KPI 1: Menunggu Otorisasi SK Tarif --}}
        <a href="{{ route('pimpinan.sk-tarif', ['tab' => 'menunggu']) }}"
           class="group rounded-xl border border-slate-200/90 bg-white p-4 hover:border-[#00877A]/50 hover:shadow-sm transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Menunggu Otorisasi SK Tarif</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="12" y1="18" x2="12" y2="12"></line>
                        <line x1="9" y1="15" x2="15" y2="15"></line>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-[26px] font-extrabold text-slate-900 tabular-nums leading-none">{{ $kpis['sk_pending'] }}</span>
                <span class="text-[12px] font-semibold text-slate-500">Produk</span>
            </div>
            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="font-bold text-amber-700 tabular-nums">{{ $kpis['sk_ready_exact'] }} siap disahkan segera</span>
                <span class="text-[#00877A] font-bold group-hover:translate-x-0.5 transition-transform">Tinjau &rarr;</span>
            </div>
        </a>

        {{-- KPI 2: Menunggu Approval Pre-Order B2B --}}
        <a href="{{ route('pimpinan.approval-b2b', ['tab' => 'pending']) }}"
           class="group rounded-xl border border-slate-200/90 bg-white p-4 hover:border-[#00877A]/50 hover:shadow-sm transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Menunggu Approval B2B</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-200/80 text-rose-600 flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <rect x="2" y="7" width="20" height="14" rx="2"></rect>
                        <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-[26px] font-extrabold text-slate-900 tabular-nums leading-none">{{ $kpis['b2b_pending'] }}</span>
                <span class="text-[12px] font-semibold text-slate-500">Pengajuan</span>
            </div>
            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="font-bold text-rose-700">Pre-Order &amp; Kemitraan</span>
                <span class="text-[#00877A] font-bold group-hover:translate-x-0.5 transition-transform">Proses &rarr;</span>
            </div>
        </a>

        {{-- KPI 3: Total Pendapatan BLU Terealisasi --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pendapatan BLU Terealisasi</span>
                <span class="w-8 h-8 rounded-lg bg-[#E6F7F5] border border-[#00877A]/20 text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5">
                <p class="text-[21px] font-extrabold text-[#00877A] tabular-nums leading-tight">
                    Rp {{ number_format($kpis['realized_revenue'], 0, ',', '.') }}
                </p>
            </div>
            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] tabular-nums">
                <span class="text-slate-500">Tagihan berjalan:</span>
                <span class="font-bold text-slate-800">Rp {{ number_format($kpis['pending_revenue'], 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- KPI 4: Produk Komersial Aktif & Mitra Terverifikasi --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Produk Aktif &amp; Mitra KYC</span>
                <span class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-3 tabular-nums">
                <div>
                    <span class="text-[24px] font-extrabold text-slate-900 leading-none">{{ $kpis['active_products'] }}</span>
                    <span class="text-[11px] font-semibold text-slate-500 ml-0.5">Produk</span>
                </div>
                <span class="text-slate-300">|</span>
                <div>
                    <span class="text-[24px] font-extrabold text-[#00877A] leading-none">{{ $kpis['verified_mitra'] }}</span>
                    <span class="text-[11px] font-semibold text-slate-500 ml-0.5">Mitra</span>
                </div>
            </div>
            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="text-slate-500">Etalase publik &amp; mitra terverifikasi</span>
                <span class="font-bold text-emerald-700">Aktif</span>
            </div>
        </div>
    </section>

    {{-- BARIS 2 (FOKUS UTAMA 12 KOLOM): Meja Antrean Disposisi Prioritas (8) + Target PNBP & Log Keputusan (4) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- KIRI (lg:col-span-8): Meja Antrean Disposisi Prioritas --}}
        <div class="lg:col-span-8 rounded-xl border border-slate-200/90 bg-white shadow-xs overflow-hidden flex flex-col">
            <div class="px-4 py-3 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2 bg-white">
                <div>
                    <h2 class="text-[14.5px] font-extrabold text-slate-900">Meja Antrean Disposisi Prioritas</h2>
                    <p class="text-[11px] text-slate-500">Pilih berkas kurasi atau kontrak B2B untuk segera ditinjau dan disahkan secara digital.</p>
                </div>

                {{-- Tab Switch: SK Tarif & HPP | Pre-Order B2B --}}
                <div class="inline-flex p-1 rounded-lg bg-slate-100 border border-slate-200/80 text-[11.5px]">
                    <button type="button" id="tabBtnSkTarif" onclick="switchDisposisiTab('sk_tarif')"
                            class="px-3 py-1.5 rounded-md font-bold transition-all flex items-center gap-1.5 {{ $activeTab === 'sk_tarif' ? 'bg-white text-[#00877A] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>SK Tarif &amp; HPP</span>
                        <span class="tabular-nums px-1.5 py-0.2 rounded-full text-[10px] {{ $activeTab === 'sk_tarif' ? 'bg-[#E6F7F5] text-[#00877A]' : 'bg-slate-200 text-slate-700' }}">{{ $skQueueItems->count() }}</span>
                    </button>
                    <button type="button" id="tabBtnPreorderB2b" onclick="switchDisposisiTab('preorder_b2b')"
                            class="px-3 py-1.5 rounded-md font-bold transition-all flex items-center gap-1.5 {{ $activeTab === 'preorder_b2b' ? 'bg-white text-[#00877A] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>Pre-Order B2B</span>
                        <span class="tabular-nums px-1.5 py-0.2 rounded-full text-[10px] {{ $activeTab === 'preorder_b2b' ? 'bg-[#E6F7F5] text-[#00877A]' : 'bg-slate-200 text-slate-700' }}">{{ $b2bQueueItems->count() }}</span>
                    </button>
                </div>
            </div>

            {{-- Panel Tab 1: Antrean SK Tarif & HPP --}}
            <div id="panelTabSkTarif" class="{{ $activeTab === 'sk_tarif' ? '' : 'hidden' }} flex-1 overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200/80 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="text-left px-4 py-2.5">Produk &amp; Unit Pengusul</th>
                            <th class="text-right px-3 py-2.5">HPP / Unit</th>
                            <th class="text-right px-3 py-2.5">Usulan B2B</th>
                            <th class="text-center px-3 py-2.5">Status</th>
                            <th class="text-right px-4 py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @forelse ($skQueueItems as $prod)
                            @php
                                $hpp = (float) $prod->hpp;
                                $b2b = (float) $prod->price_b2b;
                                $marginPct = $hpp > 0 ? round((($b2b - $hpp) / $hpp) * 100, 1) : 0;
                                $isReady = $prod->status === 'menunggu_sk_pimpinan';
                            @endphp
                            <tr data-searchable="true" data-search-text="{{ $prod->code }} {{ $prod->name }} {{ $prod->unit?->name }}" class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-[10.5px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{{ $prod->code }}</span>
                                        <span class="text-[10.5px] font-semibold text-[#00877A]">{{ $prod->unit?->name ?? '-' }}</span>
                                    </div>
                                    <p class="font-bold text-slate-900 mt-0.5 leading-snug">{{ $prod->name }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-right font-semibold text-slate-700 whitespace-nowrap">
                                    Rp {{ number_format($hpp, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <p class="font-extrabold text-slate-900">Rp {{ number_format($b2b, 0, ',', '.') }}</p>
                                    <p class="text-[10px] font-bold text-emerald-700">+{{ number_format($marginPct, 1) }}% margin</p>
                                </td>
                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                    @if ($isReady)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Siap Disahkan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">
                                            Kurasi RTPU
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button type="button" onclick="openSkTarifModal({{ $prod->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[11.5px] font-bold shadow-xs transition-colors">
                                        <span>Tinjau &amp; Sahkan</span>
                                        <svg width="12" height="12" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center">
                                    <p class="text-[13px] font-bold text-slate-700">Seluruh Antrean SK Tarif Telah Disahkan</p>
                                    <p class="text-[11.5px] text-slate-500 mt-0.5">Tidak ada produk yang menunggu pengesahan SK Tarif saat ini.</p>
                                    <a href="{{ route('pimpinan.sk-tarif', ['tab' => 'tayang']) }}" class="inline-block mt-2 text-[11.5px] font-bold text-[#00877A] hover:underline">
                                        Lihat Daftar SK Tarif Terbit &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Panel Tab 2: Antrean Pre-Order & Kemitraan B2B --}}
            <div id="panelTabPreorderB2b" class="{{ $activeTab === 'preorder_b2b' ? '' : 'hidden' }} flex-1 overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200/80 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="text-left px-4 py-2.5">Mitra Industri &amp; Pesanan</th>
                            <th class="text-left px-3 py-2.5">Produk / Layanan</th>
                            <th class="text-right px-3 py-2.5">Nilai Kontrak BLU</th>
                            <th class="text-right px-4 py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @forelse ($b2bQueueItems as $ord)
                            @php
                                $b2bPay = $b2bPayloads[$ord->id] ?? null;
                                $grandVal = $b2bPay['financials']['grand_total'] ?? 0;
                                $firstProd = $ord->items->first()?->product?->name ?? '-';
                            @endphp
                            <tr data-searchable="true" data-search-text="{{ $ord->order_code }} {{ $b2bPay['company_name'] ?? '' }} {{ $firstProd }}" class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-2.5">
                                    <span class="font-mono text-[10.5px] font-bold text-[#00877A]">{{ $ord->order_code }}</span>
                                    <p class="font-bold text-slate-900 mt-0.5">{{ $b2bPay['company_name'] ?? 'Mitra Industri' }}</p>
                                    <p class="text-[10.5px] text-slate-500">PIC: {{ $b2bPay['pic_name'] ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <p class="font-semibold text-slate-800">{{ $firstProd }}</p>
                                    <p class="text-[10.5px] text-slate-500">Qty: {{ $b2bPay['total_qty'] ?? 0 }} &bull; {{ $b2bPay['order_type_label'] ?? 'B2B' }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <p class="font-extrabold text-slate-900">Rp {{ number_format($grandVal, 0, ',', '.') }}</p>
                                    <p class="text-[10px] text-slate-500">Termasuk PPN 11% + e-Meterai</p>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button type="button" onclick="openB2bApprovalModal({{ $ord->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0B192C] hover:bg-slate-800 text-white text-[11.5px] font-bold shadow-xs transition-colors">
                                        <span>Tinjau Pengajuan</span>
                                        <svg width="12" height="12" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center">
                                    <p class="text-[13px] font-bold text-slate-700">Tidak Ada Antrean Pre-Order B2B Tertunda</p>
                                    <p class="text-[11.5px] text-slate-500 mt-0.5">Seluruh pengajuan kemitraan B2B telah ditindaklanjuti.</p>
                                    <a href="{{ route('pimpinan.approval-b2b', ['tab' => 'approved']) }}" class="inline-block mt-2 text-[11.5px] font-bold text-[#00877A] hover:underline">
                                        Lihat Daftar Persetujuan B2B &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-[11.5px]">
                <span class="text-slate-500">Klik <strong>Tinjau &amp; Sahkan</strong> untuk membuka lembar otorisasi digital secara langsung.</span>
                <a href="{{ route('pimpinan.sk-tarif') }}" class="font-bold text-[#00877A] hover:underline">Kelola Penuh &rarr;</a>
            </div>
        </div>

        {{-- KANAN (lg:col-span-4): Ringkasan Target PNBP & Log Keputusan Terakhir --}}
        <div class="lg:col-span-4 flex flex-col gap-3.5">
            {{-- Kartu Target PNBP --}}
            <div class="rounded-xl border border-slate-200/90 bg-white p-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-[13px] font-extrabold text-slate-900">Capaian Target PNBP BLU</h3>
                    <span class="tabular-nums text-[12px] font-extrabold px-2 py-0.5 rounded-md bg-[#E6F7F5] text-[#00877A]">
                        {{ number_format($kpis['target_percent'], 1) }}%
                    </span>
                </div>
                <div class="mt-2.5 w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-[#00877A]" style="width: {{ min(100, max(4, $kpis['target_percent'])) }}%;"></div>
                </div>
                <div class="mt-2.5 grid grid-cols-2 gap-2 text-[11px] tabular-nums">
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="block text-slate-500">Kas Masuk Lunas</span>
                        <span class="font-extrabold text-slate-900">Rp {{ number_format($kpis['realized_revenue'], 0, ',', '.') }}</span>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="block text-slate-500">Target RBA Berjalan</span>
                        <span class="font-extrabold text-slate-900">Rp {{ number_format($kpis['target_pnbp'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Kartu Log Keputusan Terakhir (4-5 item) --}}
            <div class="rounded-xl border border-slate-200/90 bg-white p-4 flex-1 flex flex-col">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <h3 class="text-[13px] font-extrabold text-slate-900">Log Keputusan Terakhir</h3>
                    <span class="text-[10.5px] font-semibold text-slate-400">Audit Trail</span>
                </div>
                <div class="mt-2.5 space-y-2.5 flex-1">
                    @forelse ($recentDecisions as $log)
                        @php
                            $badgeClass = match ($log['tone']) {
                                'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'teal' => 'bg-[#E6F7F5] text-[#006E63] border-[#00877A]/20',
                                'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                        @endphp
                        <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100 last:border-b-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="text-[11.5px] font-bold text-slate-900 truncate">{{ $log['title'] }}</p>
                                <p class="text-[10.5px] text-slate-500 truncate">{{ $log['meta'] }}</p>
                                <p class="text-[10px] text-slate-400 tabular-nums mt-0.5">{{ $log['time_label'] }}</p>
                            </div>
                            <span class="shrink-0 px-2 py-0.5 rounded-md border text-[10px] font-bold {{ $badgeClass }}">
                                {{ $log['status_label'] }}
                            </span>
                        </div>
                    @empty
                        <p class="text-[11.5px] text-slate-500 py-4 text-center">Belum ada log keputusan tercatat.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    {{-- BARIS 3: 2 Kolom Ringkas (Grafik Tren Pendapatan + Distribusi Pilar Komersialisasi) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Kiri (lg:col-span-7): Grafik Tren Pendapatan Ringkas --}}
        <div class="lg:col-span-7 rounded-xl border border-slate-200/90 bg-white p-4">
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <h3 class="text-[14px] font-extrabold text-slate-900">Tren Realisasi Pendapatan BLU</h3>
                    <p class="text-[11px] text-slate-500">Ringkasan pergerakan transaksi bulanan dibanding baseline RBA</p>
                </div>
                <a href="{{ route('pimpinan.laporan') }}" class="text-[11.5px] font-bold text-[#00877A] hover:underline whitespace-nowrap">
                    Laporan Lengkap &rarr;
                </a>
            </div>

            <div class="w-full overflow-x-auto">
                <svg width="560" height="164" viewBox="0 0 560 164" class="w-full h-auto" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="rtpuMiniArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#00877A" stop-opacity="0.22"></stop>
                            <stop offset="100%" stop-color="#00877A" stop-opacity="0.01"></stop>
                        </linearGradient>
                    </defs>
                    <g stroke="#E2E8F0" stroke-width="1" stroke-dasharray="3 3">
                        <line x1="38" y1="16" x2="546" y2="16"></line>
                        <line x1="38" y1="56" x2="546" y2="56"></line>
                        <line x1="38" y1="96" x2="546" y2="96"></line>
                        <line x1="38" y1="136" x2="546" y2="136" stroke-dasharray="0" stroke="#CBD5E1"></line>
                    </g>
                    <g font-size="9.5" fill="#94A3B8" text-anchor="end">
                        <text x="34" y="20">{{ $maxScale >= 1000000 ? number_format($maxScale / 1000000, 1) . 'Jt' : number_format($maxScale / 1000, 0) . 'Rb' }}</text>
                        <text x="34" y="60">{{ $maxScale >= 1000000 ? number_format(($maxScale * 0.66) / 1000000, 1) . 'Jt' : number_format(($maxScale * 0.66) / 1000, 0) . 'Rb' }}</text>
                        <text x="34" y="100">{{ $maxScale >= 1000000 ? number_format(($maxScale * 0.33) / 1000000, 1) . 'Jt' : number_format(($maxScale * 0.33) / 1000, 0) . 'Rb' }}</text>
                        <text x="34" y="139">0</text>
                    </g>
                    <path d="{{ $targetLine }}" stroke="#94A3B8" stroke-width="1.5" stroke-dasharray="4 4" fill="none"></path>
                    <path d="{{ $actualArea }}" fill="url(#rtpuMiniArea)"></path>
                    <path d="{{ $actualLine }}" stroke="#00877A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"></path>
                    @foreach ($actualPoints as $idx => $pt)
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="{{ $idx === $chartData['peak_index'] ? 4.5 : 3 }}"
                                fill="{{ $idx === $chartData['peak_index'] ? '#00877A' : '#FFFFFF' }}" stroke="#00877A" stroke-width="1.8"></circle>
                    @endforeach
                    <g font-size="10" fill="#64748B" text-anchor="middle">
                        @foreach ($monthLabels as $idx => $ml)
                            <text x="{{ $xStart + ($idx * $xStep) }}" y="154" font-weight="{{ $idx === $chartData['peak_index'] ? '700' : '500' }}"
                                  fill="{{ $idx === $chartData['peak_index'] ? '#00877A' : '#64748B' }}">{{ $ml }}</text>
                        @endforeach
                    </g>
                </svg>
            </div>
        </div>

        {{-- Kanan (lg:col-span-5): Distribusi Pilar Komersialisasi Ringkas --}}
        <div class="lg:col-span-5 rounded-xl border border-slate-200/90 bg-white p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-[14px] font-extrabold text-slate-900">Distribusi Pilar Komersialisasi</h3>
                        <p class="text-[11px] text-slate-500">Kontribusi sumber transaksi aktif PNJ Prime</p>
                    </div>
                    <a href="{{ route('pimpinan.laporan.export-csv') }}"
                       class="text-[11px] font-bold text-[#00877A] hover:underline whitespace-nowrap">Ekspor CSV &rarr;</a>
                </div>

                <div class="space-y-2.5 tabular-nums">
                    @foreach ($analytics['pillars'] as $pillar)
                        <div>
                            <div class="flex items-center justify-between text-[11.5px] gap-2">
                                <span class="font-bold text-slate-800 truncate flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-xs shrink-0" style="background-color: {{ $pillar['color'] }};"></span>
                                    <span class="truncate">{{ $pillar['title'] }}</span>
                                </span>
                                <span class="font-extrabold text-slate-900 shrink-0">
                                    Rp {{ number_format($pillar['amount'], 0, ',', '.') }}
                                    <span class="text-slate-400 font-semibold">({{ number_format($pillar['percent'], 0) }}%)</span>
                                </span>
                            </div>
                            <div class="mt-1 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full" style="width: {{ max($pillar['amount'] > 0 ? 4 : 0, $pillar['percent']) }}%; background-color: {{ $pillar['color'] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11.5px] tabular-nums">
                <span class="font-semibold text-slate-600">Total Nilai Transaksi Aktif</span>
                <span class="font-extrabold text-[#00877A]">Rp {{ number_format($analytics['kpis']['total_contract_value'], 0, ',', '.') }}</span>
            </div>
        </div>
    </section>
</div>
@endsection

@push('modals')
    @include('pimpinan.partials.modal-sk-tarif')
    @include('pimpinan.partials.modal-approval-b2b')
@endpush

@push('scripts')
<script>
    window.PIMPINAN_SK_PAYLOADS = @json($skPayloads);
    window.PIMPINAN_B2B_PAYLOADS = @json($b2bPayloads);

    function switchDisposisiTab(tabName) {
        const isSk = tabName === 'sk_tarif';
        document.getElementById('panelTabSkTarif').classList.toggle('hidden', !isSk);
        document.getElementById('panelTabPreorderB2b').classList.toggle('hidden', isSk);

        const btnSk = document.getElementById('tabBtnSkTarif');
        const btnB2b = document.getElementById('tabBtnPreorderB2b');

        btnSk.className = 'px-3 py-1.5 rounded-md font-bold transition-all flex items-center gap-1.5 ' + (isSk ? 'bg-white text-[#00877A] shadow-xs' : 'text-slate-600 hover:text-slate-900');
        btnB2b.className = 'px-3 py-1.5 rounded-md font-bold transition-all flex items-center gap-1.5 ' + (!isSk ? 'bg-white text-[#00877A] shadow-xs' : 'text-slate-600 hover:text-slate-900');
    }
</script>
@endpush
