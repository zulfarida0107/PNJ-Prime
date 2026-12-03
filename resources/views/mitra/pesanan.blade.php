@extends('mitra.layouts.app')

@section('title', 'Status Pesanan & Riwayat Transaksi B2B')
@section('nav', 'pesanan')
@section('search_placeholder', 'Cari nomor pesanan, produk, unit, atau nomor invoice...')

@php
    $orderTypeMeta = [
        'ready_stock' => ['label' => 'Ready Stock', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'pre_order' => ['label' => 'Pre-Order (MTO)', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'lab_reservation' => ['label' => 'Reservasi Lab', 'badge' => 'bg-teal-50 text-[#007266] border-teal-200'],
    ];

    $statusMeta = [
        'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi Admin RTPU', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500', 'step' => 2, 'pct' => 25, 'progLabel' => 'Peninjauan Kapasitas & Spesifikasi RTPU'],
        'menunggu_pembayaran' => ['label' => 'Menunggu Pelunasan 100%', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200', 'dot' => 'bg-sky-500', 'step' => 3, 'pct' => 50, 'progLabel' => 'Invoice Resmi Terbit — Menunggu Pelunasan VA'],
        'diproses' => ['label' => 'Dalam Produksi / Perakitan', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'dot' => 'bg-indigo-500', 'step' => 4, 'pct' => 75, 'progLabel' => 'Tahap Fabrikasi, Kalibrasi & Quality Control'],
        'siap_diambil' => ['label' => 'Dikirim / Siap Diambil', 'badge' => 'bg-teal-50 text-[#007266] border-teal-200', 'dot' => 'bg-[#00877A]', 'step' => 5, 'pct' => 92, 'progLabel' => 'Siap Diserahterimakan & Penyiapan BAST'],
        'selesai' => ['label' => 'Selesai & Diterima', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500', 'step' => 5, 'pct' => 100, 'progLabel' => 'Tuntas & BAST Ditandatangani'],
        'dibatalkan' => ['label' => 'Dibatalkan / Ditolak', 'badge' => 'bg-rose-50 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500', 'step' => 0, 'pct' => 0, 'progLabel' => 'Pengajuan dibatalkan'],
    ];
@endphp

@section('content')
<div class="space-y-4">
    {{-- ===================================================================== --}}
    {{-- BREADCRUMB & PAGE HEADER                                              --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A]">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="font-semibold text-[#00877A]">Status Pesanan</span>
            </nav>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Status Pesanan &amp; Riwayat Transaksi</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Pantau seluruh pengadaan Ready Stock, Pre-Order inovasi riset terapan, dan jadwal sewa fasilitas laboratorium terpadu PNJ.
            </p>
        </div>

        <a href="{{ route('b2b.pesanan.export') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#00877A] hover:text-[#00877A] active:scale-95">
            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Unduh Rekap Laporan Transaksi (CSV/Excel)
        </a>
    </div>

    {{-- ===================================================================== --}}
    {{-- TABS TIPE ORDER + FILTER STATUS PILLS                                 --}}
    {{-- ===================================================================== --}}
    <section class="rounded-lg border border-slate-200/80 bg-white p-4 space-y-3">
        {{-- Order Type Tabs --}}
        <div class="flex flex-wrap items-center gap-5 border-b border-slate-100 pb-2.5 text-xs">
            <button type="button" data-type-filter="all"
                    class="ps-type-tab flex items-center gap-1.5 border-b-2 pb-1.5 font-bold transition {{ $activeType === 'all' ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Semua Pesanan B2B
                <span class="tabular-nums rounded-full bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">{{ $typeCounts['all'] }}</span>
            </button>
            <button type="button" data-type-filter="pre_order"
                    class="ps-type-tab flex items-center gap-1.5 border-b-2 pb-1.5 font-bold transition {{ $activeType === 'pre_order' ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Pre-Order Inovasi (Make-to-Order)
                <span class="tabular-nums rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $typeCounts['pre_order'] }}</span>
            </button>
            <button type="button" data-type-filter="ready_stock"
                    class="ps-type-tab flex items-center gap-1.5 border-b-2 pb-1.5 font-bold transition {{ $activeType === 'ready_stock' ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Ready Stock Langsung
                <span class="tabular-nums rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $typeCounts['ready_stock'] }}</span>
            </button>
            <button type="button" data-type-filter="lab_reservation"
                    class="ps-type-tab flex items-center gap-1.5 border-b-2 pb-1.5 font-bold transition {{ $activeType === 'lab_reservation' ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Reservasi Fasilitas Lab
                <span class="tabular-nums rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $typeCounts['lab_reservation'] }}</span>
            </button>
        </div>

        {{-- Status Filter Pills + Period Filter --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                <button type="button" data-status-filter="all"
                        class="ps-status-pill rounded-full px-3 py-1 font-semibold transition active:scale-95 {{ $activeStatus === 'all' ? 'bg-[#00877A] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    Semua Pesanan (<span class="tabular-nums">{{ $statusCounts['all'] }}</span>)
                </button>
                <button type="button" data-status-filter="menunggu_verifikasi"
                        class="ps-status-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold transition active:scale-95 {{ $activeStatus === 'menunggu_verifikasi' ? 'bg-[#00877A] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    Menunggu Verifikasi Admin (<span class="tabular-nums">{{ $statusCounts['menunggu_verifikasi'] }}</span>)
                </button>
                <button type="button" data-status-filter="menunggu_pembayaran"
                        class="ps-status-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold transition active:scale-95 {{ $activeStatus === 'menunggu_pembayaran' ? 'bg-[#00877A] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                    Menunggu Pembayaran (<span class="tabular-nums">{{ $statusCounts['menunggu_pembayaran'] }}</span>)
                </button>
                <button type="button" data-status-filter="diproses"
                        class="ps-status-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold transition active:scale-95 {{ $activeStatus === 'diproses' ? 'bg-[#00877A] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                    Dalam Produksi / Perakitan (<span class="tabular-nums">{{ $statusCounts['diproses'] }}</span>)
                </button>
                <button type="button" data-status-filter="siap_diambil"
                        class="ps-status-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold transition active:scale-95 {{ $activeStatus === 'siap_diambil' ? 'bg-[#00877A] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#00877A]"></span>
                    Dikirim / Siap Diambil (<span class="tabular-nums">{{ $statusCounts['siap_diambil'] }}</span>)
                </button>
                <button type="button" data-status-filter="selesai"
                        class="ps-status-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold transition active:scale-95 {{ $activeStatus === 'selesai' ? 'bg-[#00877A] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Selesai (<span class="tabular-nums">{{ $statusCounts['selesai'] }}</span>)
                </button>
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span class="text-[11px] text-slate-500">
                    Menampilkan <strong id="b2b-page-result-count" class="tabular-nums text-slate-800">{{ $orders->count() }}</strong> transaksi
                </span>
                <select id="ps-period-filter"
                        class="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-[11px] font-semibold text-slate-700 outline-none focus:border-[#00877A]">
                    <option value="all">Semua Waktu</option>
                    <option value="30">30 Hari Terakhir</option>
                    <option value="7">7 Hari Terakhir</option>
                </select>
            </div>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- DAFTAR KARTU PESANAN                                                  --}}
    {{-- ===================================================================== --}}
    @if ($orders->isNotEmpty())
        <div id="ps-orders-list" class="space-y-3.5">
            @foreach ($orders as $order)
                @php
                    $firstItem = $order->items->first();
                    $product = $firstItem?->product;
                    $invoice = $order->invoice;
                    $fin = $order->getAttribute('computed_financials');
                    $isLabOrder = $order->order_type === 'lab_reservation';
                    $typeInfo = $orderTypeMeta[$order->order_type] ?? $orderTypeMeta['ready_stock'];
                    $stInfo = $statusMeta[$order->status] ?? $statusMeta['menunggu_verifikasi'];

                    if ($isLabOrder) {
                        $stInfo = match ($order->status) {
                            'menunggu_verifikasi' => [
                                'label' => 'Menunggu Verifikasi Jadwal & Lab',
                                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'dot' => 'bg-amber-500',
                                'step' => 2,
                                'pct' => 25,
                                'progLabel' => 'Pengecekan ketersediaan ruang, instrumen & teknisi RTPU',
                            ],
                            'menunggu_pembayaran' => [
                                'label' => 'Menunggu Pembayaran Invoice',
                                'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
                                'dot' => 'bg-sky-500',
                                'step' => 3,
                                'pct' => 50,
                                'progLabel' => 'Invoice resmi terbit — menunggu pelunasan 100% via VA Mandiri BLU',
                            ],
                            'diproses', 'siap_diambil' => [
                                'label' => 'Jadwal Terkunci & QR Pass Aktif',
                                'badge' => 'bg-teal-50 text-[#007266] border-teal-200',
                                'dot' => 'bg-[#00877A]',
                                'step' => 4,
                                'pct' => 75,
                                'progLabel' => 'Jadwal lab terkunci — QR Gate Pass siap dipindai saat kedatangan',
                            ],
                            'selesai' => [
                                'label' => 'Selesai & BAST Terbit',
                                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'dot' => 'bg-emerald-500',
                                'step' => 4,
                                'pct' => 100,
                                'progLabel' => 'Penggunaan laboratorium tuntas & BAST resmi telah diterbitkan',
                            ],
                            default => $stInfo,
                        };
                    }

                    $detailUrl = $isLabOrder
                        ? route('b2b.reservasi.detail', $order->id)
                        : route('b2b.pesanan.detail', $order->id);
                    $invoiceUrl = $isLabOrder
                        ? route('b2b.reservasi.detail', [$order->id, 'modal' => 'invoice'])
                        : route('b2b.pesanan.detail', [$order->id, 'modal' => 'invoice']);
                    $detailBtnLabel = $isLabOrder ? 'Lacak & QR Pass' : 'Detail Pesanan';

                    $daysAgo = $order->created_at ? (int) $order->created_at->diffInDays(now()) : 0;
                    $imageUrl = $product?->resolved_image_url;
                    $imageExists = $imageUrl !== null;

                    $searchIndex = strtolower(implode(' ', array_filter([
                        $order->order_code,
                        $invoice?->invoice_number,
                        $invoice?->va_number,
                        $product?->name,
                        $product?->code,
                        $product?->unit?->name,
                        $typeInfo['label'],
                        $stInfo['label'],
                        $order->notes,
                    ])));
                @endphp

                <article data-search-item
                         data-search-text="{{ $searchIndex }}"
                         data-order-status="{{ $order->status }}"
                         data-order-type="{{ $order->order_type }}"
                         data-days-ago="{{ $daysAgo }}"
                         data-status-match="1"
                         class="rounded-lg border border-slate-200/80 bg-white p-4 transition-colors hover:border-slate-300 hover:shadow-sm">

                    {{-- Bar Atas: Tanggal, Total, Kode Pesanan & Tombol Aksi --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 text-xs">
                        <div class="flex flex-wrap items-center gap-3 text-[11px]">
                            <span class="inline-flex items-center gap-1.5 text-slate-500">
                                <svg width="13" height="13" class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                Tanggal Pesanan: <strong class="tabular-nums text-slate-800">{{ $order->created_at?->locale('id')->translatedFormat('d F Y, H:i') }} WIB</strong>
                            </span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="text-slate-500">
                                Total Biaya:
                                <strong class="tabular-nums text-[#00877A]">Rp {{ number_format($fin['grand_total'] ?? 0, 0, ',', '.') }}</strong>
                                <span class="text-slate-400">({{ $invoice?->payment_status === 'paid' ? 'Lunas 100% / Verified' : 'Pelunasan Penuh 100%' }})</span>
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="tabular-nums rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700">
                                No. Pesanan: #{{ $order->order_code }}
                            </span>
                            @if ($invoice)
                                <a href="{{ $invoiceUrl }}"
                                   class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:border-[#00877A] hover:text-[#00877A] active:scale-[0.98]">
                                    Lihat Invoice
                                </a>
                            @endif
                            @if ($isLabOrder && $order->status === 'selesai')
                                <a href="{{ route('b2b.reservasi.detail', [$order->id, 'modal' => 'bast']) }}"
                                   class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100 active:scale-[0.98]">
                                    Pratinjau BAST
                                </a>
                            @endif
                            <a href="{{ $detailUrl }}"
                               class="inline-flex items-center gap-1 rounded-lg bg-[#00877A] px-3 py-1 text-[11px] font-bold text-white transition hover:bg-[#007266] active:scale-[0.98]">
                                {{ $detailBtnLabel }} &rsaquo;
                            </a>
                        </div>
                    </div>

                    {{-- Konten Utama Kartu --}}
                    <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-start">
                        <div class="relative h-24 w-full shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-900 sm:w-36">
                            @if ($imageExists)
                                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full flex-col justify-between bg-slate-800 p-2.5 text-white">
                                    <span class="tabular-nums text-[10px] font-bold text-teal-200">{{ $product?->code ?? 'B2B' }}</span>
                                    <span class="text-[11px] font-bold leading-tight">{{ $typeInfo['label'] }}</span>
                                </div>
                            @endif
                            <span class="absolute bottom-1.5 left-1.5 rounded bg-slate-900/80 px-1.5 py-0.5 text-[9px] font-bold text-white">
                                {{ $product?->unit?->code ?? 'RTPU' }}
                            </span>
                        </div>

                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-extrabold text-slate-900">{{ $product?->name ?? 'Pesanan Katalog B2B PNJ' }}</h2>
                                    <p class="mt-0.5 text-[11px] text-slate-500 line-clamp-2">
                                        <strong>Unit:</strong> {{ $product?->unit?->name ?? 'UPA-RTPU PNJ' }} &bull;
                                        {{ $product?->description ?? 'Pengadaan layanan & produk riset komersial BLU Politeknik Negeri Jakarta.' }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    <span class="rounded border px-2 py-0.5 text-[10px] font-bold {{ $typeInfo['badge'] }}">{{ $typeInfo['label'] }}</span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $stInfo['badge'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $stInfo['dot'] }}"></span>
                                        {{ $stInfo['label'] }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-[11px] text-slate-600">
                                <span>Kuantitas: <strong class="tabular-nums text-slate-900">{{ $order->items->sum('quantity') }} {{ $order->order_type === 'lab_reservation' ? 'Sesi' : 'Unit' }}</strong></span>
                                <span class="text-slate-300">|</span>
                                @if ($order->booking_date)
                                    <span>Jadwal Lab: <strong class="tabular-nums text-slate-900">{{ $order->booking_date->locale('id')->translatedFormat('d F Y') }} ({{ $order->booking_slot }})</strong></span>
                                @else
                                    <span>Estimasi Pengerjaan: <strong class="tabular-nums text-slate-900">{{ $order->estimasi_hari ?? 7 }} Hari Kerja</strong></span>
                                @endif
                                @if ($invoice)
                                    <span class="text-slate-300">|</span>
                                    <span class="tabular-nums text-slate-500">Invoice: <strong class="text-slate-800">{{ $invoice->invoice_number }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Horizontal Alur Verifikasi & Progres Bar --}}
                    @if ($order->status !== 'dibatalkan')
                        @php
                            $currentStep = $stInfo['step'];
                            $steps = $isLabOrder
                                ? [
                                    1 => '1. Pengajuan Diterima',
                                    2 => '2. Verifikasi Jadwal & Lab',
                                    3 => '3. Invoice & Pelunasan 100%',
                                    4 => '4. QR Pass & BAST',
                                ]
                                : [
                                    1 => '1. Pengajuan Diterima',
                                    2 => '2. Verifikasi Kelayakan',
                                    3 => '3. Invoice & Pelunasan 100%',
                                    4 => '4. Produksi / Penyiapan',
                                    5 => '5. Pengiriman & BAST',
                                ];
                            $lastStepIdx = count($steps);
                        @endphp
                        <div class="mt-3.5 border-t border-slate-100 pt-3 space-y-2.5">
                            <div class="grid grid-cols-2 gap-2 {{ $isLabOrder ? 'sm:grid-cols-4' : 'sm:grid-cols-5' }} text-[11px]">
                                @foreach ($steps as $idx => $stepLabel)
                                    @php
                                        $isDone = $idx < $currentStep || ($order->status === 'selesai' && $idx === $lastStepIdx);
                                        $isCurrent = $idx === $currentStep && $order->status !== 'selesai';
                                    @endphp
                                    <div class="flex items-center gap-1.5">
                                        @if ($isDone)
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                                <svg width="11" height="11" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 12 2 2 4-4"/></svg>
                                            </span>
                                            <span class="font-semibold text-emerald-700 truncate">{{ $stepLabel }}</span>
                                        @elseif ($isCurrent)
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                                                <span class="h-2 w-2 rounded-full bg-white"></span>
                                            </span>
                                            <span class="font-bold text-[#00877A] truncate">{{ $stepLabel }}</span>
                                        @else
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-[10px] font-bold text-slate-400">
                                                {{ $idx }}
                                            </span>
                                            <span class="text-slate-400 truncate">{{ $stepLabel }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-semibold text-slate-600">Progres RTPU: <strong class="text-[#00877A]">{{ $stInfo['progLabel'] }}</strong></span>
                                    <span class="tabular-nums font-bold text-[#00877A]">{{ $stInfo['pct'] }}% Selesai</span>
                                </div>
                                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                    <div class="h-full rounded-full bg-gradient-to-r from-[#00877A] to-emerald-500 transition-all duration-500" style="width: {{ $stInfo['pct'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        {{-- Live Search / Filter Empty State --}}
        <div id="b2b-live-search-empty" class="hidden rounded-lg border border-slate-200/80 bg-white px-6 py-10 text-center">
            <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </div>
            <p class="mt-3 text-sm font-bold text-slate-800">Tidak ada pesanan yang cocok dengan filter atau pencarian</p>
            <p class="mt-1 text-xs text-slate-500">Coba ubah tab status, tipe order, atau kata kunci pencarian Anda.</p>
            <button type="button" id="ps-reset-filters-btn"
                    class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                Reset Semua Filter
            </button>
        </div>
    @else
        <section class="rounded-lg border border-slate-200/80 bg-white px-6 py-12 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E6F4F2] text-[#00877A]">
                <svg width="24" height="24" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
            </div>
            <h2 class="mt-3 text-base font-bold text-slate-900">Belum ada pesanan B2B</h2>
            <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">Mulai pengadaan Ready Stock atau pengajuan Pre-Order inovasi riset terapan melalui Katalog Riset PNJ Prime.</p>
            <a href="{{ route('b2b.katalog') }}"
               class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                Jelajahi Katalog Riset B2B &rarr;
            </a>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        let activeType = @json($activeType);
        let activeStatus = @json($activeStatus);
        let activePeriod = 'all';

        const typeTabs = document.querySelectorAll('.ps-type-tab');
        const statusPills = document.querySelectorAll('.ps-status-pill');
        const periodSelect = document.getElementById('ps-period-filter');
        const resetBtn = document.getElementById('ps-reset-filters-btn');

        function applyFilters() {
            const cards = document.querySelectorAll('[data-search-item]');
            let visible = 0;

            cards.forEach(function (card) {
                const cType = card.getAttribute('data-order-type') || 'all';
                const cStatus = card.getAttribute('data-order-status') || 'all';
                const daysAgo = parseInt(card.getAttribute('data-days-ago') || '0', 10);

                const typeOk = activeType === 'all' || cType === activeType;
                const statusOk = activeStatus === 'all' || cStatus === activeStatus;
                const periodOk = activePeriod === 'all' || daysAgo <= parseInt(activePeriod, 10);

                const filterOk = typeOk && statusOk && periodOk;
                card.dataset.statusMatch = filterOk ? '1' : '0';

                const searchOk = card.dataset.searchMatch !== '0';
                const show = filterOk && searchOk;
                card.classList.toggle('hidden', !show);
                if (show) visible++;
            });

            const counter = document.getElementById('b2b-page-result-count');
            if (counter) counter.textContent = String(visible);

            const emptyEl = document.getElementById('b2b-live-search-empty');
            if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
        }

        typeTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                activeType = this.dataset.typeFilter || 'all';
                typeTabs.forEach(function (t) {
                    const isActive = (t.dataset.typeFilter || 'all') === activeType;
                    t.classList.toggle('border-[#00877A]', isActive);
                    t.classList.toggle('text-[#00877A]', isActive);
                    t.classList.toggle('border-transparent', !isActive);
                    t.classList.toggle('text-slate-500', !isActive);
                });
                applyFilters();
            });
        });

        statusPills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                activeStatus = this.dataset.statusFilter || 'all';
                statusPills.forEach(function (p) {
                    const isActive = (p.dataset.statusFilter || 'all') === activeStatus;
                    p.classList.toggle('bg-[#00877A]', isActive);
                    p.classList.toggle('text-white', isActive);
                    p.classList.toggle('border', !isActive);
                    p.classList.toggle('border-slate-200', !isActive);
                    p.classList.toggle('bg-white', !isActive);
                    p.classList.toggle('text-slate-600', !isActive);
                });
                applyFilters();
            });
        });

        if (periodSelect) {
            periodSelect.addEventListener('change', function () {
                activePeriod = this.value || 'all';
                applyFilters();
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                activeType = 'all';
                activeStatus = 'all';
                activePeriod = 'all';
                if (periodSelect) periodSelect.value = 'all';
                const searchInput = document.getElementById('b2b-global-search');
                if (searchInput && window.b2bApplySearch) {
                    searchInput.value = '';
                    window.b2bApplySearch('', true);
                }
                document.querySelector('.ps-type-tab[data-type-filter="all"]')?.click();
                document.querySelector('.ps-status-pill[data-status-filter="all"]')?.click();
            });
        }

        window.addEventListener('b2b:search', applyFilters);
        applyFilters();
    })();
</script>
@endpush
