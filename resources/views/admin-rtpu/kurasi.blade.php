@extends('admin-rtpu.layouts.app')

@section('title', 'Kurasi Produk')

@section('content')
<div class="space-y-5">
    {{-- Breadcrumb & Header Halaman (Frame 04) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500 mb-1">
                <a href="{{ route('admin.rtpu.dashboard') }}" class="inline-flex items-center gap-1 hover:text-[#00877A]">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Beranda Dashboard</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-[#00877A]">Kurasi Produk</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-[22px] font-extrabold text-slate-900 tracking-tight leading-snug">
                    Kurasi &amp; Validasi Produk Baru
                </h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F0FDFA] border border-[#99F6E4] text-[#00877A] text-[11px] font-bold tabular-nums">
                    {{ $kpis['waiting'] }} Antrean Aktif
                </span>
            </div>
            <p class="text-[13px] text-slate-500 mt-0.5">
                Tinjau kelengkapan spesifikasi, media dokumentasi, dan usulan tarif BLU produk riset dari Admin P3M sebelum ditayangkan di Katalog PNJ Prime.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.rtpu.katalog') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200/90 text-[12.5px] font-semibold text-slate-700 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-all active:scale-95">
                <svg width="15" height="15" class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span>Buka Manajemen Katalog</span>
            </a>
        </div>
    </div>

    {{-- 4 Kartu KPI Ringkas (tabular-nums + hover micro-interaction) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Menunggu Kurasi --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11.5px] font-bold uppercase tracking-wider text-slate-500">Menunggu Kurasi</p>
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/></svg>
                </div>
            </div>
            <div class="mt-3">
                <p class="text-[26px] font-extrabold text-slate-900 leading-none tabular-nums">{{ $kpis['waiting'] }} <span class="text-[14px] font-semibold text-slate-400">Produk</span></p>
                <p class="mt-2 text-[11.5px] font-semibold text-amber-600 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Memerlukan telaah teknis RTPU</span>
                </p>
            </div>
        </div>

        {{-- KPI 2: Perlu Revisi --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11.5px] font-bold uppercase tracking-wider text-slate-500">Perlu Revisi</p>
                <div class="w-9 h-9 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </div>
            </div>
            <div class="mt-3">
                <p class="text-[26px] font-extrabold text-orange-600 leading-none tabular-nums">{{ $kpis['revisi'] }} <span class="text-[14px] font-semibold text-slate-400">Produk</span></p>
                <p class="mt-2 text-[11.5px] font-medium text-slate-500">
                    Catatan revisi dikirim ke Admin P3M
                </p>
            </div>
        </div>

        {{-- KPI 3: Lolos & Tayang --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11.5px] font-bold uppercase tracking-wider text-slate-500">Lolos &amp; Tayang</p>
                <div class="w-9 h-9 rounded-lg bg-[#F0FDFA] text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </div>
            <div class="mt-3">
                <p class="text-[26px] font-extrabold text-[#00877A] leading-none tabular-nums">{{ $kpis['tayang'] }} <span class="text-[14px] font-semibold text-slate-400">Produk</span></p>
                <p class="mt-2 text-[11.5px] font-semibold text-[#00877A]">
                    Aktif di Katalog Publik &amp; Mitra
                </p>
            </div>
        </div>

        {{-- KPI 4: Total Pengajuan Unit --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11.5px] font-bold uppercase tracking-wider text-slate-500">Total Pengajuan Unit</p>
                <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                </div>
            </div>
            <div class="mt-3">
                <p class="text-[26px] font-extrabold text-slate-900 leading-none tabular-nums">{{ $kpis['total_proposals'] }} <span class="text-[14px] font-semibold text-slate-400">Usulan</span></p>
                <p class="mt-2 text-[11.5px] font-medium text-slate-500 tabular-nums">
                    Dari <strong class="text-slate-700">{{ $kpis['units_count'] }}</strong> Unit Pengelola PNJ
                </p>
            </div>
        </div>
    </div>

    {{-- Card Tabel Antrean Kurasi --}}
    <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
        {{-- Toolbar Filter --}}
        <div class="px-5 py-4 border-b border-slate-100 space-y-3">
            <div class="space-y-2.5">
                <div>
                    <h2 class="text-[15px] font-extrabold text-slate-900">Daftar Antrean Kurasi Produk &amp; Fasilitas</h2>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Prioritas antrean menampilkan usulan yang menunggu kurasi RTPU dan revisi terlebih dahulu.</p>
                </div>

                {{-- Pill Status Kurasi (1 baris rapi, bebas wrap janggal di 1366x768) --}}
                <div class="flex flex-wrap items-center gap-1.5 text-[11.5px] tabular-nums">
                    @php
                        $statusPills = [
                            'semua' => ['Semua', $kpis['total_proposals']],
                            'menunggu_kurasi' => ['Menunggu Kurasi', $kpis['waiting']],
                            'menunggu_sk_pimpinan' => ['Menunggu SK Pimpinan', $kpis['waiting_sk'] ?? 0],
                            'revisi' => ['Revisi', $kpis['revisi']],
                            'ditolak' => ['Ditolak', $kpis['ditolak']],
                            'tayang' => ['Lolos & Tayang', $kpis['tayang']],
                        ];
                    @endphp
                    @foreach ($statusPills as $sKey => [$sLabel, $sCount])
                        <a href="{{ route('admin.rtpu.kurasi', array_filter(['status' => $sKey !== 'semua' ? $sKey : null, 'unit_id' => $selectedUnitId, 'order_type' => $orderType !== 'semua' ? $orderType : null, 'q' => $search])) }}"
                           class="px-2.5 py-1.5 rounded-lg font-semibold whitespace-nowrap transition-all active:scale-95 {{ $statusFilter === $sKey ? 'bg-[#00877A] text-white shadow-xs' : 'bg-slate-50 border border-slate-200/80 text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            {{ $sLabel }} ({{ $sCount }})
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Filter Dropdown Unit, Tipe Order & Live Search --}}
            <form method="GET" action="{{ route('admin.rtpu.kurasi') }}" class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100 text-[12px]">
                @if ($statusFilter !== 'semua')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif

                <div class="relative flex-1 min-w-[210px] max-w-xs">
                    <svg width="15" height="15" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input id="localSearchInput" type="text" name="q" value="{{ $search }}" autocomplete="off"
                           placeholder="Cari kode, nama produk, atau unit..."
                           class="w-full pl-9 pr-3 py-1.5 text-[12px] bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                </div>

                <select name="unit_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 font-semibold focus:outline-none focus:border-[#00877A]">
                    <option value="">Semua Unit Pengelola</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}" {{ (string) $selectedUnitId === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>

                <select name="order_type" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 font-semibold focus:outline-none focus:border-[#00877A]">
                    <option value="semua" {{ $orderType === 'semua' ? 'selected' : '' }}>Semua Tipe Order</option>
                    <option value="ready_stock" {{ $orderType === 'ready_stock' ? 'selected' : '' }}>Ready Stock (/ Unit)</option>
                    <option value="pre_order" {{ $orderType === 'pre_order' ? 'selected' : '' }}>Pre-Order (/ Unit)</option>
                    <option value="lab_reservation" {{ $orderType === 'lab_reservation' ? 'selected' : '' }}>Fasilitas Lab (/ Jam)</option>
                </select>

                @if ($statusFilter !== 'semua' || $selectedUnitId || $orderType !== 'semua' || $search !== '')
                    <a href="{{ route('admin.rtpu.kurasi') }}" class="px-3 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 font-semibold transition-colors">
                        Reset Filter
                    </a>
                @endif
            </form>
        </div>

        {{-- Live Search Banner --}}
        <div id="liveSearchBanner" class="hidden px-5 py-2 bg-slate-50 border-b border-slate-200/70 flex items-center justify-between text-[12px] text-slate-600">
            <span>Menampilkan <strong id="liveSearchCount" class="text-slate-900 tabular-nums">0</strong> hasil untuk "<strong id="liveSearchQuery" class="text-slate-900"></strong>"</span>
            <button type="button" onclick="clearGlobalSearch()" class="text-[11.5px] font-semibold text-[#00877A] hover:underline">Reset Pencarian</button>
        </div>

        {{-- Tabel Antrean Kurasi (Compact & Bebas Horizontal Scroll di 1366px) --}}
        <div class="overflow-x-auto lg:overflow-x-visible">
            <table class="w-full lg:table-fixed text-[12px] border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[10.5px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="lg:w-[27%] px-4 py-3 text-left">PRODUK &amp; KODE</th>
                        <th class="lg:w-[16%] px-3 py-3 text-left">UNIT PENGELOLA</th>
                        <th class="lg:w-[16%] px-3 py-3 text-left">TIPE &amp; TARIF USULAN</th>
                        <th class="lg:w-[14%] px-3 py-3 text-left">STATUS KURASI</th>
                        <th class="lg:w-[27%] px-4 py-3 text-right">AKSI KEPUTUSAN</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $prod)
                        @php
                            $payload = $productPayloads[$prod->id];
                            $isLab = $prod->order_type === 'lab_reservation';
                            $rateUnit = $isLab ? '/ Jam' : '/ Unit';
                            $typeBadge = match ($prod->order_type) {
                                'ready_stock' => ['Ready Stock', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'pre_order' => ['Pre-Order', 'bg-sky-50 text-sky-700 border-sky-200'],
                                'lab_reservation' => ['Fasilitas Lab', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                                default => [$prod->order_type, 'bg-slate-100 text-slate-700 border-slate-200'],
                            };
                            $statusBadge = match ($prod->status) {
                                'menunggu_kurasi_rtpu' => ['Menunggu Kurasi', 'bg-amber-50 text-amber-700 border-amber-200', 'bg-amber-500'],
                                'menunggu_sk_pimpinan' => ['Menunggu SK Pimpinan', 'bg-sky-50 text-sky-700 border-sky-200', 'bg-sky-500'],
                                'revisi' => ['Perlu Revisi (P3M)', 'bg-orange-50 text-orange-700 border-orange-200', 'bg-orange-500'],
                                'tayang' => ['Lolos & Tayang', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500'],
                                'ditolak' => ['Ditolak', 'bg-rose-50 text-rose-700 border-rose-200', 'bg-rose-500'],
                                'draft' => ['Arsip / Nonaktif', 'bg-slate-100 text-slate-600 border-slate-200', 'bg-slate-400'],
                                default => [$prod->status, 'bg-slate-100 text-slate-600 border-slate-200', 'bg-slate-400'],
                            };
                            $searchBlob = strtolower(implode(' ', [
                                $prod->code,
                                $prod->name,
                                $prod->unit?->name ?? '',
                                $prod->category?->name ?? '',
                                $prod->subCategory?->name ?? '',
                                $typeBadge[0],
                                $statusBadge[0],
                            ]));
                        @endphp
                        <tr data-searchable="true" data-search-text="{{ $searchBlob }}" class="hover:bg-slate-50/70 transition-colors">
                            {{-- Kolom 1: Thumbnail + Kode & Nama Produk --}}
                            <td class="px-4 py-3 align-middle">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-12 h-10 rounded-lg overflow-hidden bg-slate-100 border border-slate-200 shrink-0 flex items-center justify-center">
                                        @if ($prod->resolved_image_url)
                                            <img src="{{ $prod->resolved_image_url }}" alt="{{ $prod->name }}" class="w-full h-full object-cover">
                                        @else
                                            <svg width="18" height="18" class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 leading-snug line-clamp-2 break-words">{{ $prod->name }}</p>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[10.5px] text-slate-500 tabular-nums">
                                            <span class="font-mono font-bold text-[#00877A]">{{ $prod->code }}</span>
                                            <span>&bull;</span>
                                            <span class="truncate">{{ $prod->category?->name ?? '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Kolom 2: Unit Pengelola --}}
                            <td class="px-3 py-3 align-middle">
                                <p class="font-semibold text-slate-800 leading-snug break-words">{{ $prod->unit?->name ?? '-' }}</p>
                                <p class="text-[10.5px] text-slate-400 mt-0.5 truncate">Pengusul: {{ $prod->submitter?->name ?? 'Admin P3M' }}</p>
                            </td>

                            {{-- Kolom 3: Tipe & Tarif Usulan --}}
                            <td class="px-3 py-3 align-middle tabular-nums">
                                <span class="inline-flex px-2 py-0.5 rounded border text-[10px] font-bold {{ $typeBadge[1] }}">{{ $typeBadge[0] }}</span>
                                <p class="font-extrabold text-slate-900 mt-1 leading-tight">
                                    Rp {{ number_format((float) $prod->price_b2c, 0, ',', '.') }}
                                    <span class="text-[10.5px] font-semibold text-slate-500">{{ $rateUnit }}</span>
                                </p>
                                <p class="text-[10px] text-slate-400">HPP: Rp {{ number_format((float) $prod->hpp, 0, ',', '.') }}</p>
                            </td>

                            {{-- Kolom 4: Status Badge --}}
                            <td class="px-3 py-3 align-middle">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[10.5px] font-bold leading-tight {{ $statusBadge[1] }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $statusBadge[2] }}"></span>
                                    <span>{{ $statusBadge[0] }}</span>
                                </span>
                                <p class="text-[10px] text-slate-400 mt-1 tabular-nums">{{ optional($prod->updated_at)->translatedFormat('d M Y') }}</p>
                            </td>

                            {{-- Kolom 5: Aksi Keputusan --}}
                            <td class="px-4 py-3 align-middle text-right">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <button type="button" onclick='openKurasiPreviewModal(@json($payload))'
                                            title="Pratinjau Detail Produk"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition-all active:scale-95">
                                        <svg width="13" height="13" class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <span>Pratinjau</span>
                                    </button>

                                    @if (! in_array($prod->status, ['tayang', 'menunggu_sk_pimpinan'], true))
                                        <button type="button" onclick='openKurasiApproveModal(@json($payload))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[11px] font-bold shadow-xs transition-all active:scale-95">
                                            <svg width="13" height="13" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                            <span>Teruskan ke Pimpinan</span>
                                        </button>
                                    @endif

                                    @if ($prod->status !== 'tayang')
                                        <button type="button" onclick='openKurasiRejectModal(@json($payload))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold shadow-xs transition-all active:scale-95">
                                            <svg width="13" height="13" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                                            <span>Revisi</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-[13.5px] font-bold text-slate-800">Tidak ada produk pada filter kurasi ini</p>
                                <p class="text-[12px] text-slate-500 mt-1">Ubah filter status, unit pengelola, atau kata kunci pencarian.</p>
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
            <span>Menampilkan <strong class="text-slate-800">{{ $products->count() }}</strong> dari <strong class="text-slate-800">{{ $products->total() }}</strong> pengajuan produk</span>
            <div>{{ $products->links() }}</div>
        </div>
    </div>

    {{-- Banner Standar Kurasi BLU PNJ --}}
    <div class="rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-white border border-[#99F6E4] text-[#00877A] flex items-center justify-center shrink-0 mt-0.5">
                <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
            </div>
            <div>
                <p class="text-[12.5px] font-extrabold text-slate-900">Standar Kurasi Produk BLU Politeknik Negeri Jakarta</p>
                <p class="text-[11.5px] text-slate-600 mt-0.5">
                    Setiap produk riset &amp; fasilitas lab yang lolos kurasi teknis RTPU akan diteruskan ke Pimpinan RTPU untuk pengesahan SK Tarif sebelum ditayangkan di Katalog Publik &amp; Portal Mitra B2B dengan skema pembayaran <strong>100% Lunas</strong>.
                </p>
            </div>
        </div>
        <button type="button" onclick="openGuideModal()" class="text-[12px] font-bold text-[#00877A] hover:text-[#006E63] whitespace-nowrap">
            Pedoman Standar Kurasi &rarr;
        </button>
    </div>
</div>

@include('admin-rtpu.partials.kurasi-modals')
@endsection

@push('scripts')
<script>
    let currentKurasiProduct = null;

    function openKurasiPreviewModal(data) {
        currentKurasiProduct = data;
        document.getElementById('kpCode').textContent = data.code;
        document.getElementById('kpName').textContent = data.name;
        document.getElementById('kpUnit').textContent = data.unit_name;
        document.getElementById('kpCategory').textContent = data.category_name + ' • ' + data.sub_category_name;
        document.getElementById('kpOrderType').textContent = data.estimasi_label;
        document.getElementById('kpStockSubmitter').textContent = data.stock + ' ' + data.stock_unit + ' • ' + data.submitter_name;
        document.getElementById('kpPriceB2c').textContent = formatIdr(data.price_b2c);
        document.getElementById('kpPriceB2b').textContent = formatIdr(data.price_b2b);
        document.getElementById('kpHpp').textContent = formatIdr(data.hpp);
        document.getElementById('kpRateUnit').textContent = data.rate_unit;
        document.getElementById('kpTrlBadge').textContent = data.order_type_label;
        document.getElementById('kpDescription').textContent = data.description;
        document.getElementById('kpNotes').textContent = data.curation_notes;
        document.getElementById('kpUpdatedAt').textContent = data.updated_at_label;

        const imgEl = document.getElementById('kpImage');
        const fallbackEl = document.getElementById('kpImageFallback');
        if (data.image_url) {
            imgEl.src = data.image_url;
            imgEl.classList.remove('hidden');
            fallbackEl.classList.add('hidden');
        } else {
            imgEl.classList.add('hidden');
            fallbackEl.classList.remove('hidden');
        }

        const vidUrl = data.video_url || data.watch_video_url;
        document.getElementById('kpVideoText').textContent = vidUrl;
        document.getElementById('kpVideoLink').href = data.watch_video_url;

        const pill = document.getElementById('kpShowPricePill');
        if (data.show_price) {
            pill.textContent = 'Harga Tampil Publik';
            pill.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold border bg-white text-[#00877A] border-[#99F6E4]';
        } else {
            pill.textContent = 'Harga Tersembunyi';
            pill.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold border bg-amber-50 text-amber-700 border-amber-200';
        }

        const statusToneMap = {
            emerald: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            amber: 'bg-amber-50 text-amber-700 border-amber-200',
            sky: 'bg-sky-50 text-sky-700 border-sky-200',
            orange: 'bg-orange-50 text-orange-700 border-orange-200',
            rose: 'bg-rose-50 text-rose-700 border-rose-200',
            slate: 'bg-slate-100 text-slate-700 border-slate-200',
        };
        const stBadge = document.getElementById('kpStatusBadge');
        stBadge.textContent = data.status_label;
        stBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border ' + (statusToneMap[data.status_tone] || statusToneMap.slate);

        const approveBtn = document.getElementById('kpOpenApproveBtn');
        const rejectBtn = document.getElementById('kpOpenRejectBtn');
        const canForward = data.status !== 'tayang' && data.status !== 'menunggu_sk_pimpinan';
        const canRevise = data.status !== 'tayang';
        approveBtn.classList.toggle('hidden', !canForward);
        rejectBtn.classList.toggle('hidden', !canRevise);

        approveBtn.onclick = function () {
            closeModal('modalKurasiPreview');
            openKurasiApproveModal(data);
        };
        rejectBtn.onclick = function () {
            closeModal('modalKurasiPreview');
            openKurasiRejectModal(data);
        };

        document.getElementById('modalKurasiPreview').classList.remove('hidden');
    }

    function openKurasiApproveModal(data) {
        currentKurasiProduct = data;
        document.getElementById('kurasiApproveForm').action = data.approve_url;
        document.getElementById('kaCode').textContent = data.code;
        document.getElementById('kaName').textContent = data.name;
        document.getElementById('kaUnit').textContent = data.unit_name + ' • ' + data.order_type_label;
        document.getElementById('kaPrice').textContent = formatIdr(data.price_b2c) + ' ' + data.rate_unit;
        document.getElementById('kaShowPrice').checked = Boolean(data.show_price);
        document.getElementById('kaNotes').value = '';
        document.getElementById('modalKurasiApprove').classList.remove('hidden');
    }

    function openKurasiRejectModal(data) {
        currentKurasiProduct = data;
        document.getElementById('kurasiRejectForm').action = data.reject_url;
        document.getElementById('krCode').textContent = data.code;
        document.getElementById('krName').textContent = data.name;
        document.getElementById('krUnit').textContent = data.unit_name + ' • ' + data.order_type_label;
        document.getElementById('krNotes').value = '';
        document.getElementById('krError').classList.add('hidden');
        const defaultRadio = document.querySelector('#kurasiRejectForm input[name="decision"][value="revisi"]');
        if (defaultRadio) defaultRadio.checked = true;
        syncKurasiRejectTone();
        document.getElementById('modalKurasiReject').classList.remove('hidden');
        setTimeout(() => document.getElementById('krNotes')?.focus(), 80);
    }

    function syncKurasiRejectTone() {
        const selected = document.querySelector('#kurasiRejectForm input[name="decision"]:checked')?.value || 'revisi';
        const card = document.getElementById('krCard');
        const iconBox = document.getElementById('krIconBox');
        const submitBtn = document.getElementById('krSubmitBtn');
        if (selected === 'ditolak') {
            card.className = 'bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-rose-600 w-full max-w-[520px] overflow-hidden';
            iconBox.className = 'w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0';
            submitBtn.className = 'inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95';
            submitBtn.textContent = 'Tolak Pengajuan Produk';
        } else {
            card.className = 'bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-amber-500 w-full max-w-[520px] overflow-hidden';
            iconBox.className = 'w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0';
            submitBtn.className = 'inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95';
            submitBtn.textContent = 'Kirim Catatan Revisi ke P3M';
        }
    }

    document.getElementById('kurasiRejectForm')?.addEventListener('submit', function (e) {
        const txt = (document.getElementById('krNotes').value || '').trim();
        if (txt.length < 10) {
            e.preventDefault();
            document.getElementById('krError').classList.remove('hidden');
            document.getElementById('krNotes').focus();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            ['modalKurasiPreview', 'modalKurasiApprove', 'modalKurasiReject'].forEach(closeModal);
        }
    });
</script>
@endpush
