@extends('admin-rtpu.layouts.app')

@section('title', 'Manajemen Katalog Produk')

@section('content')
<div class="space-y-5">
    {{-- Breadcrumb & Header Halaman (Frame 05) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500 mb-1">
                <a href="{{ route('admin.rtpu.dashboard') }}" class="inline-flex items-center gap-1 hover:text-[#00877A]">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Dashboard</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-[#00877A]">Manajemen Katalog</span>
            </nav>
            <h1 class="text-[22px] font-extrabold text-slate-900 tracking-tight leading-snug">
                Manajemen Katalog Produk
            </h1>
            <p class="text-[13px] text-slate-500 mt-0.5">
                Kelola daftar produk riset, layanan pengujian, fasilitas lab, visibilitas harga publik, dan status tayang katalog PNJ Prime.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <form method="GET" action="{{ route('admin.rtpu.katalog') }}" class="relative min-w-[230px]">
                @if ($activeTab !== 'semua') <input type="hidden" name="tab" value="{{ $activeTab }}"> @endif
                @if ($selectedUnitId) <input type="hidden" name="unit_id" value="{{ $selectedUnitId }}"> @endif
                @if ($selectedCategoryId) <input type="hidden" name="category_id" value="{{ $selectedCategoryId }}"> @endif
                <svg width="15" height="15" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input id="localSearchInput" type="text" name="q" value="{{ $search }}" autocomplete="off"
                       placeholder="Cari nama produk atau layanan..."
                       class="w-full pl-9 pr-3 py-2 text-[12.5px] bg-white border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </form>

            <button type="button" onclick="openKatalogCreateModal()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95">
                <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Tambah Produk Baru</span>
            </button>
        </div>
    </div>

    {{-- 4 KPI Ringkas (tabular-nums + hover micro-interaction) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Total Produk & Fasilitas --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[12px] font-semibold text-slate-500">Total Produk &amp; Fasilitas</p>
                <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
            </div>
            <div class="mt-3 flex items-end justify-between">
                <p class="text-[28px] font-extrabold text-slate-900 leading-none tabular-nums">{{ $kpis['total'] }}</p>
                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10.5px] font-bold">Semua Katalog</span>
            </div>
        </div>

        {{-- KPI 2: Aktif / Tayang di Katalog --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[12px] font-semibold text-slate-500">Aktif / Tayang di Katalog</p>
                <div class="w-9 h-9 rounded-lg bg-[#F0FDFA] text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </div>
            <div class="mt-3 flex items-end justify-between">
                <p class="text-[28px] font-extrabold text-[#00877A] leading-none tabular-nums">{{ $kpis['active'] }}</p>
                <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-bold">Aktif (Tayang)</span>
            </div>
        </div>

        {{-- KPI 3: Menunggu Kurasi --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[12px] font-semibold text-slate-500">Menunggu Kurasi</p>
                <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
            </div>
            <div class="mt-3 flex items-end justify-between">
                <p class="text-[28px] font-extrabold text-slate-900 leading-none tabular-nums">{{ $kpis['curation'] }}</p>
                <a href="{{ route('admin.rtpu.kurasi') }}" class="px-2 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 hover:bg-sky-100 text-[10.5px] font-bold transition-colors">Tinjau Kurasi &rarr;</a>
            </div>
        </div>

        {{-- KPI 4: Arsip / Nonaktif --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[12px] font-semibold text-slate-500">Arsip / Nonaktif</p>
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
                </div>
            </div>
            <div class="mt-3 flex items-end justify-between">
                <p class="text-[28px] font-extrabold text-slate-900 leading-none tabular-nums">{{ $kpis['archive'] }}</p>
                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-700 text-[10.5px] font-bold">Nonaktif / Arsip</span>
            </div>
        </div>
    </div>

    {{-- Toast Feedback Toggle Harga Cepat --}}
    <div id="priceToggleToast" class="hidden fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-[12px] font-semibold shadow-xl flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-[#00A88F]"></span>
        <span id="priceToggleToastMsg">-</span>
    </div>

    {{-- Card Tabel Daftar Produk & Fasilitas --}}
    <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-visible">
        {{-- Tab Sub-View + Filter Unit & Kategori (Rapi di 1366x768 tanpa wrap janggal) --}}
        <div class="px-5 py-3.5 border-b border-slate-100 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div class="flex flex-wrap items-center gap-1.5 text-[11.5px] tabular-nums">
                    @php
                        $tabs = [
                            'semua' => ['Semua Produk', $tabCounts['semua']],
                            'barang' => ['Produk Riset (Barang)', $tabCounts['barang']],
                            'lab' => ['Fasilitas Lab', $tabCounts['lab']],
                            'arsip' => ['Arsip / Nonaktif', $tabCounts['arsip']],
                        ];
                    @endphp
                    @foreach ($tabs as $tKey => [$tLabel, $tCount])
                        <a href="{{ route('admin.rtpu.katalog', array_filter(['tab' => $tKey !== 'semua' ? $tKey : null, 'unit_id' => $selectedUnitId, 'category_id' => $selectedCategoryId, 'q' => $search])) }}"
                           class="px-2.5 py-1.5 rounded-lg font-semibold whitespace-nowrap transition-all active:scale-95 {{ $activeTab === $tKey ? 'bg-[#00877A] text-white shadow-xs' : 'bg-slate-50 border border-slate-200/80 text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            {{ $tLabel }} <span class="opacity-80">({{ $tCount }})</span>
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.rtpu.katalog') }}" class="flex flex-wrap items-center gap-2 text-[11.5px]">
                    @if ($activeTab !== 'semua') <input type="hidden" name="tab" value="{{ $activeTab }}"> @endif
                    @if ($search !== '') <input type="hidden" name="q" value="{{ $search }}"> @endif

                    <select name="unit_id" onchange="this.form.submit()"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 font-semibold focus:outline-none focus:border-[#00877A]">
                        <option value="">Semua Unit Pengelola</option>
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}" {{ (string) $selectedUnitId === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>

                    <select name="category_id" onchange="this.form.submit()"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 font-semibold focus:outline-none focus:border-[#00877A]">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) $selectedCategoryId === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    @if ($activeTab !== 'semua' || $selectedUnitId || $selectedCategoryId || $search !== '')
                        <a href="{{ route('admin.rtpu.katalog') }}" class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 font-semibold whitespace-nowrap">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        {{-- Live Search Banner --}}
        <div id="liveSearchBanner" class="hidden px-5 py-2 bg-slate-50 border-b border-slate-200/70 flex items-center justify-between text-[12px] text-slate-600">
            <span>Menampilkan <strong id="liveSearchCount" class="text-slate-900 tabular-nums">0</strong> hasil untuk "<strong id="liveSearchQuery" class="text-slate-900"></strong>"</span>
            <button type="button" onclick="clearGlobalSearch()" class="text-[11.5px] font-semibold text-[#00877A] hover:underline">Reset Pencarian</button>
        </div>

        {{-- Tabel Daftar Produk & Fasilitas (Compact & Tanpa Horizontal Scroll di 1366px) --}}
        <div class="overflow-x-auto lg:overflow-x-visible">
            <table class="w-full lg:table-fixed text-[12px] border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[10.5px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="lg:w-[27%] px-4 py-3 text-left">GAMBAR &amp; NAMA PRODUK</th>
                        <th class="lg:w-[16%] px-2.5 py-3 text-left">UNIT &amp; KATEGORI</th>
                        <th class="lg:w-[11%] px-2.5 py-3 text-left">TIPE ORDER</th>
                        <th class="lg:w-[14%] px-2.5 py-3 text-left">TARIF RESMI BLU</th>
                        <th class="lg:w-[7%] px-2 py-3 text-center">KUOTA</th>
                        <th class="lg:w-[8%] px-2 py-3 text-center">HARGA PUBLIK</th>
                        <th class="lg:w-[9%] px-2 py-3 text-left">STATUS</th>
                        <th class="lg:w-[8%] px-3 py-3 text-right">AKSI</th>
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
                                'tayang' => ['Aktif', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500'],
                                'menunggu_kurasi_rtpu' => ['Kurasi', 'bg-amber-50 text-amber-700 border-amber-200', 'bg-amber-500'],
                                'menunggu_sk_pimpinan' => ['Review SK', 'bg-sky-50 text-sky-700 border-sky-200', 'bg-sky-500'],
                                'revisi' => ['Revisi', 'bg-orange-50 text-orange-700 border-orange-200', 'bg-orange-500'],
                                'draft' => ['Arsip', 'bg-slate-100 text-slate-600 border-slate-200', 'bg-slate-400'],
                                'ditolak' => ['Ditolak', 'bg-rose-50 text-rose-700 border-rose-200', 'bg-rose-500'],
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
                            {{-- Gambar & Nama Produk --}}
                            <td class="px-4 py-3 align-middle">
                                <div class="flex items-center gap-3 min-w-0">
                                    <button type="button" onclick='openKatalogDetailModal(@json($payload))'
                                            class="relative w-12 h-11 rounded-lg overflow-hidden bg-slate-100 border border-slate-200 shrink-0 flex items-center justify-center group">
                                        @if ($prod->resolved_image_url)
                                            <img src="{{ $prod->resolved_image_url }}" alt="{{ $prod->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                        @else
                                            <svg width="18" height="18" class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        @endif
                                    </button>
                                    <div class="min-w-0">
                                        <button type="button" onclick='openKatalogDetailModal(@json($payload))'
                                                class="text-left font-bold text-slate-900 hover:text-[#00877A] leading-snug line-clamp-2 break-words transition-colors">
                                            {{ $prod->name }}
                                        </button>
                                        <p class="font-mono text-[10.5px] font-bold text-slate-400 mt-0.5 tabular-nums truncate">{{ $prod->code }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- Unit & Kategori --}}
                            <td class="px-2.5 py-3 align-middle">
                                <p class="font-semibold text-slate-800 leading-snug line-clamp-1">{{ $prod->unit?->name ?? '-' }}</p>
                                <p class="text-[10.5px] text-slate-500 mt-0.5 line-clamp-1">{{ $prod->category?->name ?? '-' }} &bull; {{ $prod->subCategory?->name ?? '-' }}</p>
                            </td>

                            {{-- Tipe Order --}}
                            <td class="px-2.5 py-3 align-middle">
                                <span class="inline-flex px-2 py-0.5 rounded border text-[10px] font-bold whitespace-nowrap {{ $typeBadge[1] }}">
                                    {{ $typeBadge[0] }}
                                </span>
                            </td>

                            {{-- Tarif Resmi BLU --}}
                            <td class="px-2.5 py-3 align-middle tabular-nums">
                                <p class="font-extrabold text-slate-900 leading-tight">
                                    Rp {{ number_format((float) $prod->price_b2c, 0, ',', '.') }}
                                </p>
                                <p class="text-[10.5px] font-semibold text-slate-500 mt-0.5">{{ $rateUnit }}</p>
                            </td>

                            {{-- Stok / Kuota --}}
                            <td class="px-2 py-3 align-middle text-center tabular-nums">
                                <span class="font-extrabold text-slate-800">{{ $prod->stock }}</span>
                                <span class="block text-[9.5px] text-slate-400">{{ $isLab ? 'Slot' : 'Unit' }}</span>
                            </td>

                            {{-- Toggle Cepat Visibilitas Harga (show_price) --}}
                            <td class="px-2 py-3 align-middle text-center">
                                <button type="button"
                                        data-product-id="{{ $prod->id }}"
                                        data-toggle-url="{{ route('admin.rtpu.katalog.toggle-price', $prod) }}"
                                        data-show-price="{{ $prod->show_price ? '1' : '0' }}"
                                        onclick="quickToggleShowPrice(this)"
                                        title="{{ $prod->show_price ? 'Harga Tampil di Katalog Publik (Klik untuk sembunyikan)' : 'Harga Tersembunyi (Klik untuk tampilkan)' }}"
                                        class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none active:scale-95 {{ $prod->show_price ? 'bg-[#00877A]' : 'bg-slate-300' }}">
                                    <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 {{ $prod->show_price ? 'translate-x-4' : 'translate-x-0' }}"></span>
                                </button>
                            </td>

                            {{-- Status --}}
                            <td class="px-2 py-3 align-middle">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-bold whitespace-nowrap {{ $statusBadge[1] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge[2] }}"></span>
                                    <span>{{ $statusBadge[0] }}</span>
                                </span>
                            </td>

                            {{-- Aksi: Detail (05a), Edit (05b), Dropdown (05c) --}}
                            <td class="px-3 py-3 align-middle text-right">
                                <div class="inline-flex items-center justify-end gap-0.5 relative">
                                    <button type="button" onclick='openKatalogDetailModal(@json($payload))'
                                            title="Detail Produk / Fasilitas"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00877A] hover:bg-[#F0FDFA] transition-colors active:scale-95">
                                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                    <button type="button" onclick='openKatalogEditModal(@json($payload))'
                                            title="Edit Produk / Fasilitas"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors active:scale-95">
                                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <div class="relative katalog-action-menu-wrap">
                                        <button type="button" onclick="toggleKatalogActionMenu(this)"
                                                title="Menu Aksi Lainnya"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-[#00877A] hover:bg-slate-100 transition-colors active:scale-95">
                                            <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                        </button>

                                        {{-- Dropdown Menu Aksi (Frame 05c) --}}
                                        <div class="katalog-action-dropdown hidden absolute right-0 mt-1 w-52 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 z-40 text-left text-[12px]">
                                            <button type="button" onclick='closeAllKatalogMenus(); openKatalogUsageModal(@json($payload))'
                                                    class="w-full px-3.5 py-2 text-slate-700 hover:bg-slate-50 font-semibold flex items-center gap-2.5 transition-colors">
                                                <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                                <span>Lihat Riwayat Pemakaian</span>
                                            </button>

                                            <button type="button" onclick='closeAllKatalogMenus(); openKatalogToggleStatusModal(@json($payload))'
                                                    class="w-full px-3.5 py-2 text-slate-700 hover:bg-amber-50/70 font-semibold flex items-center gap-2.5 transition-colors">
                                                <svg width="14" height="14" class="w-3.5 h-3.5 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="10" y1="15" x2="10" y2="9"/><line x1="14" y1="15" x2="14" y2="9"/></svg>
                                                <span>{{ $prod->status === 'tayang' ? 'Nonaktifkan Sementara' : 'Aktifkan Produk' }}</span>
                                            </button>

                                            <div class="border-t border-slate-100 my-1"></div>

                                            <button type="button" onclick='closeAllKatalogMenus(); openKatalogDeleteModal(@json($payload))'
                                                    class="w-full px-3.5 py-2 text-rose-600 hover:bg-rose-50 font-bold flex items-center gap-2.5 transition-colors">
                                                <svg width="14" height="14" class="w-3.5 h-3.5 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                                <span>Hapus Produk</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <p class="text-[13.5px] font-bold text-slate-800">Belum ada produk pada filter katalog ini</p>
                                <p class="text-[12px] text-slate-500 mt-1">Klik "+ Tambah Produk Baru" atau reset filter untuk melihat seluruh katalog.</p>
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
            <span>Menampilkan <strong class="text-slate-800">{{ $products->count() }}</strong> dari <strong class="text-slate-800">{{ $products->total() }}</strong> produk &amp; fasilitas</span>
            <div>{{ $products->links() }}</div>
        </div>
    </div>
</div>

@include('admin-rtpu.partials.katalog-modals')
@endsection

@push('scripts')
<script>
    const KATALOG_STORE_URL = @json(route('admin.rtpu.katalog.store'));
    const KATALOG_SUGGESTED_CODE = @json($suggestedCode);
    const KATALOG_PAYLOADS = @json($productPayloads);

    function closeAllKatalogMenus() {
        document.querySelectorAll('.katalog-action-dropdown').forEach(el => el.classList.add('hidden'));
    }

    function toggleKatalogActionMenu(btn) {
        const dropdown = btn.parentElement.querySelector('.katalog-action-dropdown');
        const wasHidden = dropdown.classList.contains('hidden');
        closeAllKatalogMenus();
        if (wasHidden) {
            dropdown.classList.remove('hidden');
        }
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.katalog-action-menu-wrap')) {
            closeAllKatalogMenus();
        }
    });

    function showPriceToast(msg) {
        const toast = document.getElementById('priceToggleToast');
        const txt = document.getElementById('priceToggleToastMsg');
        txt.textContent = msg;
        toast.classList.remove('hidden');
        clearTimeout(window.__priceToastTimer);
        window.__priceToastTimer = setTimeout(() => toast.classList.add('hidden'), 2800);
    }

    async function quickToggleShowPrice(btn) {
        const url = btn.getAttribute('data-toggle-url');
        const prodId = btn.getAttribute('data-product-id');
        const current = btn.getAttribute('data-show-price') === '1';
        const nextVal = !current;
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        btn.disabled = true;
        try {
            const res = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ show_price: nextVal ? 1 : 0 }),
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                const isOn = Boolean(data.show_price);
                btn.setAttribute('data-show-price', isOn ? '1' : '0');
                btn.classList.toggle('bg-[#00877A]', isOn);
                btn.classList.toggle('bg-slate-300', !isOn);
                const knob = btn.querySelector('span');
                if (knob) {
                    knob.classList.toggle('translate-x-4', isOn);
                    knob.classList.toggle('translate-x-0', !isOn);
                }
                if (KATALOG_PAYLOADS[prodId]) {
                    KATALOG_PAYLOADS[prodId].show_price = isOn;
                }
                showPriceToast(data.message || 'Visibilitas harga diperbarui.');
            } else {
                showPriceToast('Gagal memperbarui visibilitas harga.');
            }
        } catch (err) {
            showPriceToast('Terjadi kesalahan jaringan saat memperbarui harga.');
        } finally {
            btn.disabled = false;
        }
    }

    /* =====================================================================
       MODAL 05a: DETAIL PRODUK / FASILITAS
       ===================================================================== */
    function openKatalogDetailModal(rawData) {
        const data = KATALOG_PAYLOADS[rawData.id] || rawData;
        document.getElementById('kdCode').textContent = data.code;
        document.getElementById('kdName').textContent = data.name;
        document.getElementById('kdCaption').textContent = data.name;
        document.getElementById('kdUnit').textContent = data.unit_name;
        document.getElementById('kdCategory').textContent = data.category_name + ' • ' + data.sub_category_name;
        document.getElementById('kdEstimasi').textContent = data.estimasi_label;
        document.getElementById('kdQuotaPic').textContent = data.stock + ' ' + data.stock_unit + ' • ' + data.submitter_name;
        document.getElementById('kdPrice').textContent = formatIdr(data.price_b2c);
        document.getElementById('kdRateUnit').textContent = data.rate_unit;
        document.getElementById('kdPriceB2b').textContent = formatIdr(data.price_b2b);
        document.getElementById('kdTypeTrlPill').textContent = data.order_type_label + ' • BLU';
        document.getElementById('kdDescription').textContent = data.description;
        document.getElementById('kdNotes').textContent = data.curation_notes;
        document.getElementById('kdUpdatedAt').textContent = data.updated_at_label;
        document.getElementById('kdPosterName').textContent = 'Poster_' + data.code + '.pdf';

        const img = document.getElementById('kdImage');
        const fb = document.getElementById('kdImageFallback');
        const galImg = document.getElementById('kdGalleryThumb');
        const galFb = document.getElementById('kdGalleryFallback');
        if (data.image_url) {
            img.src = data.image_url;
            img.classList.remove('hidden');
            fb.classList.add('hidden');
            galImg.src = data.image_url;
            galImg.classList.remove('hidden');
            galFb.classList.add('hidden');
        } else {
            img.classList.add('hidden');
            fb.classList.remove('hidden');
            galImg.classList.add('hidden');
            galFb.classList.remove('hidden');
        }

        document.getElementById('kdVideoText').textContent = data.video_url || data.watch_video_url;
        document.getElementById('kdVideoLink').href = data.watch_video_url;

        const pricePill = document.getElementById('kdShowPricePill');
        if (data.show_price) {
            pricePill.textContent = 'Harga Tampil Publik';
            pricePill.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold border bg-white text-[#00877A] border-[#99F6E4]';
        } else {
            pricePill.textContent = 'Harga Tersembunyi';
            pricePill.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold border bg-amber-50 text-amber-700 border-amber-200';
        }

        const toneMap = {
            emerald: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            amber: 'bg-amber-50 text-amber-700 border-amber-200',
            sky: 'bg-sky-50 text-sky-700 border-sky-200',
            orange: 'bg-orange-50 text-orange-700 border-orange-200',
            rose: 'bg-rose-50 text-rose-700 border-rose-200',
            slate: 'bg-slate-100 text-slate-700 border-slate-200',
        };
        const stBadge = document.getElementById('kdStatusBadge');
        stBadge.textContent = data.status_label;
        stBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border ' + (toneMap[data.status_tone] || toneMap.slate);

        document.getElementById('kdEditBtn').onclick = function () {
            closeModal('modalKatalogDetail');
            openKatalogEditModal(data);
        };

        document.getElementById('modalKatalogDetail').classList.remove('hidden');
    }

    /* =====================================================================
       MODAL 05g (TAMBAH) & 05b (EDIT PRODUK / FASILITAS)
       ===================================================================== */
    function syncKatalogSubCategories(selectedSubId) {
        const catId = document.getElementById('kfCategoryId').value;
        const subSelect = document.getElementById('kfSubCategoryId');
        let firstVisible = null;
        let currentStillValid = false;

        Array.from(subSelect.options).forEach(opt => {
            if (!opt.value) return;
            const match = !catId || opt.getAttribute('data-category-id') === String(catId);
            opt.hidden = !match;
            opt.disabled = !match;
            if (match) {
                if (!firstVisible) firstVisible = opt.value;
                if (selectedSubId && String(opt.value) === String(selectedSubId)) {
                    currentStillValid = true;
                }
            }
        });

        if (selectedSubId && currentStillValid) {
            subSelect.value = String(selectedSubId);
        } else if (firstVisible) {
            subSelect.value = firstVisible;
        } else {
            subSelect.value = '';
        }
    }

    function syncRateUnitBadge() {
        const type = document.querySelector('#katalogProductForm input[name="order_type"]:checked')?.value || 'ready_stock';
        document.getElementById('kfRateUnitDisplay').value = type === 'lab_reservation' ? '/ Jam' : '/ Unit';
    }

    function previewKatalogThumb(input) {
        const file = input.files && input.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById('kfImgPreview');
            img.src = e.target.result;
            img.classList.remove('hidden');
            document.getElementById('kfImgPlaceholder').classList.add('hidden');
            document.getElementById('kfImgFilename').textContent = file.name;
        };
        reader.readAsDataURL(file);
    }

    function openKatalogCreateModal() {
        const form = document.getElementById('katalogProductForm');
        form.reset();
        form.action = KATALOG_STORE_URL;
        document.getElementById('kfMethod').value = 'POST';
        document.getElementById('kfModalTitle').textContent = 'Tambah Produk / Fasilitas Baru';
        document.getElementById('kfModalSub').textContent = 'Tambahkan produk riset atau fasilitas laboratorium baru ke Katalog Aktif PNJ Prime.';
        document.getElementById('kfSubmitLabel').textContent = 'Simpan Produk Baru';
        document.getElementById('kfFooterMeta').textContent = 'Produk baru otomatis berstatus Aktif / Tayang di Katalog PNJ Prime.';
        document.getElementById('kfCode').value = KATALOG_SUGGESTED_CODE;
        document.getElementById('kfStock').value = 5;
        document.getElementById('kfShowPrice').checked = true;

        document.getElementById('kfImgPreview').classList.add('hidden');
        document.getElementById('kfImgPlaceholder').classList.remove('hidden');
        document.getElementById('kfImgFilename').textContent = 'JPG/PNG/WEBP (Maks 5MB)';

        const firstCat = document.getElementById('kfCategoryId').options[1]?.value || '';
        document.getElementById('kfCategoryId').value = firstCat;
        syncKatalogSubCategories();
        syncRateUnitBadge();

        document.getElementById('modalKatalogForm').classList.remove('hidden');
    }

    function openKatalogEditModal(rawData) {
        const data = KATALOG_PAYLOADS[rawData.id] || rawData;
        const form = document.getElementById('katalogProductForm');
        form.reset();
        form.action = data.update_url;
        document.getElementById('kfMethod').value = 'PUT';
        document.getElementById('kfModalTitle').textContent = 'Edit Produk / Fasilitas';
        document.getElementById('kfModalSub').textContent = 'Perbarui informasi spesifikasi teknis, tarif resmi BLU, dan status katalog produk.';
        document.getElementById('kfSubmitLabel').textContent = 'Simpan Perubahan';
        document.getElementById('kfFooterMeta').textContent = 'Terakhir diperbarui: ' + data.updated_at_label + ' • Kode: ' + data.code;

        document.getElementById('kfName').value = data.name;
        document.getElementById('kfCode').value = data.code;
        document.getElementById('kfUnitId').value = String(data.unit_id);
        document.getElementById('kfCategoryId').value = String(data.category_id);
        syncKatalogSubCategories(data.sub_category_id);

        const radio = document.querySelector('#katalogProductForm input[name="order_type"][value="' + data.order_type + '"]');
        if (radio) radio.checked = true;
        syncRateUnitBadge();

        document.getElementById('kfDescription').value = data.description;
        document.getElementById('kfPriceB2c').value = Math.round(Number(data.price_b2c || 0));
        document.getElementById('kfPriceB2b').value = Math.round(Number(data.price_b2b || 0));
        document.getElementById('kfHpp').value = Math.round(Number(data.hpp || 0));
        document.getElementById('kfStock').value = Number(data.stock || 0);
        document.getElementById('kfShowPrice').checked = Boolean(data.show_price);
        document.getElementById('kfVideoUrl').value = data.video_url || '';

        const img = document.getElementById('kfImgPreview');
        const ph = document.getElementById('kfImgPlaceholder');
        if (data.image_url) {
            img.src = data.image_url;
            img.classList.remove('hidden');
            ph.classList.add('hidden');
            document.getElementById('kfImgFilename').textContent = data.image_filename || 'Foto_Produk.png';
        } else {
            img.classList.add('hidden');
            ph.classList.remove('hidden');
            document.getElementById('kfImgFilename').textContent = 'Belum ada thumbnail';
        }

        document.getElementById('modalKatalogForm').classList.remove('hidden');
    }

    /* =====================================================================
       MODAL 05d: RIWAYAT PEMAKAIAN PRODUK
       ===================================================================== */
    function openKatalogUsageModal(rawData) {
        const data = KATALOG_PAYLOADS[rawData.id] || rawData;
        const usage = data.usage || { total_transactions: 0, total_quantity: 0, unit_label: 'Unit', history: [] };

        document.getElementById('kuName').textContent = data.name;
        document.getElementById('kuCode').textContent = data.code;
        const thumb = document.getElementById('kuThumb');
        if (data.image_url) {
            thumb.src = data.image_url;
            thumb.classList.remove('hidden');
        } else {
            thumb.classList.add('hidden');
        }

        document.getElementById('kuTotalTx').textContent = usage.total_transactions + ' Kali';
        document.getElementById('kuQtyHeading').textContent = usage.unit_label === 'Jam' ? 'Total Jam Pemakaian' : 'Total Unit Terpesan';
        document.getElementById('kuTotalQty').textContent = usage.total_quantity + ' ' + usage.unit_label;

        const listEl = document.getElementById('kuList');
        const rows = usage.history || [];
        document.getElementById('kuFooterCount').textContent = 'Menampilkan ' + rows.length + ' riwayat pemakaian terbaru';

        if (rows.length === 0) {
            listEl.innerHTML =
                '<div class="py-10 text-center">' +
                '<p class="text-[13px] font-bold text-slate-800">Belum Ada Riwayat Pemakaian</p>' +
                '<p class="text-[12px] text-slate-500 mt-1">Produk ini belum tercatat pada transaksi pesanan B2C maupun B2B.</p>' +
                '</div>';
        } else {
            listEl.innerHTML = rows.map(function (item) {
                const pillCls = item.status === 'selesai'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : (item.status === 'dibatalkan' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-sky-50 text-sky-700 border-sky-200');
                return '<div class="py-3 flex flex-wrap items-center justify-between gap-2 text-[12px]">' +
                    '<div class="flex items-start gap-2.5 min-w-0">' +
                        '<span class="w-2 h-2 rounded-full bg-[#00877A] mt-1.5 shrink-0"></span>' +
                        '<div class="min-w-0">' +
                            '<p class="font-bold text-slate-900 truncate">' + escapeHtml(item.customer_name) + ' <span class="font-normal text-slate-500">(' + escapeHtml(item.customer_sub) + ')</span></p>' +
                            '<p class="text-[11px] text-slate-400 tabular-nums mt-0.5"><span class="font-mono font-bold text-[#00877A]">#' + escapeHtml(item.order_code) + '</span> &bull; ' + escapeHtml(item.date_label) + '</p>' +
                        '</div>' +
                    '</div>' +
                    '<div class="flex items-center gap-2 shrink-0 tabular-nums">' +
                        '<span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-semibold">' + escapeHtml(item.qty_label) + '</span>' +
                        '<span class="px-2.5 py-0.5 rounded-full border text-[10.5px] font-bold ' + pillCls + '">' + escapeHtml(item.status_label) + '</span>' +
                    '</div>' +
                '</div>';
            }).join('');
        }

        document.getElementById('modalKatalogUsage').classList.remove('hidden');
    }

    /* =====================================================================
       MODAL 05e: NONAKTIFKAN / AKTIFKAN PRODUK SEMENTARA
       ===================================================================== */
    function openKatalogToggleStatusModal(rawData) {
        const data = KATALOG_PAYLOADS[rawData.id] || rawData;
        const isCurrentlyActive = data.status === 'tayang';

        document.getElementById('katalogToggleStatusForm').action = data.toggle_status_url;
        document.getElementById('ktsCode').textContent = data.code;
        document.getElementById('ktsName').textContent = data.name;
        document.getElementById('ktsReasonWrap').classList.toggle('hidden', !isCurrentlyActive);

        const card = document.getElementById('ktsCard');
        const iconWrap = document.getElementById('ktsIconWrap');
        const submitBtn = document.getElementById('ktsSubmitBtn');

        if (isCurrentlyActive) {
            card.className = 'bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-amber-500 w-full max-w-[470px] overflow-hidden';
            iconWrap.className = 'w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0';
            document.getElementById('ktsTitle').textContent = 'Nonaktifkan Produk Sementara?';
            document.getElementById('ktsSub').textContent = 'Produk akan disembunyikan dari Katalog Publik & Portal Mitra B2B dan dipindahkan ke Arsip / Nonaktif.';
            submitBtn.className = 'px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[12px] font-bold shadow-sm transition-all active:scale-95';
            submitBtn.textContent = 'Ya, Nonaktifkan Produk';
        } else {
            card.className = 'bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[470px] overflow-hidden';
            iconWrap.className = 'w-10 h-10 rounded-xl bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0';
            document.getElementById('ktsTitle').textContent = 'Aktifkan Kembali Produk?';
            document.getElementById('ktsSub').textContent = 'Produk akan kembali berstatus Tayang dan dapat dipesan melalui Katalog Publik & Portal Mitra B2B.';
            submitBtn.className = 'px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95';
            submitBtn.textContent = 'Ya, Aktifkan Produk';
        }

        document.getElementById('modalKatalogToggleStatus').classList.remove('hidden');
    }

    /* =====================================================================
       MODAL 05f: KONFIRMASI HAPUS PRODUK
       ===================================================================== */
    function openKatalogDeleteModal(rawData) {
        const data = KATALOG_PAYLOADS[rawData.id] || rawData;
        document.getElementById('katalogDeleteForm').action = data.destroy_url;
        document.getElementById('kdelCode').textContent = data.code;
        document.getElementById('kdelName').textContent = data.name;
        document.getElementById('kdelUnit').textContent = data.unit_name + ' • ' + data.order_type_label;
        document.getElementById('kdelRelationWarn').classList.toggle('hidden', !data.has_order_items);
        document.getElementById('modalKatalogDelete').classList.remove('hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllKatalogMenus();
            ['modalKatalogDetail', 'modalKatalogForm', 'modalKatalogUsage', 'modalKatalogToggleStatus', 'modalKatalogDelete'].forEach(closeModal);
        }
    });
</script>
@endpush
