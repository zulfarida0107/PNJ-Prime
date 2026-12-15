@extends('mitra.layouts.app')

@section('title', 'Pemesanan Fasilitas & Laboratorium B2B')
@section('nav', 'lab')
@section('search_placeholder', 'Cari nama laboratorium, instrumen, atau unit pengelola...')

@php
    $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
    $picName = $mitra->name ?: 'Budi Santoso';
    $picPhone = $mitra->phone ?: '081298765432';
    $picEmail = $mitra->email ?: 'budi@inovasiteknologi.co.id';
    $hasActiveFilter = ! empty($filters['unit_id']) || ! empty($filters['q']) || ! empty($filters['date']);
@endphp

@section('content')
<div class="space-y-4">
    {{-- ===================================================================== --}}
    {{-- BREADCRUMB & PAGE HEADER (09)                                         --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ route('b2b.dashboard') }}" class="transition-colors hover:text-[#00877A]">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <a href="{{ route('b2b.katalog', ['order_type' => 'lab_reservation']) }}" class="transition-colors hover:text-[#00877A]">Fasilitas Laboratorium</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="font-semibold text-[#00877A]">Pemesanan Fasilitas &amp; Laboratorium</span>
            </nav>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Pemesanan Fasilitas &amp; Laboratorium</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Pilih dan reservasi sesi penggunaan laboratorium pengujian maupun fabrikasi Politeknik Negeri Jakarta untuk kebutuhan riset industri.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-xs font-medium text-slate-600">
                <span class="h-2 w-2 rounded-full bg-[#00877A]"></span>
                Kalender Akademik &amp; Industri Terbuka
            </span>
            <a href="{{ route('b2b.pesanan.index', ['type' => 'lab_reservation']) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                Riwayat Reservasi Lab
            </a>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- FILTER BAR FASILITAS LAB                                              --}}
    {{-- ===================================================================== --}}
    <section class="rounded-lg border border-slate-200/80 bg-white p-4">
        <form method="GET" action="{{ route('b2b.reservasi.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-3">
                <label for="rl-filter-date" class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                    Target Tanggal Reservasi
                </label>
                <input type="date"
                       id="rl-filter-date"
                       name="date"
                       min="{{ now()->toDateString() }}"
                       value="{{ $filters['date'] ?? '' }}"
                       class="tabular-nums h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-700 outline-none transition-colors focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">
            </div>

            <div class="md:col-span-3">
                <label for="rl-filter-unit" class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                    Unit / Jurusan Lab
                </label>
                <select id="rl-filter-unit"
                        name="unit_id"
                        class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 outline-none transition-colors focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">
                    <option value="">Semua Unit Pengelola</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected((string) ($filters['unit_id'] ?? '') === (string) $unit->id)>
                            {{ $unit->name }} ({{ $unit->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4">
                <label for="rl-filter-q" class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                    Cari Instrumen / Laboratorium
                </label>
                <div class="relative">
                    <svg width="14" height="14" class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="text"
                           id="rl-filter-q"
                           name="q"
                           value="{{ $filters['q'] ?? '' }}"
                           placeholder="Contoh: CNC, Uji Material, Robotika, HPC..."
                           class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 pr-3 pl-8 text-xs font-medium text-slate-700 outline-none transition-colors placeholder:text-slate-400 focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">
                </div>
            </div>

            <div class="flex items-center gap-2 md:col-span-2">
                <button type="submit"
                        class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    Terapkan Filter
                </button>
                @if ($hasActiveFilter)
                    <a href="{{ route('b2b.reservasi.index') }}"
                       title="Reset Filter"
                       class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:border-slate-300 hover:text-slate-800">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- ===================================================================== --}}
    {{-- GRID FASILITAS LABORATORIUM (3 KOLOM SIMETRIS)                        --}}
    {{-- ===================================================================== --}}
    @if ($labs->isNotEmpty())
        <section class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($labs as $lab)
                @php
                    $meta = $lab->getAttribute('facility_meta');
                    $imageUrl = $lab->resolved_image_url;
                    $searchIndex = strtolower(implode(' ', array_filter([
                        $lab->name,
                        $lab->code,
                        $lab->description,
                        $lab->unit?->name,
                        $meta['location'] ?? '',
                        $meta['spec_primary'] ?? '',
                        $meta['badge_label'] ?? '',
                    ])));
                @endphp
                <article data-search-item
                         data-search-text="{{ $searchIndex }}"
                         class="flex flex-col overflow-hidden rounded-lg border border-slate-200/80 bg-white transition-colors hover:border-slate-300 hover:shadow-sm">
                    {{-- Header Thumbnail --}}
                    <div class="relative h-40 w-full overflow-hidden border-b border-slate-100 bg-slate-900">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $lab->name }}" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full flex-col justify-between bg-slate-800 p-4 text-white">
                                <span class="tabular-nums text-[10px] font-bold text-teal-300">{{ $lab->code }}</span>
                                <p class="text-xs font-semibold text-slate-200">{{ $lab->unit?->name ?? 'Laboratorium PNJ' }}</p>
                            </div>
                        @endif

                        <div class="absolute top-2.5 right-2.5 left-2.5 flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1 rounded-md bg-white/95 px-2 py-0.5 text-[10px] font-bold text-[#007266] shadow-2xs">
                                <svg width="11" height="11" class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                                {{ $meta['badge_label'] ?? 'Fasilitas Lab' }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#00877A] px-2.5 py-0.5 text-[10px] font-semibold text-white">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                Tersedia
                            </span>
                        </div>
                    </div>

                    {{-- Body Kartu --}}
                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase truncate">
                                {{ $lab->unit?->name ?? 'Unit Pengelola PNJ' }}
                            </span>
                            <span class="tabular-nums shrink-0 text-[10px] font-semibold text-slate-400">{{ $lab->code }}</span>
                        </div>

                        <h2 class="mt-1 text-[15px] font-bold leading-snug text-slate-900">
                            {{ $lab->name }}
                        </h2>

                        <p class="mt-1 flex items-start gap-1.5 text-[11px] text-slate-500">
                            <svg width="13" height="13" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>{{ $meta['location'] ?? 'Kampus PNJ Depok' }}</span>
                        </p>

                        <div class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-[11px] text-slate-600">
                            <div class="flex items-center gap-2">
                                <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span>{{ $meta['capacity'] ?? 'Kapasitas 12 Personil' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                <span class="truncate">{{ $meta['spec_primary'] ?? 'Pengujian Industri' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                <span class="font-medium text-[#007266] truncate">{{ $meta['spec_secondary'] ?? 'Terstandar BLU PNJ' }}</span>
                            </div>
                        </div>

                        <div class="mt-auto pt-4">
                            <div class="flex items-baseline justify-between border-t border-slate-100 pt-3">
                                <span class="text-[11px] font-medium text-slate-500">Tarif Sewa Institusi</span>
                                @if ($lab->show_price ?? true)
                                    <div class="flex items-baseline gap-1">
                                        <span class="tabular-nums text-base font-extrabold tracking-tight text-[#00877A]">
                                            Rp {{ number_format($lab->price_b2b, 0, ',', '.') }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">/ Sesi</span>
                                    </div>
                                @else
                                    <span class="text-xs font-bold text-[#00877A]">Sesuai Penawaran Invoice</span>
                                @endif
                            </div>

                            <div class="mt-3 flex items-center gap-2">
                                <button type="button"
                                        data-open-lab-booking="{{ $lab->id }}"
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    Cek Jadwal &amp; Pesan
                                </button>
                                <a href="{{ route('b2b.detail', $lab->id) }}"
                                   title="Lihat Spesifikasi & Simulasi Pajak"
                                   aria-label="Detail {{ $lab->name }}"
                                   class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                                    <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Live Search Empty State --}}
        <div id="b2b-live-search-empty" class="hidden rounded-lg border border-slate-200/80 bg-white px-6 py-10 text-center">
            <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </div>
            <h3 class="mt-3 text-sm font-bold text-slate-900">Fasilitas laboratorium tidak ditemukan</h3>
            <p class="mt-1 text-xs text-slate-500">Ubah kata kunci pencarian atau tampilkan seluruh fasilitas laboratorium yang tersedia.</p>
        </div>
    @else
        <section class="rounded-lg border border-slate-200/80 bg-white px-6 py-12 text-center">
            <h2 class="text-sm font-bold text-slate-900">Tidak ada fasilitas laboratorium untuk filter terpilih</h2>
            <p class="mt-1 text-xs text-slate-500">Silakan reset filter unit pengelola atau kata kunci pencarian.</p>
            <a href="{{ route('b2b.reservasi.index') }}"
               class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                Tampilkan Semua Laboratorium
            </a>
        </section>
    @endif

    {{-- Banner Informasi Tata Kelola Reservasi BLU PNJ --}}
    <section class="rounded-lg border border-slate-200/80 bg-white px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2.5 text-slate-600">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-[#E6F4F2] text-[#00877A]">
                    <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                </span>
                <p>
                    Seluruh reservasi fasilitas laboratorium berlaku skema <strong>100% Lunas</strong> pasca verifikasi jadwal Admin RTPU, mencakup rincian <strong>DPP, PPN 11%, PPh Pasal 23 (2%), e-Meterai</strong>, serta penerbitan <strong>QR Gate Pass &amp; BAST resmi</strong>.
                </p>
            </div>
            <a href="{{ route('b2b.pesanan.index', ['type' => 'lab_reservation']) }}"
               class="shrink-0 font-semibold text-[#00877A] hover:underline">
                Pantau Status Reservasi &rarr;
            </a>
        </div>
    </section>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 09b: KALENDER JADWAL RESERVASI LABORATORIUM                         --}}
{{-- ========================================================================= --}}
<div id="rl-modal-calendar"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="rl-cal-title">
    <div class="w-full max-w-md rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="flex items-start gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="18" height="18" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </span>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 id="rl-cal-title" class="text-sm font-bold text-slate-900">Pilih Tanggal Reservasi</h3>
                        <span class="rounded-full border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-semibold text-[#007266]">Lab Aktif</span>
                    </div>
                    <p id="rl-cal-lab-name" class="mt-0.5 text-[11px] text-slate-500">Pilih tanggal pelaksanaan pengujian laboratorium</p>
                </div>
            </div>
            <button type="button" data-rl-close class="rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup modal">&times;</button>
        </div>

        {{-- Month Switcher --}}
        <div class="mt-3.5 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <p id="rl-cal-month-label" class="text-sm font-bold text-slate-900">Memuat jadwal...</p>
                <span class="rounded-full border border-teal-200/80 bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-semibold text-[#007266]">Jadwal BLU</span>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" id="rl-cal-prev"
                        aria-label="Bulan sebelumnya"
                        class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition-colors hover:border-slate-300 hover:bg-slate-50">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" id="rl-cal-next"
                        aria-label="Bulan berikutnya"
                        class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition-colors hover:border-slate-300 hover:bg-slate-50">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>

        {{-- Weekday Headers --}}
        <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[10px] font-bold tracking-wider text-slate-400 uppercase">
            <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
        </div>

        {{-- Calendar Grid --}}
        <div id="rl-cal-grid" class="mt-1.5 grid grid-cols-7 gap-1 text-center text-xs">
            {{-- Populated via JS from DB availability --}}
        </div>

        {{-- Legend --}}
        <div class="mt-3.5 flex flex-wrap items-center justify-center gap-4 border-t border-slate-100 pt-3 text-[11px] text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Slot Tersedia
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                Slot Penuh / Libur
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-[#00877A]"></span>
                Dipilih
            </span>
        </div>

        {{-- Selected Date Summary --}}
        <div class="mt-3 flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50 px-3.5 py-2.5">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-slate-200 bg-white text-[#00877A]">
                    <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </span>
                <div>
                    <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Tanggal Reservasi Terpilih</p>
                    <p id="rl-cal-selected-label" class="text-xs font-bold text-slate-900">Belum memilih tanggal</p>
                </div>
            </div>
            <span id="rl-cal-remaining-badge" class="tabular-nums rounded-full border border-teal-200 bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#007266]">
                -
            </span>
        </div>

        {{-- Actions --}}
        <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-3.5">
            <button type="button" data-rl-close
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                Batal
            </button>
            <button type="button" id="rl-cal-confirm-btn" disabled
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50">
                Konfirmasi Tanggal
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 09c: PEMILIHAN SESI / JAM LABORATORIUM                              --}}
{{-- ========================================================================= --}}
<div id="rl-modal-session"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="rl-sess-title">
    <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
        {{-- Modal Header --}}
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="flex items-start gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="18" height="18" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <div>
                    <h3 id="rl-sess-title" class="text-base font-bold text-slate-900">Pilih Sesi Jam Reservasi / Pengujian</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih sesi waktu penggunaan fasilitas laboratorium yang tersedia pada tanggal terpilih.</p>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span id="rl-sess-date-chip" class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-semibold text-slate-700">-</span>
                        <span id="rl-sess-lab-chip" class="inline-flex items-center gap-1 rounded-md border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 font-semibold text-[#007266]">-</span>
                        <span id="rl-sess-loc-chip" class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-medium text-slate-600">-</span>
                    </div>
                </div>
            </div>
            <button type="button" data-rl-close class="rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup modal">&times;</button>
        </div>

        {{-- 3-Step Indicator --}}
        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/70 px-4 py-2.5 text-xs">
            <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#00877A] text-white">
                    <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div class="leading-tight">
                    <p class="text-[10px] font-medium text-slate-400">Langkah 1</p>
                    <p class="font-bold text-slate-800">Pilih Tanggal</p>
                </div>
            </div>
            <div class="h-px flex-1 bg-[#00877A]/40"></div>
            <div class="flex items-center gap-2">
                <span class="tabular-nums flex h-6 w-6 items-center justify-center rounded-full bg-[#00877A] text-[11px] font-bold text-white">2</span>
                <div class="leading-tight">
                    <p class="text-[10px] font-medium text-[#00877A]">Langkah 2</p>
                    <p class="font-bold text-[#00877A]">Pilih Sesi Waktu</p>
                </div>
            </div>
            <div class="h-px flex-1 bg-slate-200"></div>
            <div class="flex items-center gap-2 opacity-60">
                <span class="tabular-nums flex h-6 w-6 items-center justify-center rounded-full border border-slate-300 bg-white text-[11px] font-bold text-slate-500">3</span>
                <div class="leading-tight">
                    <p class="text-[10px] font-medium text-slate-400">Langkah 3</p>
                    <p class="font-semibold text-slate-600">Rincian &amp; Konfirmasi</p>
                </div>
            </div>
        </div>

        {{-- Session Cards Header --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-xs font-bold tracking-wide text-slate-800 uppercase">Pilihan Sesi Operasional</h4>
            <span class="tabular-nums text-[11px] font-medium text-slate-500">Durasi Standar: <strong class="text-slate-800">3 – 4 Jam / Sesi</strong></span>
        </div>

        {{-- 3 Session Cards --}}
        <div id="rl-session-cards" class="grid grid-cols-1 gap-3 md:grid-cols-3">
            @foreach ($sessions as $sess)
                <button type="button"
                        data-session-card="{{ $sess['key'] }}"
                        class="rl-sess-card relative flex flex-col justify-between rounded-lg border border-slate-200 bg-white p-4 text-left transition-colors hover:border-slate-300 hover:shadow-sm">
                    @if ($sess['popular'])
                        <span class="absolute -top-2.5 right-3 rounded-full bg-[#00877A] px-2 py-0.5 text-[9px] font-bold tracking-wider text-white uppercase">
                            Sesi Utama
                        </span>
                    @endif
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $sess['code'] }}</p>
                                <p class="tabular-nums mt-0.5 text-[11px] font-semibold text-[#00877A]">{{ $sess['time_range'] }}</p>
                            </div>
                            <span data-sess-radio class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-300 bg-white text-white">
                                <svg width="11" height="11" class="hidden h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 12 2 2 4-4"/></svg>
                            </span>
                        </div>

                        <div class="mt-2.5">
                            <span data-sess-status-badge class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Slot Sesi Tersedia
                            </span>
                        </div>

                        <p class="mt-2.5 text-[11px] leading-relaxed text-slate-500">
                            {{ $sess['description'] }}
                        </p>
                    </div>

                    <div class="mt-3.5 flex items-center gap-2 border-t border-slate-100 pt-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#E6F4F2] text-[10px] font-bold text-[#007266]">
                            {{ $sess['technician_initials'] }}
                        </span>
                        <div class="min-w-0 leading-tight">
                            <p class="truncate text-[11px] font-bold text-slate-800">{{ $sess['technician'] }}</p>
                            <p class="truncate text-[10px] text-slate-500">{{ $sess['technician_role'] }}</p>
                        </div>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- Selected Session Summary Box --}}
        <div class="rounded-lg border border-teal-200/80 bg-[#E6F4F2]/50 p-3.5 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-bold text-slate-900">
                    Sesi Terpilih: <span id="rl-sess-selected-summary" class="text-[#00877A]">Belum dipilih</span>
                </p>
                <span class="rounded border border-teal-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-[#007266]">SOP Keselamatan K3 Aktif</span>
            </div>
            <p class="mt-1 text-[11px] text-slate-600">
                Termasuk akses instrumen terkalibrasi, perlengkapan keselamatan K3 standar, dan pendampingan teknisi laboratorium resmi PNJ. Harap hadir 15 menit sebelum sesi dimulai untuk pemindaian QR Gate Pass.
            </p>
        </div>

        {{-- Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3.5">
            <button type="button" id="rl-sess-back-btn"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                &larr; Kembali ke Pilih Tanggal
            </button>
            <button type="button" id="rl-sess-next-btn" disabled
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50">
                Lanjut ke Konfirmasi Reservasi
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 09d: KONFIRMASI RESERVASI & RINCIAN BIAYA 100% LUNAS + PAJAK        --}}
{{-- ========================================================================= --}}
<div id="rl-modal-confirm"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="rl-conf-title">
    <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
        {{-- Modal Header --}}
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="flex items-start gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="18" height="18" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                </span>
                <div>
                    <span class="inline-flex items-center gap-1 rounded-full border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#007266]">
                        Layanan Institusi BLU PNJ &bull; 100% Lunas
                    </span>
                    <h3 id="rl-conf-title" class="mt-1 text-base font-bold text-slate-900">Konfirmasi Reservasi &amp; Rincian Biaya</h3>
                    <p class="text-xs text-slate-500">Tinjau ringkasan jadwal sesi penggunaan instrumen, kepatuhan K3, serta kalkulasi pajak resmi sebelum pengajuan.</p>
                </div>
            </div>
            <button type="button" data-rl-close class="rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup modal">&times;</button>
        </div>

        {{-- 3-Step Indicator --}}
        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/70 px-4 py-2 text-xs">
            <div class="flex items-center gap-2">
                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#00877A] text-white">
                    <svg width="11" height="11" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <span id="rl-conf-step1-text" class="font-semibold text-slate-700">Tanggal Terpilih</span>
            </div>
            <div class="h-px flex-1 bg-[#00877A]/40"></div>
            <div class="flex items-center gap-2">
                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#00877A] text-white">
                    <svg width="11" height="11" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <span id="rl-conf-step2-text" class="font-semibold text-slate-700">Sesi Terpilih</span>
            </div>
            <div class="h-px flex-1 bg-[#00877A]/40"></div>
            <div class="flex items-center gap-2">
                <span class="tabular-nums flex h-5 w-5 items-center justify-center rounded-full bg-[#00877A] text-[10px] font-bold text-white">3</span>
                <span class="font-bold text-[#00877A]">Rincian &amp; Konfirmasi</span>
            </div>
        </div>

        {{-- Error Alert Banner --}}
        <div id="rl-conf-error" class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800"></div>

        <form id="rl-booking-form" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            @csrf
            <input type="hidden" name="booking_date" id="rl-input-date" value="">
            <input type="hidden" name="session_key" id="rl-input-session" value="">

            {{-- Left Column: Specs, PIC Form, Attachment, K3 Agreement --}}
            <div class="space-y-3.5 lg:col-span-7">
                {{-- Spesifikasi Reservasi --}}
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/60 p-3.5 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-900">Spesifikasi Reservasi &amp; Fasilitas</span>
                        <span id="rl-conf-session-badge" class="rounded-md border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#007266]">-</span>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div class="rounded-md border border-slate-200/80 bg-white p-2.5">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Fasilitas Laboratorium</p>
                            <p id="rl-conf-lab-name" class="mt-0.5 font-bold text-slate-900">-</p>
                            <p id="rl-conf-lab-loc" class="mt-0.5 text-[11px] text-slate-500">-</p>
                        </div>
                        <div class="rounded-md border border-slate-200/80 bg-white p-2.5">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Teknisi Pendamping Resmi</p>
                            <p id="rl-conf-tech-name" class="mt-0.5 font-bold text-slate-900">-</p>
                            <p id="rl-conf-tech-role" class="mt-0.5 text-[11px] text-[#007266]">-</p>
                        </div>
                    </div>
                </div>

                {{-- Identitas Penanggung Jawab Mitra --}}
                <div class="rounded-lg border border-slate-200/80 bg-white p-3.5 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">Identitas Penanggung Jawab Mitra</span>
                        <span class="tabular-nums text-[10px] font-semibold text-slate-400">{{ $companyName }}</span>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <div>
                            <label for="rl-pic-name" class="mb-1 block text-[11px] font-semibold text-slate-600">Nama PIC Pemohon</label>
                            <input type="text" id="rl-pic-name" name="pic_name" value="{{ $picName }}" required
                                   class="h-8.5 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-800 outline-none focus:border-[#00877A] focus:bg-white">
                        </div>
                        <div>
                            <label for="rl-pic-phone" class="mb-1 block text-[11px] font-semibold text-slate-600">Kontak WhatsApp PIC</label>
                            <input type="text" id="rl-pic-phone" name="pic_phone" value="{{ $picPhone }}" required
                                   class="tabular-nums h-8.5 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-800 outline-none focus:border-[#00877A] focus:bg-white">
                        </div>
                        <div>
                            <label for="rl-pic-email" class="mb-1 block text-[11px] font-semibold text-slate-600">Email Resmi PIC</label>
                            <input type="email" id="rl-pic-email" name="pic_email" value="{{ $picEmail }}" required
                                   class="h-8.5 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-800 outline-none focus:border-[#00877A] focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label for="rl-research-topic" class="mb-1 block text-[11px] font-semibold text-slate-600">Topik &amp; Tujuan Riset / Pengujian <span class="text-rose-600">*</span></label>
                        <textarea id="rl-research-topic" name="research_topic" rows="2" minlength="10" maxlength="600" required
                                  placeholder="Jelaskan sampel uji, jenis pengujian/fabrikasi, atau parameter teknis yang akan dijalankan pada sesi laboratorium..."
                                  class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 outline-none focus:border-[#00877A] focus:bg-white"></textarea>
                    </div>

                    <div>
                        <label for="rl-attachment" class="mb-1 block text-[11px] font-semibold text-slate-600">
                            Lampiran TOR / Gambar Kerja CAD / Surat Tugas <span class="font-normal text-slate-400">(Opsional, maks. 5 MB)</span>
                        </label>
                        <input type="file" id="rl-attachment" name="attachment" accept=".pdf,.zip,.doc,.docx,.dxf,.step,.stp,.png,.jpg,.jpeg"
                               class="block w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] text-slate-600 file:mr-2.5 file:rounded-md file:border-0 file:bg-[#E6F4F2] file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-[#007266] hover:file:bg-teal-100">
                    </div>
                </div>

                {{-- Pernyataan K3 --}}
                <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3 text-xs">
                    <input type="checkbox" id="rl-agree-k3" name="agree_k3" value="1" required
                           class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 accent-[#00877A]">
                    <div>
                        <p class="font-bold text-slate-900">Pernyataan &amp; Kepatuhan SOP K3 Laboratorium</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-600">
                            Saya menyetujui pemenuhan APD (Jas Lab Standar, Kacamata Pelindung, Sepatu Safety Tertutup) dan tata tertib keselamatan kerja laboratorium Politeknik Negeri Jakarta selama sesi berlangsung.
                        </p>
                    </div>
                </label>
            </div>

            {{-- Right Column: Rincian Biaya & Pajak Sinkron Admin RTPU --}}
            <div class="space-y-3 lg:col-span-5">
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-4 space-y-3 text-xs">
                    <div class="flex items-start justify-between gap-2 border-b border-slate-200/80 pb-2.5">
                        <div>
                            <p class="font-bold text-slate-900">Rincian Biaya Layanan</p>
                            <p class="text-[10px] text-slate-500">Standar Tarif PNBP/BLU PNJ &bull; Sinkron Admin RTPU</p>
                        </div>
                        <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#007266]">100% Lunas</span>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-800">Sewa Fasilitas Laboratorium</p>
                                <p id="rl-cost-session-sub" class="text-[10px] text-slate-500">1 Sesi Operasional + Pendampingan Teknisi</p>
                            </div>
                            <span id="rl-cost-dpp" class="tabular-nums font-bold text-slate-900">Rp 0</span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600">
                            <span>Diskon Kemitraan (jika berlaku)</span>
                            <span id="rl-cost-discount" class="tabular-nums font-medium text-slate-500">Rp 0</span>
                        </div>

                        <div class="flex items-center justify-between border-t border-slate-200/70 pt-2 text-slate-600">
                            <span>Dasar Pengenaan Pajak (DPP)</span>
                            <span id="rl-cost-dpp-net" class="tabular-nums font-semibold text-slate-800">Rp 0</span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600">
                            <span>PPN 11%</span>
                            <span id="rl-cost-ppn" class="tabular-nums font-semibold text-slate-800">+ Rp 0</span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600">
                            <span>Pemotongan PPh Pasal 23 (2%)</span>
                            <span id="rl-cost-pph23" class="tabular-nums font-semibold text-sky-700">&minus; Rp 0</span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600">
                            <span>Biaya e-Meterai PERURI</span>
                            <span id="rl-cost-emeterai" class="tabular-nums font-semibold text-slate-800">+ Rp 10.000</span>
                        </div>
                    </div>

                    <div class="rounded-lg border border-teal-200 bg-white p-3">
                        <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Total Tagihan Reservasi (100% Lunas)</p>
                        <div class="mt-1 flex items-baseline justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-600">Net Pembayaran</span>
                            <span id="rl-cost-grand-total" class="tabular-nums text-xl font-extrabold text-[#00877A]">Rp 0</span>
                        </div>
                    </div>

                    <div class="flex items-start gap-2 rounded-lg border border-slate-200/80 bg-white p-2.5 text-[11px] text-slate-600">
                        <svg width="14" height="14" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                        <p class="leading-relaxed">
                            Faktur tagihan resmi (<strong>Virtual Account Mandiri Kas BLU PNJ</strong>) akan diterbitkan setelah verifikasi jadwal &amp; kelayakan teknis oleh Admin RTPU. Diskon kemitraan khusus (jika tersedia) akan diterapkan pada penerbitan Invoice.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Footer Buttons spanning 12 cols --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3.5 lg:col-span-12">
                <button type="button" id="rl-conf-back-btn"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    &larr; Kembali ke Pilih Sesi
                </button>
                <button type="submit" id="rl-submit-btn"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-5 py-2 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
                    <span id="rl-submit-label">Konfirmasi &amp; Ajukan Reservasi</span>
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 09e: SUKSES PENGAJUAN RESERVASI LAB                                 --}}
{{-- ========================================================================= --}}
<div id="rl-modal-success"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="rl-succ-title">
    <div class="w-full max-w-md rounded-lg border border-slate-200/80 bg-white p-6 shadow-xl text-center space-y-4">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#E6F4F2] text-[#00877A]">
            <svg width="28" height="28" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
        </div>

        <div>
            <span id="rl-succ-ticket" class="tabular-nums inline-flex items-center gap-1.5 rounded-full border border-teal-200 bg-[#E6F4F2] px-3 py-1 text-[11px] font-bold text-[#007266]">
                NO. TIKET: -
            </span>
            <h3 id="rl-succ-title" class="mt-3 text-lg font-extrabold tracking-tight text-slate-900">
                Pengajuan Reservasi Berhasil Dikirim
            </h3>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                Permohonan jadwal penggunaan fasilitas laboratorium Anda telah masuk ke antrean verifikasi sistem RTPU PNJ.
            </p>
        </div>

        {{-- Summary Card --}}
        <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200/80 bg-slate-50 p-3 text-left">
            <div class="min-w-0">
                <p id="rl-succ-lab" class="truncate text-xs font-bold text-slate-900">-</p>
                <p id="rl-succ-schedule" class="mt-0.5 text-[11px] text-slate-500">-</p>
            </div>
            <span class="shrink-0 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                Menunggu Verifikasi
            </span>
        </div>

        {{-- Langkah Selanjutnya --}}
        <div class="rounded-lg border border-slate-200/80 bg-white p-3.5 text-left text-[11px] space-y-2.5">
            <p class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Langkah Selanjutnya</p>
            <div class="flex items-start gap-2.5">
                <span class="tabular-nums flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-[10px] font-bold text-white">1</span>
                <p class="text-slate-600"><strong class="text-slate-800">Verifikasi Admin RTPU:</strong> Pengecekan ketersediaan teknisi dan kelayakan instrumen (Estimasi maks. 1&times;24 jam kerja).</p>
            </div>
            <div class="flex items-start gap-2.5">
                <span class="tabular-nums flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-300 bg-slate-50 text-[10px] font-bold text-slate-600">2</span>
                <p class="text-slate-600"><strong class="text-slate-800">Penerbitan Invoice Resmi:</strong> Faktur tagihan 100% Lunas beserta rincian PPN 11%, PPh 23, dan e-Meterai terbit otomatis.</p>
            </div>
            <div class="flex items-start gap-2.5">
                <span class="tabular-nums flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-300 bg-slate-50 text-[10px] font-bold text-slate-600">3</span>
                <p class="text-slate-600"><strong class="text-slate-800">Pelunasan VA &amp; QR Gate Pass:</strong> Selesaikan pembayaran VA Mandiri Kas BLU untuk mengunci jadwal dan mengaktifkan QR Gate Pass.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-2">
            <button type="button" data-rl-close
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                Kembali ke Daftar Lab
            </button>
            <a href="{{ route('b2b.pesanan.index') }}" id="rl-succ-detail-link"
               class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                Lihat Pelacakan Reservasi &rarr;
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const labsMap = @json($labPayloads);
        const sessionsList = @json($sessions);
        const sessionsByKey = {};
        sessionsList.forEach(function (s) { sessionsByKey[s.key] = s; });

        const initialFocusLabId = @json($focusLabId);
        const prefilledFilterDate = @json($filters['date'] ?? '');

        const modalCalendar = document.getElementById('rl-modal-calendar');
        const modalSession = document.getElementById('rl-modal-session');
        const modalConfirm = document.getElementById('rl-modal-confirm');
        const modalSuccess = document.getElementById('rl-modal-success');
        const allModals = [modalCalendar, modalSession, modalConfirm, modalSuccess];

        const state = {
            lab: null,
            year: new Date().getFullYear(),
            month: new Date().getMonth() + 1,
            availability: {},
            selectedDate: null,
            selectedDateLabel: '',
            selectedSessionKey: null,
        };

        const ID_DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const ID_MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        function formatIdr(val) {
            return 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
        }

        function formatDateIndonesian(isoDate) {
            const parts = isoDate.split('-').map(Number);
            const d = new Date(parts[0], parts[1] - 1, parts[2]);
            return ID_DAYS[d.getDay()] + ', ' + parts[2] + ' ' + ID_MONTHS[parts[1] - 1] + ' ' + parts[0];
        }

        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        function closeAllModals() {
            allModals.forEach(function (m) {
                if (!m) return;
                m.classList.add('hidden');
                m.classList.remove('flex');
            });
        }

        function showModal(target) {
            closeAllModals();
            if (!target) return;
            target.classList.remove('hidden');
            target.classList.add('flex');
        }

        function fetchMonthAvailability(lab, year, month) {
            const monthStr = year + '-' + pad2(month);
            const grid = document.getElementById('rl-cal-grid');
            const monthLabel = document.getElementById('rl-cal-month-label');
            if (monthLabel) monthLabel.textContent = ID_MONTHS[month - 1] + ' ' + year;
            if (grid) {
                grid.innerHTML = '<div class="col-span-7 py-8 text-center text-xs text-slate-400">Memuat ketersediaan jadwal dari database...</div>';
            }

            fetch(lab.availability_url + '?month=' + encodeURIComponent(monthStr), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    state.availability = data.days || {};
                    if (monthLabel && data.month_label) monthLabel.textContent = data.month_label;
                    renderCalendarGrid(year, month);
                })
                .catch(function () {
                    if (grid) {
                        grid.innerHTML = '<div class="col-span-7 py-8 text-center text-xs text-rose-600">Gagal memuat jadwal kalender. Silakan coba lagi.</div>';
                    }
                });
        }

        function renderCalendarGrid(year, month) {
            const grid = document.getElementById('rl-cal-grid');
            if (!grid) return;

            const firstDay = new Date(year, month - 1, 1);
            const daysInMonth = new Date(year, month, 0).getDate();
            // Convert JS Sunday=0..Saturday=6 to Monday=0..Sunday=6
            const startOffset = (firstDay.getDay() + 6) % 7;

            let html = '';
            for (let i = 0; i < startOffset; i++) {
                html += '<div class="h-10"></div>';
            }

            for (let d = 1; d <= daysInMonth; d++) {
                const iso = year + '-' + pad2(month) + '-' + pad2(d);
                const info = state.availability[iso] || { is_past: false, is_weekend: false, remaining: 3, is_full: false, booked_slots: [] };
                const isSelected = state.selectedDate === iso;
                const isDisabled = info.is_past || info.is_weekend || info.is_full;

                let btnClass = 'relative mx-auto flex h-10 w-10 flex-col items-center justify-center rounded-lg text-xs font-semibold tabular-nums transition-colors ';
                let dotHtml = '';

                if (isSelected) {
                    btnClass += 'bg-[#00877A] text-white';
                    dotHtml = '<span class="mt-0.5 h-1 w-1 rounded-full bg-white"></span>';
                } else if (info.is_past) {
                    btnClass += 'cursor-not-allowed text-slate-300';
                } else if (info.is_weekend || info.is_full) {
                    btnClass += 'cursor-not-allowed text-slate-400 bg-slate-50';
                    dotHtml = '<span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-rose-400"></span>';
                } else {
                    btnClass += 'cursor-pointer text-slate-800 hover:bg-[#E6F4F2] hover:text-[#007266]';
                    dotHtml = '<span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-emerald-500"></span>';
                }

                html += '<button type="button" data-cal-date="' + iso + '" ' + (isDisabled ? 'disabled' : '') + ' class="' + btnClass + '">'
                    + '<span>' + d + '</span>' + dotHtml + '</button>';
            }

            grid.innerHTML = html;

            grid.querySelectorAll('button[data-cal-date]:not([disabled])').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    selectCalendarDate(this.getAttribute('data-cal-date'));
                });
            });

            // Auto-select prefilled date if valid in current month
            if (prefilledFilterDate && !state.selectedDate && state.availability[prefilledFilterDate]) {
                const preInfo = state.availability[prefilledFilterDate];
                if (!preInfo.is_past && !preInfo.is_weekend && !preInfo.is_full) {
                    selectCalendarDate(prefilledFilterDate);
                }
            }
        }

        function selectCalendarDate(iso) {
            state.selectedDate = iso;
            state.selectedDateLabel = formatDateIndonesian(iso);
            state.selectedSessionKey = null;

            const info = state.availability[iso] || { remaining: 3 };
            const labelEl = document.getElementById('rl-cal-selected-label');
            const badgeEl = document.getElementById('rl-cal-remaining-badge');
            const confirmBtn = document.getElementById('rl-cal-confirm-btn');

            if (labelEl) labelEl.textContent = state.selectedDateLabel;
            if (badgeEl) badgeEl.textContent = info.remaining + ' Sesi Tersisa';
            if (confirmBtn) confirmBtn.disabled = false;

            renderCalendarGrid(state.year, state.month);
        }

        function openCalendarForLab(labId) {
            const lab = labsMap[labId];
            if (!lab) return;

            state.lab = lab;
            state.selectedDate = null;
            state.selectedDateLabel = '';
            state.selectedSessionKey = null;

            const baseDate = prefilledFilterDate ? new Date(prefilledFilterDate + 'T00:00:00') : new Date();
            state.year = isNaN(baseDate.getTime()) ? new Date().getFullYear() : baseDate.getFullYear();
            state.month = isNaN(baseDate.getTime()) ? (new Date().getMonth() + 1) : (baseDate.getMonth() + 1);

            const labNameEl = document.getElementById('rl-cal-lab-name');
            const selLabelEl = document.getElementById('rl-cal-selected-label');
            const badgeEl = document.getElementById('rl-cal-remaining-badge');
            const confirmBtn = document.getElementById('rl-cal-confirm-btn');

            if (labNameEl) labNameEl.textContent = lab.name + ' (' + lab.unit_name + ')';
            if (selLabelEl) selLabelEl.textContent = 'Pilih tanggal tersedia pada kalender';
            if (badgeEl) badgeEl.textContent = 'Maks. 3 Sesi / Hari';
            if (confirmBtn) confirmBtn.disabled = true;

            showModal(modalCalendar);
            fetchMonthAvailability(lab, state.year, state.month);
        }

        function openSessionStep() {
            if (!state.lab || !state.selectedDate) return;

            const dayInfo = state.availability[state.selectedDate] || { booked_slots: [] };
            const booked = dayInfo.booked_slots || [];

            document.getElementById('rl-sess-date-chip').textContent = state.selectedDateLabel;
            document.getElementById('rl-sess-lab-chip').textContent = state.lab.name;
            document.getElementById('rl-sess-loc-chip').textContent = state.lab.location;

            const cards = document.querySelectorAll('.rl-sess-card');
            let firstAvailableKey = null;

            cards.forEach(function (card) {
                const key = card.getAttribute('data-session-card');
                const isBooked = booked.includes(key);
                const badge = card.querySelector('[data-sess-status-badge]');
                const radio = card.querySelector('[data-sess-radio]');
                const checkSvg = radio ? radio.querySelector('svg') : null;

                card.disabled = isBooked;
                card.classList.remove('border-[#00877A]', 'ring-1', 'ring-[#00877A]', 'bg-[#E6F4F2]/25', 'opacity-60', 'cursor-not-allowed', 'bg-slate-50');
                card.classList.add('border-slate-200', 'bg-white');

                if (radio) {
                    radio.classList.remove('bg-[#00877A]', 'border-[#00877A]');
                    radio.classList.add('bg-white', 'border-slate-300');
                }
                if (checkSvg) checkSvg.classList.add('hidden');

                if (isBooked) {
                    card.classList.add('opacity-60', 'cursor-not-allowed', 'bg-slate-50');
                    if (badge) {
                        badge.className = 'inline-flex items-center gap-1 rounded-md border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700';
                        badge.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Penuh (Sudah Terpesan)';
                    }
                } else {
                    if (!firstAvailableKey) firstAvailableKey = key;
                    if (badge) {
                        badge.className = 'inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700';
                        badge.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Slot Sesi Tersedia';
                    }
                }
            });

            if (state.selectedSessionKey && !booked.includes(state.selectedSessionKey)) {
                selectSessionCard(state.selectedSessionKey);
            } else if (firstAvailableKey) {
                selectSessionCard(firstAvailableKey);
            } else {
                state.selectedSessionKey = null;
                document.getElementById('rl-sess-selected-summary').textContent = 'Seluruh sesi penuh pada tanggal ini';
                document.getElementById('rl-sess-next-btn').disabled = true;
            }

            showModal(modalSession);
        }

        function selectSessionCard(key) {
            const sess = sessionsByKey[key];
            if (!sess) return;
            state.selectedSessionKey = key;

            document.querySelectorAll('.rl-sess-card').forEach(function (card) {
                if (card.disabled) return;
                const isSelected = card.getAttribute('data-session-card') === key;
                const radio = card.querySelector('[data-sess-radio]');
                const checkSvg = radio ? radio.querySelector('svg') : null;

                card.classList.toggle('border-[#00877A]', isSelected);
                card.classList.toggle('ring-1', isSelected);
                card.classList.toggle('ring-[#00877A]', isSelected);
                card.classList.toggle('bg-[#E6F4F2]/25', isSelected);
                card.classList.toggle('border-slate-200', !isSelected);
                card.classList.toggle('bg-white', !isSelected);

                if (radio) {
                    radio.classList.toggle('bg-[#00877A]', isSelected);
                    radio.classList.toggle('border-[#00877A]', isSelected);
                    radio.classList.toggle('bg-white', !isSelected);
                    radio.classList.toggle('border-slate-300', !isSelected);
                }
                if (checkSvg) checkSvg.classList.toggle('hidden', !isSelected);
            });

            document.getElementById('rl-sess-selected-summary').textContent = sess.short_label + ' (' + sess.time_range + ') — ' + sess.duration_label;
            document.getElementById('rl-sess-next-btn').disabled = false;
        }

        function openConfirmStep() {
            if (!state.lab || !state.selectedDate || !state.selectedSessionKey) return;
            const sess = sessionsByKey[state.selectedSessionKey];
            const tax = state.lab.tax;

            document.getElementById('rl-input-date').value = state.selectedDate;
            document.getElementById('rl-input-session').value = state.selectedSessionKey;

            document.getElementById('rl-conf-step1-text').textContent = state.selectedDateLabel;
            document.getElementById('rl-conf-step2-text').textContent = sess.slot_value;
            document.getElementById('rl-conf-session-badge').textContent = sess.short_label + ' (' + sess.duration_label + ')';
            document.getElementById('rl-conf-lab-name').textContent = state.lab.name;
            document.getElementById('rl-conf-lab-loc').textContent = state.lab.location;
            document.getElementById('rl-conf-tech-name').textContent = sess.technician;
            document.getElementById('rl-conf-tech-role').textContent = sess.technician_role;
            document.getElementById('rl-cost-session-sub').textContent = '1 Sesi (' + sess.time_range + ') + Pendampingan Teknisi';

            document.getElementById('rl-cost-dpp').textContent = formatIdr(tax.dpp);
            document.getElementById('rl-cost-discount').textContent = formatIdr(tax.discount_b2b);
            document.getElementById('rl-cost-dpp-net').textContent = formatIdr(tax.dpp_net);
            document.getElementById('rl-cost-ppn').textContent = '+ ' + formatIdr(tax.ppn_amount);
            document.getElementById('rl-cost-pph23').textContent = '− ' + formatIdr(tax.pph23_amount);
            document.getElementById('rl-cost-emeterai').textContent = '+ ' + formatIdr(tax.emeterai_amount);
            document.getElementById('rl-cost-grand-total').textContent = formatIdr(tax.grand_total);

            const errBox = document.getElementById('rl-conf-error');
            if (errBox) {
                errBox.classList.add('hidden');
                errBox.textContent = '';
            }

            showModal(modalConfirm);
        }

        // Bind lab card CTA buttons
        document.querySelectorAll('[data-open-lab-booking]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openCalendarForLab(this.getAttribute('data-open-lab-booking'));
            });
        });

        // Calendar month navigation
        document.getElementById('rl-cal-prev')?.addEventListener('click', function () {
            if (!state.lab) return;
            state.month -= 1;
            if (state.month < 1) { state.month = 12; state.year -= 1; }
            fetchMonthAvailability(state.lab, state.year, state.month);
        });

        document.getElementById('rl-cal-next')?.addEventListener('click', function () {
            if (!state.lab) return;
            state.month += 1;
            if (state.month > 12) { state.month = 1; state.year += 1; }
            fetchMonthAvailability(state.lab, state.year, state.month);
        });

        document.getElementById('rl-cal-confirm-btn')?.addEventListener('click', openSessionStep);
        document.getElementById('rl-sess-back-btn')?.addEventListener('click', function () {
            showModal(modalCalendar);
        });
        document.getElementById('rl-sess-next-btn')?.addEventListener('click', openConfirmStep);
        document.getElementById('rl-conf-back-btn')?.addEventListener('click', function () {
            showModal(modalSession);
        });

        // Session card click handlers
        document.querySelectorAll('.rl-sess-card').forEach(function (card) {
            card.addEventListener('click', function () {
                if (this.disabled) return;
                selectSessionCard(this.getAttribute('data-session-card'));
            });
        });

        // Submit reservation via AJAX (protected server-side with DB::transaction + lockForUpdate)
        const bookingForm = document.getElementById('rl-booking-form');
        const submitBtn = document.getElementById('rl-submit-btn');
        const submitLabel = document.getElementById('rl-submit-label');
        const errorBox = document.getElementById('rl-conf-error');

        if (bookingForm) {
            bookingForm.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!state.lab) return;

                if (errorBox) {
                    errorBox.classList.add('hidden');
                    errorBox.textContent = '';
                }

                const formData = new FormData(bookingForm);
                submitBtn.disabled = true;
                submitLabel.textContent = 'Memproses Reservasi...';

                fetch(state.lab.store_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                })
                    .then(function (resp) {
                        return resp.json().then(function (data) {
                            return { ok: resp.ok, status: resp.status, data: data };
                        });
                    })
                    .then(function (res) {
                        submitBtn.disabled = false;
                        submitLabel.textContent = 'Konfirmasi & Ajukan Reservasi';

                        if (!res.ok) {
                            let errMsg = res.data.message || 'Gagal memproses pengajuan reservasi.';
                            if (res.data.errors) {
                                const firstKey = Object.keys(res.data.errors)[0];
                                if (firstKey && res.data.errors[firstKey][0]) {
                                    errMsg = res.data.errors[firstKey][0];
                                }
                            }
                            if (errorBox) {
                                errorBox.textContent = errMsg;
                                errorBox.classList.remove('hidden');
                            }
                            if (res.status === 409) {
                                fetchMonthAvailability(state.lab, state.year, state.month);
                            }
                            return;
                        }

                        // Show Modal 09e (Success)
                        document.getElementById('rl-succ-ticket').textContent = 'NO. TIKET: ' + res.data.order_code;
                        document.getElementById('rl-succ-lab').textContent = res.data.lab_name;
                        document.getElementById('rl-succ-schedule').textContent = res.data.booking_date_label + ' • ' + res.data.booking_slot;
                        document.getElementById('rl-succ-detail-link').setAttribute('href', res.data.detail_url);
                        bookingForm.reset();
                        showModal(modalSuccess);
                    })
                    .catch(function () {
                        submitBtn.disabled = false;
                        submitLabel.textContent = 'Konfirmasi & Ajukan Reservasi';
                        if (errorBox) {
                            errorBox.textContent = 'Terjadi gangguan jaringan saat mengirim reservasi. Silakan coba kembali.';
                            errorBox.classList.remove('hidden');
                        }
                    });
            });
        }

        // Close modal handlers
        document.querySelectorAll('[data-rl-close]').forEach(function (btn) {
            btn.addEventListener('click', closeAllModals);
        });
        allModals.forEach(function (m) {
            if (!m) return;
            m.addEventListener('click', function (e) {
                if (e.target === m) closeAllModals();
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAllModals();
        });

        // Auto-open calendar modal when arriving from Katalog / Detail with ?lab={id}
        if (initialFocusLabId && labsMap[initialFocusLabId]) {
            openCalendarForLab(initialFocusLabId);
        }
    })();
</script>
@endpush
