@extends('Mahasiswa atau Dosen (B2C).layouts.mahasiswa')

@section('title', 'Detail Pesanan & Pembayaran — ' . $order->order_code)
@section('nav', 'pesanan')

@push('styles')
<style>
    @page {
        size: A4 portrait;
        margin: 7mm 9mm;
    }
    @media print {
        body {
            font-size: 9.5px !important;
            line-height: 1.25 !important;
        }
        .b2c-enota-wrap {
            display: flex !important;
            flex-direction: column !important;
            gap: 5px !important;
        }
        .b2c-enota-wrap > * {
            margin-top: 0 !important;
        }
        .b2c-enota-kop {
            padding-bottom: 5px !important;
            margin-bottom: 0 !important;
            border-bottom-width: 1.5px !important;
        }
        .b2c-enota-kop .h-12.w-12 {
            width: 36px !important;
            height: 36px !important;
        }
        .b2c-enota-kop h2 {
            font-size: 12.5px !important;
            line-height: 1.15 !important;
        }
        .b2c-enota-kop p {
            font-size: 8.5px !important;
            line-height: 1.2 !important;
        }
        .b2c-enota-title h1 {
            font-size: 12px !important;
            line-height: 1.15 !important;
        }
        .b2c-enota-title p {
            font-size: 8.5px !important;
            line-height: 1.2 !important;
            margin-top: 1px !important;
        }
        .b2c-enota-banner {
            padding: 6px 10px !important;
            gap: 6px !important;
        }
        .b2c-enota-banner .gap-6 {
            gap: 12px !important;
        }
        .b2c-enota-banner .pl-6 {
            padding-left: 10px !important;
        }
        .b2c-enota-banner .text-base {
            font-size: 12px !important;
            line-height: 1.2 !important;
        }
        .b2c-enota-grid {
            display: grid !important;
            grid-template-columns: 1.55fr 1fr !important;
            gap: 8px !important;
            align-items: start !important;
        }
        .b2c-enota-col-left,
        .b2c-enota-col-right {
            display: flex !important;
            flex-direction: column !important;
            gap: 6px !important;
        }
        .b2c-enota-col-left > *,
        .b2c-enota-col-right > * {
            margin-top: 0 !important;
        }
        .b2c-enota-card {
            padding: 7px 10px !important;
        }
        .b2c-enota-card h2 {
            font-size: 10.5px !important;
            line-height: 1.2 !important;
        }
        .b2c-enota-card h3 {
            font-size: 11px !important;
            line-height: 1.2 !important;
            margin-top: 2px !important;
        }
        .b2c-enota-card .h-8.w-8 {
            width: 22px !important;
            height: 22px !important;
        }
        .b2c-enota-card .h-8.w-8 svg {
            width: 12px !important;
            height: 12px !important;
        }
        .b2c-enota-card .pb-3 {
            padding-bottom: 4px !important;
        }
        .b2c-enota-card .pt-3 {
            padding-top: 4px !important;
        }
        .b2c-enota-card .mt-4,
        .b2c-enota-card .mt-3\.5,
        .b2c-enota-card .mt-3 {
            margin-top: 5px !important;
        }
        .b2c-enota-card .p-3\.5,
        .b2c-enota-card .p-3,
        .b2c-enota-card .p-2\.5 {
            padding: 5px 7px !important;
        }
        .b2c-enota-card .gap-4,
        .b2c-enota-card .gap-3 {
            gap: 6px !important;
        }
        .b2c-enota-card .space-y-2 > * + * {
            margin-top: 3px !important;
        }
        .b2c-enota-item-row {
            flex-direction: row !important;
            gap: 8px !important;
        }
        .b2c-enota-ops-grid,
        .b2c-enota-contact-grid,
        .b2c-enota-qr-grid {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 5px 8px !important;
        }
        .b2c-enota-thumb {
            width: 44px !important;
            height: 44px !important;
        }
        .b2c-enota-desc {
            font-size: 9px !important;
            line-height: 1.22 !important;
            margin-top: 2px !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 2 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
        }
        .b2c-enota-notes {
            font-size: 9px !important;
            line-height: 1.22 !important;
            padding: 4px 7px !important;
            margin-top: 5px !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 3 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
        }
        #inline-qrpass-card .bg-\[\#00877A\] {
            padding: 5px 10px !important;
        }
        #inline-qrpass-card .p-5 {
            padding: 7px 10px !important;
        }
        #inline-qrpass-card .p-3 {
            padding: 5px !important;
        }
        #inline-qrpass-card .p-2\.5 {
            padding: 4px 6px !important;
        }
        #inline-qrpass-card .mt-3\.5,
        #inline-qrpass-card .mt-2\.5 {
            margin-top: 4px !important;
        }
        #inline-qrpass-card .space-y-3 > * + * {
            margin-top: 4px !important;
        }
        .b2c-enota-qr-row {
            flex-direction: row !important;
            align-items: flex-start !important;
            gap: 10px !important;
        }
        #inline-qrpass-svg {
            width: 84px !important;
            height: 84px !important;
        }
        .b2c-enota-total {
            font-size: 15px !important;
            line-height: 1.15 !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $invoice = $order->invoice;
    $firstItem = $order->items->first();
    $product = $firstItem?->product;
    $isLab = $order->order_type === 'lab_reservation';
    $isCourier = $isCourierDelivery ?? \App\Http\Controllers\MahasiswaB2CController::isCourierDelivery($order);
    $trackingNo = $trackingNumber ?? ($isCourier ? \App\Http\Controllers\MahasiswaB2CController::trackingNumber($order) : null);
    $statusMeta = \App\Http\Controllers\MahasiswaB2CController::statusMeta($order->status, $order);
    $isCancelled = $order->status === 'dibatalkan';
    $isReady = $order->status === 'siap_diambil';
    $isCompleted = $order->status === 'selesai';
    $isPaid = ! $isCancelled && $invoice && $invoice->payment_status === 'paid';
    $passCode = $invoice?->qr_pass_code ?: ('PASS-LAB-' . now()->format('Y') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT));
    $vaRaw = $invoice?->va_number ?: '887702107411032';
    $vaFormatted = trim(chunk_split($vaRaw, 4, ' '));
    $rejectionNote = null;
    if ($isCancelled && $order->notes && str_contains($order->notes, 'DITOLAK ADMIN RTPU:')) {
        $parts = explode('DITOLAK ADMIN RTPU:', $order->notes);
        $rejectionNote = trim(strtok(end($parts), "\n"));
    }
    $currentStep = $statusMeta['step'];
    $timelineSteps = [
        1 => ['title' => 'Pesanan & Verifikasi', 'sub' => $currentStep === 1 ? 'Ditinjau Admin RTPU' : $order->created_at->translatedFormat('d M Y, H:i')],
        2 => ['title' => 'Pembayaran 100%', 'sub' => $currentStep < 2 ? 'Menunggu Invoice' : ($currentStep === 2 ? 'Menunggu Pelunasan' : 'Lunas Terverifikasi')],
        3 => ['title' => 'Diproses Unit RTPU', 'sub' => $currentStep < 3 ? 'Menunggu Pelunasan' : ($currentStep === 3 ? 'Sedang Disiapkan' : 'Selesai Diproses')],
        4 => [
            'title' => $isLab ? 'Siap Digunakan' : ($isCourier ? 'Dalam Pengiriman (JNE)' : 'Siap Diambil'),
            'sub' => $isCourier
                ? ($currentStep < 4 ? 'Tahap Penyiapan' : ($currentStep === 4 ? 'Diserahkan ke Kurir JNE' : 'Terkirim ke Alamat'))
                : ($isLab
                    ? ($currentStep < 4 ? 'Tahap Penyiapan' : ($currentStep === 4 ? 'Siap di Lab' : 'Telah Digunakan'))
                    : ($currentStep < 4 ? 'Tahap Penyiapan' : ($currentStep === 4 ? 'Siap di Loket RTPU' : 'Telah Diambil'))),
        ],
        5 => ['title' => 'Selesai', 'sub' => $isCompleted ? $order->updated_at->translatedFormat('d M Y, H:i') : 'Serah Terima Akhir'],
    ];

    $qrPassPayload = [
        'passCode' => $passCode,
        'orderCode' => $order->order_code,
        'invoiceNumber' => $invoice?->invoice_number ?? $order->order_code,
        'customerName' => $portalUser->name ?? 'Sivitas PNJ',
        'customerId' => $portalUser->nim_nip ?? '-',
        'customerUnit' => $portalUser->prodi_unit ?? 'Politeknik Negeri Jakarta',
        'facilityName' => $product?->name ?? 'Reservasi Fasilitas Laboratorium PNJ',
        'unitName' => $product?->unit?->name ?? 'UPA-RTPU Kampus PNJ Depok',
        'bookingDate' => $order->booking_date ? $order->booking_date->translatedFormat('l, d F Y') : ($order->created_at->translatedFormat('d F Y')),
        'bookingSlot' => $order->booking_slot ?: 'Sesuai Jadwal Terkonfirmasi',
        'location' => $order->shipping_address ?: 'Gedung UPA-RTPU Kampus PNJ Depok',
        'totalFormatted' => 'Rp ' . number_format((float) ($invoice?->grand_total ?? $order->items->sum('subtotal')), 0, ',', '.'),
        'paidAt' => $invoice?->paid_at ? $invoice->paid_at->translatedFormat('d M Y, H:i') . ' WIB' : now()->translatedFormat('d M Y, H:i') . ' WIB',
        'statusLabel' => strtoupper($statusMeta['label']) . ' • LUNAS',
    ];
@endphp

<div class="b2c-enota-wrap space-y-4">
    {{-- Kop Cetak Resmi (Hanya tampil saat Print / Save as PDF) --}}
    <div class="b2c-enota-kop hidden print:flex items-center justify-between border-b-2 border-slate-900 pb-3 mb-4 print-avoid-break">
        <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-lg border-2 border-[#00877A] bg-[#F0FDFB] text-center leading-tight">
                <div>
                    <p class="text-sm font-extrabold text-[#00877A]">PNJ</p>
                    <p class="text-[8px] font-bold tracking-wider text-[#006E63]">PRIME</p>
                </div>
            </div>
            <div>
                <p class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Badan Layanan Umum &bull; Politeknik Negeri Jakarta</p>
                <h2 class="text-base font-extrabold text-slate-900">E-NOTA &amp; BUKTI TRANSAKSI RESMI UPA-RTPU</h2>
                <p class="text-[10px] text-slate-500">Jl. Prof. Dr. G.A. Siwabessy, Kampus Baru UI, Depok 16425 &bull; www.pnj.ac.id</p>
            </div>
        </div>
        <div class="text-right text-[10px] text-slate-600 tabular-nums">
            <p>Dicetak: <strong>{{ now()->translatedFormat('d M Y, H:i') }} WIB</strong></p>
            <p>Ref: <strong>{{ $order->order_code }}</strong></p>
        </div>
    </div>

    {{-- Breadcrumb & Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav class="no-print flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ url('/dashboard-mahasiswa') }}" class="hover:text-[#00877A]">Beranda</a>
                <span>&rsaquo;</span>
                <a href="{{ route('b2c.pesanan') }}" class="hover:text-[#00877A]">Pesanan Saya</a>
                <span>&rsaquo;</span>
                <span class="font-semibold text-slate-700">Detail Pesanan &amp; Pembayaran</span>
            </nav>
            <div class="mt-1 flex items-center gap-2.5">
                <a href="{{ route('b2c.pesanan') }}"
                   class="no-print flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-[#00877A] hover:text-[#00877A] active:scale-95"
                   aria-label="Kembali">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5M12 19l-7-7 7-7" />
                    </svg>
                </a>
                <div class="b2c-enota-title">
                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900">Detail Pesanan &amp; Pembayaran</h1>
                    <p class="text-xs text-slate-500">Rincian komprehensif transaksi pemesanan fasilitas riset laboratorium dan verifikasi pembayaran BLU PNJ.</p>
                </div>
            </div>
        </div>

        <button type="button" onclick="window.print()"
                class="no-print inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-xs transition-all hover:border-[#00877A] hover:text-[#00877A] active:scale-95">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9" />
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                <rect x="6" y="14" width="12" height="8" />
            </svg>
            <span>Cetak Bukti Transaksi</span>
        </button>
    </div>

    {{-- Top Invoice Banner --}}
    <div class="b2c-enota-banner print-avoid-break flex flex-wrap items-center justify-between gap-4 rounded-lg border-l-4 {{ $isCancelled ? 'border-rose-500' : 'border-[#00877A]' }} border-y border-r border-y-slate-200/80 border-r-slate-200/80 bg-white px-5 py-4 shadow-xs">
        <div class="flex flex-wrap items-center gap-6">
            <div>
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Nomor Invoice</p>
                <p class="mt-0.5 tabular-nums text-base font-extrabold text-slate-900">{{ $invoice?->invoice_number ?? $order->order_code }}</p>
            </div>
            <div class="border-l border-slate-200 pl-6">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Waktu Transaksi</p>
                <p class="mt-0.5 tabular-nums text-xs font-bold text-slate-800">{{ $order->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
            <div class="border-l border-slate-200 pl-6">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Kode Pesanan</p>
                <p class="mt-0.5 tabular-nums text-xs font-bold text-slate-800">{{ $order->order_code }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-bold {{ $statusMeta['badge_cls'] }}">
                <span class="h-2 w-2 rounded-full {{ $statusMeta['dot_cls'] }}"></span>
                <span>{{ $statusMeta['label'] }}</span>
            </span>

            @if ($isPaid)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                    Lunas 100%
                </span>
                @if ($invoice?->paid_at)
                    <p class="text-[11px] text-slate-500">Diverifikasi pada<br><strong class="text-slate-700">{{ $invoice->paid_at->translatedFormat('d M Y, H:i') }} WIB</strong></p>
                @endif
            @endif
        </div>
    </div>

    {{-- Timeline Lacak Status Pesanan (Sinkron Real-Time dengan Admin RTPU) --}}
    @if ($isCancelled)
        <section class="no-print rounded-xl border-2 border-rose-200 bg-rose-50/60 p-4 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="15" y1="9" x2="9" y2="15" />
                            <line x1="9" y1="9" x2="15" y2="15" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold text-rose-900">
                            Pesanan {{ $rejectionNote ? 'Ditolak oleh Admin RTPU' : 'Dibatalkan' }}
                        </h2>
                        <p class="mt-0.5 text-xs text-rose-800 leading-relaxed">
                            {{ $rejectionNote ?: 'Pesanan ini telah dibatalkan dan tagihan yang terkait sudah tidak berlaku.' }}
                        </p>
                    </div>
                </div>
                <span class="rounded-full border border-rose-200 bg-white px-2.5 py-0.5 tabular-nums text-[10.5px] font-bold text-rose-700">
                    Diperbarui: {{ $order->updated_at->translatedFormat('d M Y, H:i') }} WIB
                </span>
            </div>
        </section>
    @else
        <section class="no-print rounded-xl border {{ $isReady ? 'border-teal-300' : ($isCompleted ? 'border-emerald-300' : 'border-slate-200/80') }} bg-white p-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Timeline Lacak Status Pesanan</h2>
                    <p class="mt-0.5 text-xs font-semibold {{ $isReady ? 'text-[#00877A]' : ($isCompleted ? 'text-emerald-700' : 'text-slate-700') }}">
                        {{ $statusMeta['description'] }}
                    </p>
                </div>
                <span class="tabular-nums text-[11px] font-medium text-slate-400">
                    Update terakhir: {{ $order->updated_at->translatedFormat('d M Y, H:i') }} WIB
                </span>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                @foreach ($timelineSteps as $idx => $st)
                    @php
                        $isDone = $isCompleted || $currentStep > $idx;
                        $isCurrent = ! $isDone && $currentStep === $idx;
                    @endphp
                    <div class="flex flex-col items-center text-center">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full text-[11px] font-bold {{ $isDone ? 'bg-[#00877A] text-white' : ($isCurrent ? ($currentStep <= 2 ? 'bg-amber-500 text-white ring-4 ring-amber-500/15' : 'bg-[#00877A] text-white ring-4 ring-[#00877A]/15') : 'border border-slate-200 bg-slate-100 text-slate-400') }}">
                            @if ($isDone)
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7" /></svg>
                            @else
                                {{ $idx }}
                            @endif
                        </span>
                        <p class="mt-1.5 text-[11px] font-bold {{ $isDone || $isCurrent ? 'text-slate-900' : 'text-slate-400' }}">{{ $st['title'] }}</p>
                        <p class="mt-0.5 text-[10px] font-medium {{ $isCurrent ? ($currentStep <= 2 ? 'text-amber-600' : 'text-[#00877A]') : ($isDone ? 'text-[#00877A]' : 'text-slate-400') }}">{{ $st['sub'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Grid Konten 2 Kolom --}}
    <div class="b2c-enota-grid grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Kolom Kiri (8 cols): Item & Kontak Pemesan --}}
        <div class="b2c-enota-col-left space-y-4 lg:col-span-8">
            {{-- Informasi Item & Fasilitas Riset --}}
            <div class="b2c-enota-card print-avoid-break rounded-lg border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#00877A]/10 text-[#00877A]">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="14" rx="2" />
                                <path d="M7 21h10M12 17v4" />
                            </svg>
                        </span>
                        <h2 class="text-sm font-extrabold text-slate-900">Informasi Item &amp; Fasilitas Riset</h2>
                    </div>
                    <span class="rounded-full bg-[#00877A]/10 px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">
                        {{ $isLab ? '1 Sesi Terjadwal' : ($firstItem?->quantity ?? 1) . ' Unit Dipesan' }}
                    </span>
                </div>

                @foreach ($order->items as $item)
                    <div class="b2c-enota-item-row mt-4 flex flex-col gap-4 sm:flex-row">
                        <div class="b2c-enota-thumb flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200/70 bg-gradient-to-br from-slate-100 via-[#00877A]/10 to-teal-100/70 text-[#00877A]">
                            @if ($item->product?->resolved_image_url)
                                <img src="{{ $item->product->resolved_image_url }}" alt="{{ $item->product->name }}" class="h-full w-full object-cover">
                            @else
                                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="18" height="14" rx="2" />
                                    <path d="M7 21h10M12 17v4M8 9h8" />
                                </svg>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded bg-[#00877A]/10 px-2 py-0.5 text-[10px] font-bold text-[#00877A]">
                                    {{ $item->product?->unit?->name ?? 'UPA-RTPU PNJ' }}
                                </span>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                    {{ $item->product?->category?->name ?? 'Riset Terapan' }}
                                </span>
                            </div>
                            <h3 class="mt-1.5 text-base font-extrabold text-slate-900">{{ $item->product?->name ?? 'Produk Riset' }}</h3>
                            <p class="b2c-enota-desc mt-1 text-xs leading-relaxed text-slate-500">
                                {{ $item->product?->description }}
                            </p>
                        </div>
                    </div>
                @endforeach

                {{-- Grid Detail Operasional --}}
                <div class="b2c-enota-ops-grid mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-3">
                        <p class="text-[10px] font-semibold text-slate-400">{{ $isLab ? 'Jadwal Pemakaian Lab' : 'Estimasi Penyelesaian' }}</p>
                        <p class="mt-0.5 text-xs font-bold text-slate-800">
                            @if ($order->booking_date)
                                {{ $order->booking_date->translatedFormat('l, d F Y') }} ({{ $order->booking_slot }})
                            @else
                                {{ $order->estimasi_hari ?? 1 }} Hari Kerja
                            @endif
                        </p>
                    </div>
                    <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-3">
                        <p class="text-[10px] font-semibold text-slate-400">Lokasi Laboratorium / Pengiriman</p>
                        <p class="mt-0.5 text-xs font-bold text-slate-800">{{ $order->shipping_address ?: 'Gedung UPA-RTPU Kampus PNJ Depok' }}</p>
                    </div>
                </div>

                @if ($order->notes)
                    <div class="b2c-enota-notes mt-3 rounded-lg border border-sky-200/80 bg-sky-50/60 p-3 text-xs text-slate-700">
                        <span class="font-bold text-[#006E63]">Catatan &amp; Keperluan Riset:</span> {{ $order->notes }}
                    </div>
                @endif

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                    <span class="font-medium text-slate-500">Subtotal Item</span>
                    <span class="tabular-nums text-sm font-extrabold text-slate-900">
                        Rp {{ number_format((float) $order->items->sum('subtotal'), 0, ',', '.') }}
                    </span>
                </div>
            </div>

            {{-- Kartu QR Pass Akses Laboratorium (Langsung Tampil untuk Sewa Lab Lunas) --}}
            @if ($isPaid && $isLab)
            <div id="inline-qrpass-card" class="print-avoid-break overflow-hidden rounded-xl border border-[#00877A]/35 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-[#00877A] px-5 py-3.5 text-white">
                    <div>
                        <p class="text-[10px] font-bold tracking-wider text-teal-100 uppercase">Pass Digital Akses Laboratorium</p>
                        <h2 class="mt-0.5 text-sm font-extrabold">QR Pass Reservasi Fasilitas Lab &bull; PNJ Prime</h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-[10px] font-extrabold tracking-wide text-white uppercase">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m5 12 5 5L20 7" />
                        </svg>
                        LUNAS / TERKONFIRMASI
                    </span>
                </div>

                <div class="p-5">
                    <div class="b2c-enota-qr-row flex flex-col items-center gap-5 sm:flex-row sm:items-start">
                        {{-- Kotak QR Tajam Background Putih --}}
                        <div class="flex shrink-0 flex-col items-center">
                            <div class="rounded-xl border-2 border-dashed border-[#00877A]/35 bg-white p-3 shadow-xs">
                                <svg id="inline-qrpass-svg" class="qrpass-dynamic-svg block rounded bg-white" width="148" height="148" viewBox="0 0 29 29" fill="none" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges" role="img" aria-label="QR Pass {{ $passCode }}"></svg>
                            </div>
                            <div class="mt-2.5 flex items-center gap-1.5">
                                <span class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 tabular-nums text-[11px] font-extrabold text-slate-800">
                                    #{{ $passCode }}
                                </span>
                                <button type="button" data-copy-passcode="{{ $passCode }}"
                                        class="no-print rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-bold text-[#00877A] hover:bg-[#00877A]/5 active:scale-95">
                                    Salin
                                </button>
                            </div>
                        </div>

                        {{-- Informasi Penting QR Pass --}}
                        <div class="min-w-0 flex-1 space-y-3">
                            <div>
                                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Fasilitas Laboratorium</p>
                                <p class="mt-0.5 text-base font-extrabold text-slate-900">{{ $product?->name ?? 'Reservasi Fasilitas Lab PNJ' }}</p>
                                <p class="text-[11px] font-medium text-[#00877A]">{{ $product?->unit?->name ?? 'UPA-RTPU Kampus PNJ Depok' }}</p>
                            </div>

                            <div class="b2c-enota-qr-grid grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2">
                                <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-2.5">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">Kode Pesanan</p>
                                    <p class="mt-0.5 tabular-nums font-extrabold text-slate-900">{{ $order->order_code }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-2.5">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">Nama Pemesan</p>
                                    <p class="mt-0.5 truncate font-extrabold text-slate-900">{{ $portalUser->name }}</p>
                                    <p class="tabular-nums text-[10px] text-slate-500">ID: {{ $portalUser->nim_nip ?? '-' }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-2.5 sm:col-span-2">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">Tanggal &amp; Slot Jam</p>
                                    <p class="mt-0.5 font-extrabold text-slate-900">
                                        {{ $order->booking_date ? $order->booking_date->translatedFormat('l, d F Y') : '-' }}
                                        <span class="font-semibold text-[#00877A]">&bull; {{ $order->booking_slot ?? '-' }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="no-print flex flex-wrap items-center gap-2 pt-1">
                                <button type="button" data-download-qrpass-png
                                        class="inline-flex items-center gap-2 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white shadow-sm transition-all hover:bg-[#006E63] hover:shadow-md active:scale-95">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                        <polyline points="7 10 12 15 17 10" />
                                        <line x1="12" y1="15" x2="12" y2="3" />
                                    </svg>
                                    <span>Unduh QR Pass (.PNG)</span>
                                </button>
                                <button type="button" data-open-qrpass
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition-all hover:border-[#00877A] hover:text-[#00877A] active:scale-95">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" />
                                    </svg>
                                    <span>Perbesar QR Pass</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3.5 rounded-lg border border-amber-200 bg-amber-50/80 px-3 py-2 text-[11px] leading-relaxed text-amber-800">
                        <strong>Protokol K3 &amp; Akses Lab:</strong> Tunjukkan QR Pass ini (versi PNG atau cetak) beserta KTM / kartu pegawai asli kepada laboran di pintu masuk laboratorium.
                    </div>
                </div>
            </div>
            @endif

            {{-- Informasi Kontak Pemesan (Mahasiswa / Dosen) --}}
            <div class="b2c-enota-card print-avoid-break rounded-lg border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#00877A]/10 text-[#00877A]">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                    </span>
                    <h2 class="text-sm font-extrabold text-slate-900">Informasi Kontak Pemesan (Sivitas PNJ)</h2>
                </div>

                <div class="b2c-enota-contact-grid mt-3.5 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] text-slate-400">Nama Lengkap &amp; NIM/NIP</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $portalUser->name }}</p>
                        <p class="tabular-nums text-[11px] text-slate-500">ID: {{ $portalUser->nim_nip ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-400">Program Studi / Unit</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $portalUser->prodi_unit ?? 'Politeknik Negeri Jakarta' }}</p>
                        <p class="text-[11px] text-slate-500">Politeknik Negeri Jakarta</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-400">Email &amp; WhatsApp</p>
                        <p class="mt-0.5 font-bold text-slate-800">{{ $portalUser->email }}</p>
                        <p class="tabular-nums text-[11px] text-slate-500">{{ $portalUser->phone ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-400">Status Otorisasi Akun</p>
                        <p class="mt-0.5 inline-flex items-center gap-1 font-bold text-[#00877A]">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            Terverifikasi SSO Kampus PNJ
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (4 cols): Metode Pembayaran & Rincian Biaya + Tombol QR Pass --}}
        <div class="b2c-enota-col-right space-y-4 lg:col-span-4">
            {{-- Metode & Status Pembayaran --}}
            <div class="b2c-enota-card print-avoid-break rounded-lg border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#00877A]/10 text-[#00877A]">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="6" width="20" height="12" rx="2" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                    </span>
                    <h2 class="text-sm font-extrabold text-slate-900">Metode &amp; Status Pembayaran</h2>
                </div>

                <div class="mt-3.5 rounded-lg border border-slate-200/80 bg-slate-50/70 p-3.5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-extrabold text-slate-900">
                            {{ $invoice?->payment_method === 'qris' ? 'QRIS Dinamis BLU PNJ' : 'Bank Mandiri Virtual Account' }}
                        </p>
                        <span class="rounded bg-[#00877A]/10 px-2 py-0.5 text-[10px] font-bold text-[#00877A]">BLU PNJ</span>
                    </div>
                    @if ($invoice?->payment_method !== 'qris')
                        <p class="mt-2 text-[10px] text-slate-400">Nomor Virtual Account (MVA)</p>
                        <p class="mt-0.5 tabular-nums text-sm font-extrabold tracking-wider text-slate-900">{{ $vaFormatted }}</p>
                    @endif
                </div>

                <div class="mt-3.5 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Status Pesanan</span>
                        <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $statusMeta['badge_cls'] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusMeta['dot_cls'] }}"></span>
                            <span>{{ $statusMeta['label'] }}</span>
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Status Transaksi</span>
                        @if ($isCancelled || $invoice?->payment_status === 'expired')
                            <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700">
                                Dibatalkan / Kedaluwarsa
                            </span>
                        @elseif ($isPaid)
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                Lunas 100% (Settlement)
                            </span>
                        @else
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">
                                Menunggu Pembayaran
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">ID Transaksi BLU</span>
                        <span class="tabular-nums font-bold text-slate-800">{{ $invoice?->invoice_number ?? '-' }}</span>
                    </div>
                    @if ($invoice?->paid_at)
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Waktu Pembayaran</span>
                            <span class="tabular-nums font-semibold text-slate-700">{{ $invoice->paid_at->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Rincian Biaya & Tombol Aksi --}}
            <div class="b2c-enota-card print-avoid-break rounded-lg border border-slate-200/80 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-extrabold text-slate-900">Rincian Biaya</h2>

                <div class="mt-3 space-y-2 border-b border-slate-100 pb-3 text-xs">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Dasar Pengenaan (DPP)</span>
                        <span class="tabular-nums font-bold text-slate-900">Rp {{ number_format((float) ($invoice?->dpp ?? 0), 0, ',', '.') }}</span>
                    </div>
                    @if ((float) ($invoice?->ppn_amount ?? 0) > 0)
                        <div class="flex items-center justify-between text-slate-600">
                            <span>PPN</span>
                            <span class="tabular-nums font-bold text-slate-900">Rp {{ number_format((float) $invoice->ppn_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((float) ($invoice?->shipping_cost ?? 0) > 0)
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Ongkos Kirim (JNE Reguler)</span>
                            <span class="tabular-nums font-bold text-slate-900">Rp {{ number_format((float) $invoice->shipping_cost, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Biaya Layanan BLU PNJ</span>
                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Rp 0</span>
                    </div>
                </div>

                <div class="mt-3">
                    <p class="text-[11px] font-semibold text-slate-500">Total Pembayaran (100% Lunas)</p>
                    <p class="b2c-enota-total mt-0.5 tabular-nums text-2xl font-extrabold text-[#00877A]">
                        Rp {{ number_format((float) ($invoice?->grand_total ?? 0), 0, ',', '.') }}
                    </p>
                </div>

                <div class="no-print mt-4 space-y-2">
                    @if ($isCancelled)
                        <div class="rounded-lg border border-rose-200 bg-rose-50/70 p-3 text-[11px] text-rose-800">
                            <p class="font-bold">Pesanan Dibatalkan / Ditolak</p>
                            <p class="mt-0.5 leading-relaxed">Transaksi ini sudah tidak aktif. Anda dapat mengajukan pesanan baru melalui katalog.</p>
                        </div>
                        <a href="{{ route('b2c.katalog') }}"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition-all hover:border-[#00877A] hover:text-[#00877A] active:scale-95">
                            <span>Kembali ke Katalog Utama</span>
                        </a>
                    @elseif ($isPaid)
                        @if ($isReady && ! $isLab)
                            @if ($isCourier)
                                <div class="rounded-lg border border-teal-200 bg-teal-50/70 p-3 text-[11px] text-[#006E63] space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="inline-flex items-center gap-1.5 font-extrabold text-[#006E63]">
                                            <svg width="14" height="14" class="shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M10 17h4V5H2v12h3" />
                                                <path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1" />
                                                <circle cx="7.5" cy="17.5" r="2.5" />
                                                <circle cx="17.5" cy="17.5" r="2.5" />
                                            </svg>
                                            <span>Info Pengiriman JNE Reguler</span>
                                        </p>
                                        <span class="rounded border border-teal-200 bg-white px-1.5 py-0.5 text-[9.5px] font-bold text-[#00877A]">Dalam Pengiriman</span>
                                    </div>
                                    <div class="space-y-1 rounded-md border border-teal-200/70 bg-white/90 px-2.5 py-2 text-[10.5px] text-slate-700">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">Nomor Resi</span>
                                            <span class="font-mono font-extrabold text-slate-900 tabular-nums">{{ $trackingNo }}</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">Estimasi Tiba</span>
                                            <span class="font-bold text-[#00877A]">1&ndash;2 hari kerja</span>
                                        </div>
                                        <div class="border-t border-slate-100 pt-1">
                                            <p class="text-[10px] text-slate-400">Alamat Tujuan</p>
                                            <p class="mt-0.5 font-semibold leading-snug text-slate-800">{{ $order->shipping_address ?: 'Alamat pemesan terdaftar' }}</p>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="rounded-lg border border-teal-200 bg-teal-50/70 p-3 text-[11px] text-[#006E63]">
                                    <p class="font-bold">&#10003; Pesanan Siap Diambil</p>
                                    <p class="mt-0.5 leading-relaxed">Tunjukkan kode pesanan <strong>{{ $order->order_code }}</strong> &amp; KTM/kartu pegawai di loket <strong>Gedung AA Lt. 2 Unit RTPU</strong>.</p>
                                </div>
                            @endif
                        @elseif ($isCompleted)
                            <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-[11px] text-emerald-800">
                                <p class="font-bold">&#10003; Pesanan Selesai &amp; Diserahterimakan</p>
                                <p class="mt-0.5">Terima kasih telah menggunakan layanan resmi UPA-RTPU PNJ.</p>
                            </div>
                        @endif
                        @if ($isLab)
                            <button type="button" id="open-qrpass-modal-btn" data-open-qrpass
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-all hover:bg-[#006E63] hover:shadow-md active:scale-95">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="7" />
                                    <rect x="14" y="3" width="7" height="7" />
                                    <rect x="3" y="14" width="7" height="7" />
                                    <path d="M14 14h3v3h-3zM18 18h3v3h-3z" />
                                </svg>
                                <span>Lihat QR Pass Akses Lab</span>
                            </button>
                            <button type="button" data-download-qrpass-png
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-[#00877A] bg-[#00877A]/5 px-4 py-2.5 text-xs font-bold text-[#00877A] transition-all hover:bg-[#00877A] hover:text-white active:scale-95">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                    <polyline points="7 10 12 15 17 10" />
                                    <line x1="12" y1="15" x2="12" y2="3" />
                                </svg>
                                <span>Unduh QR Pass (.PNG)</span>
                            </button>
                        @endif
                        <button type="button" onclick="window.print()"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg {{ $isLab ? 'border border-slate-200 bg-white text-slate-700 hover:border-[#00877A] hover:text-[#00877A]' : 'bg-[#00877A] text-white shadow-sm hover:bg-[#006E63] hover:shadow-md' }} px-4 py-2.5 text-xs font-bold transition-all active:scale-95">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <path d="M14 2v6h6M8 13h8M8 17h5" />
                            </svg>
                            <span>Unduh E-Nota Resmi (PDF)</span>
                        </button>
                    @elseif ($order->status === 'menunggu_verifikasi')
                        <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3 text-[11px] text-amber-800">
                            <p class="font-bold">Menunggu Verifikasi Admin RTPU</p>
                            <p class="mt-0.5 leading-relaxed">Pembayaran akan dibuka setelah Admin RTPU menyetujui pesanan dan menerbitkan invoice resmi.</p>
                        </div>
                    @else
                        <a href="{{ route('b2c.pembayaran') }}"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-all hover:bg-[#006E63] active:scale-95">
                            <span>Bayar Sekarang (VA / QRIS)</span>
                        </a>
                    @endif
                </div>

                <div class="mt-3.5 rounded-lg border border-slate-200/70 bg-slate-50 p-2.5 text-[10px] leading-relaxed text-slate-500">
                    Transaksi ini sah dan terdaftar resmi pada Sistem BLU Politeknik Negeri Jakarta.
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal 07a: QR Pass Akses Lab (Khusus Reservasi Lab setelah pembayaran terkonfirmasi) --}}
@if ($isPaid && $isLab)
<div id="b2c-qrpass-modal"
     class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 p-4 backdrop-blur-[2px]"
     role="dialog" aria-modal="true" aria-labelledby="qrpass-modal-title">
    <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-2xl">
        {{-- Teal Header --}}
        <div class="flex items-start justify-between bg-[#00877A] px-5 py-4 text-white">
            <div>
                <p class="text-[10px] font-bold tracking-wider text-teal-100 uppercase">Pass Digital Akses Laboratorium</p>
                <h3 id="qrpass-modal-title" class="mt-0.5 text-sm font-extrabold">Politeknik Negeri Jakarta &bull; UPA-RTPU</h3>
                <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-bold">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m5 12 5 5L20 7" />
                    </svg>
                    LUNAS / TERKONFIRMASI
                </span>
            </div>
            <button type="button" data-close-qrpass
                    class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10 text-white hover:bg-white/20"
                    aria-label="Tutup QR Pass">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M18 6 6 18M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="p-5">
            {{-- QR Code Box --}}
            <div class="mx-auto flex w-fit flex-col items-center rounded-xl border-2 border-dashed border-[#00877A]/30 bg-white p-4">
                <svg id="qrpass-svg-code" class="qrpass-dynamic-svg block rounded bg-white" width="168" height="168" viewBox="0 0 29 29" fill="none" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges" role="img" aria-label="QR Pass {{ $passCode }}"></svg>
            </div>

            {{-- Pass Code Pill --}}
            <div class="mt-3 flex items-center justify-center gap-2">
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1 tabular-nums text-xs font-extrabold text-slate-800">
                    #{{ $passCode }}
                </span>
                <button type="button" id="copy-passcode-btn" data-copy-passcode="{{ $passCode }}"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#00877A] hover:bg-[#00877A]/5 active:scale-95">
                    Salin
                </button>
            </div>

            <div class="mt-3 text-center">
                <p class="text-sm font-extrabold text-slate-900">{{ $product?->name ?? 'Reservasi Fasilitas Lab PNJ' }}</p>
                <p class="mt-0.5 text-[11px] text-slate-500">{{ $product?->unit?->name ?? 'UPA-RTPU Kampus PNJ Depok' }}</p>
            </div>

            {{-- Ticket Grid --}}
            <div class="mt-4 grid grid-cols-2 gap-2.5 border-t border-dashed border-slate-200 pt-4 text-xs">
                <div class="rounded-lg border border-slate-200/70 bg-slate-50/60 p-2.5">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Tanggal &amp; Slot Jam</p>
                    <p class="mt-0.5 font-bold text-slate-800">
                        {{ $order->booking_date ? $order->booking_date->translatedFormat('d M Y') : 'Pengambilan RTPU' }}
                    </p>
                    <p class="text-[10px] text-slate-500">{{ $order->booking_slot ?? ($order->order_code) }}</p>
                </div>
                <div class="rounded-lg border border-slate-200/70 bg-slate-50/60 p-2.5">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Nama Pemesan</p>
                    <p class="mt-0.5 truncate font-bold text-slate-800">{{ $portalUser->name }}</p>
                    <p class="tabular-nums text-[10px] text-slate-500">ID: {{ $portalUser->nim_nip ?? '-' }}</p>
                </div>
                <div class="rounded-lg border border-slate-200/70 bg-slate-50/60 p-2.5">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Status Pembayaran</p>
                    <p class="mt-0.5 tabular-nums font-extrabold text-[#00877A]">Rp {{ number_format((float) $invoice->grand_total, 0, ',', '.') }}</p>
                    <p class="text-[10px] font-bold text-emerald-700">LUNAS / TERKONFIRMASI</p>
                </div>
                <div class="rounded-lg border border-slate-200/70 bg-slate-50/60 p-2.5">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Kode Pesanan</p>
                    <p class="mt-0.5 truncate tabular-nums font-bold text-slate-800">{{ $order->order_code }}</p>
                    <p class="truncate tabular-nums text-[10px] text-slate-500">{{ $invoice->invoice_number }}</p>
                </div>
            </div>

            {{-- K3 Notice --}}
            <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-[11px] leading-relaxed text-amber-800">
                <strong>Protokol K3 &amp; Akses Lab:</strong> Wajib menunjukkan QR Pass ini beserta KTM / kartu pegawai asli kepada laboran di pintu masuk dan mematuhi SOP K3.
            </div>

            {{-- Footer Actions --}}
            <div class="mt-4 grid grid-cols-2 gap-2.5">
                <button type="button" id="download-qrpass-btn" data-download-qrpass-png
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#00877A] bg-white py-2 text-xs font-bold text-[#00877A] hover:bg-[#00877A]/5 active:scale-95">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" y1="15" x2="12" y2="3" />
                    </svg>
                    <span>Unduh QR Pass (.PNG)</span>
                </button>
                <button type="button" id="print-eticket-btn"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#00877A] py-2 text-xs font-bold text-white shadow-sm hover:bg-[#006E63] active:scale-95">
                    <span>Cetak e-Tiket (PDF)</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const qrPassData = @json($qrPassPayload);

        // 1. Generator Matriks QR 29x29 Deterministik (Tajam di SVG maupun Canvas PNG)
        function buildQrMatrix(seedText) {
            const size = 29;
            const grid = Array.from({ length: size }, () => Array(size).fill(0));
            const reserved = Array.from({ length: size }, () => Array(size).fill(false));

            const placeFinder = (r0, c0) => {
                for (let r = -1; r <= 7; r++) {
                    for (let c = -1; c <= 7; c++) {
                        const rr = r0 + r;
                        const cc = c0 + c;
                        if (rr < 0 || rr >= size || cc < 0 || cc >= size) continue;
                        reserved[rr][cc] = true;
                        const inOuter = r >= 0 && r <= 6 && c >= 0 && c <= 6 && (r === 0 || r === 6 || c === 0 || c === 6);
                        const inCenter = r >= 2 && r <= 4 && c >= 2 && c <= 4;
                        grid[rr][cc] = (inOuter || inCenter) ? 1 : 0;
                    }
                }
            };

            // 3 Finder Patterns + 1 Alignment Pattern (20..24)
            placeFinder(0, 0);
            placeFinder(0, size - 7);
            placeFinder(size - 7, 0);

            for (let r = 20; r <= 24; r++) {
                for (let c = 20; c <= 24; c++) {
                    reserved[r][c] = true;
                    const border = r === 20 || r === 24 || c === 20 || c === 24;
                    const center = r === 22 && c === 22;
                    grid[r][c] = (border || center) ? 1 : 0;
                }
            }

            // Timing patterns
            for (let i = 8; i < size - 8; i++) {
                reserved[6][i] = true;
                reserved[i][6] = true;
                grid[6][i] = i % 2 === 0 ? 1 : 0;
                grid[i][6] = i % 2 === 0 ? 1 : 0;
            }

            // Center emblem reserved area (13..15)
            for (let r = 13; r <= 15; r++) {
                for (let c = 13; c <= 15; c++) {
                    reserved[r][c] = true;
                    grid[r][c] = 0;
                }
            }

            // Deterministic PRNG seeded by passCode + orderCode
            let h = 2166136261;
            const str = String(seedText || 'PNJ-PRIME-QR');
            for (let i = 0; i < str.length; i++) {
                h ^= str.charCodeAt(i);
                h = Math.imul(h, 16777619);
            }
            const nextBit = () => {
                h ^= h << 13;
                h ^= h >>> 17;
                h ^= h << 5;
                return (h >>> 0) % 100 < 52 ? 1 : 0;
            };

            for (let r = 0; r < size; r++) {
                for (let c = 0; c < size; c++) {
                    if (!reserved[r][c]) {
                        grid[r][c] = nextBit();
                    }
                }
            }
            return grid;
        }

        const qrMatrix = buildQrMatrix(`${qrPassData.passCode}|${qrPassData.orderCode}|${qrPassData.invoiceNumber}`);

        // Render QR Matrix ke semua elemen SVG QR Pass di halaman & modal
        function populateQrSvgs() {
            const svgs = document.querySelectorAll('.qrpass-dynamic-svg');
            if (!svgs.length) return;
            const ns = 'http://www.w3.org/2000/svg';
            let pathData = '';
            for (let r = 0; r < qrMatrix.length; r++) {
                for (let c = 0; c < qrMatrix[r].length; c++) {
                    if (qrMatrix[r][c] === 1) {
                        pathData += `M${c} ${r}h1v1h-1z`;
                    }
                }
            }

            svgs.forEach((svg) => {
                svg.innerHTML = '';
                const bg = document.createElementNS(ns, 'rect');
                bg.setAttribute('width', '29');
                bg.setAttribute('height', '29');
                bg.setAttribute('fill', '#FFFFFF');
                svg.appendChild(bg);

                const path = document.createElementNS(ns, 'path');
                path.setAttribute('d', pathData);
                path.setAttribute('fill', '#0F172A');
                svg.appendChild(path);

                const accent = document.createElementNS(ns, 'rect');
                accent.setAttribute('x', '13.2');
                accent.setAttribute('y', '13.2');
                accent.setAttribute('width', '2.6');
                accent.setAttribute('height', '2.6');
                accent.setAttribute('rx', '0.45');
                accent.setAttribute('fill', '#00877A');
                svg.appendChild(accent);
            });
        }
        populateQrSvgs();

        // 2. Modal QR Pass
        const modal = document.getElementById('b2c-qrpass-modal');
        const openModal = () => {
            modal?.classList.remove('hidden');
            modal?.classList.add('flex');
        };
        const closeModal = () => {
            modal?.classList.add('hidden');
            modal?.classList.remove('flex');
        };

        document.querySelectorAll('[data-open-qrpass]').forEach((b) => b.addEventListener('click', openModal));
        document.querySelectorAll('[data-close-qrpass]').forEach((b) => b.addEventListener('click', closeModal));
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        document.getElementById('print-eticket-btn')?.addEventListener('click', () => {
            closeModal();
            setTimeout(() => window.print(), 120);
        });

        // 3. Salin Kode Pass
        document.querySelectorAll('[data-copy-passcode]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(btn.dataset.copyPasscode || '');
                    const prev = btn.textContent;
                    btn.textContent = 'Tersalin!';
                    setTimeout(() => { btn.textContent = prev; }, 1500);
                } catch (_) {}
            });
        });

        // 4. Helper Gambar Rounded Rect & Text Wrapping untuk Canvas PNG
        function drawRoundRect(ctx, x, y, w, h, r) {
            const radius = Math.min(r, w / 2, h / 2);
            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.arcTo(x + w, y, x + w, y + h, radius);
            ctx.arcTo(x + w, y + h, x, y + h, radius);
            ctx.arcTo(x, y + h, x, y, radius);
            ctx.arcTo(x, y, x + w, y, radius);
            ctx.closePath();
        }

        function drawWrappedText(ctx, text, x, y, maxWidth, lineHeight, maxLines = 2) {
            const words = String(text || '-').split(/\s+/);
            const lines = [];
            let current = '';

            for (const word of words) {
                const test = current ? `${current} ${word}` : word;
                if (ctx.measureText(test).width > maxWidth && current) {
                    lines.push(current);
                    current = word;
                    if (lines.length === maxLines - 1) break;
                } else {
                    current = test;
                }
            }
            if (current) lines.push(current);

            if (lines.length > maxLines) {
                lines.length = maxLines;
            }
            lines.forEach((line, idx) => {
                let output = line;
                if (idx === maxLines - 1 && ctx.measureText(output).width > maxWidth) {
                    while (output.length > 3 && ctx.measureText(output + '…').width > maxWidth) {
                        output = output.slice(0, -1);
                    }
                    output += '…';
                }
                ctx.fillText(output, x, y + idx * lineHeight);
            });
            return lines.length;
        }

        // 5. Render Kartu QR Pass Resolusi Tinggi ke PNG (Background Putih Bersih)
        function generateQrPassCanvas() {
            const W = 960;
            const H = 1280;
            const canvas = document.createElement('canvas');
            canvas.width = W;
            canvas.height = H;
            const ctx = canvas.getContext('2d');
            if (!ctx) throw new Error('Canvas 2D context unavailable');

            // Background putih bersih penuh (opaque, tidak transparan / hitam)
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, W, H);

            // Bingkai kartu utama
            const pad = 36;
            const cardX = pad;
            const cardY = pad;
            const cardW = W - pad * 2;
            const cardH = H - pad * 2;

            ctx.save();
            drawRoundRect(ctx, cardX, cardY, cardW, cardH, 24);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#CBD5E1';
            ctx.stroke();
            ctx.clip();

            // Header Teal PNJ
            const headerH = 166;
            ctx.fillStyle = '#00877A';
            ctx.fillRect(cardX, cardY, cardW, headerH);

            ctx.fillStyle = '#CCFBF1';
            ctx.font = '700 18px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('PASS DIGITAL AKSES LABORATORIUM', cardX + 42, cardY + 54);

            ctx.fillStyle = '#FFFFFF';
            ctx.font = '800 30px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('Politeknik Negeri Jakarta • UPA-RTPU', cardX + 42, cardY + 96);

            // Status Pill LUNAS / TERKONFIRMASI di Header
            drawRoundRect(ctx, cardX + 42, cardY + 114, 305, 36, 18);
            ctx.fillStyle = '#ECFDF5';
            ctx.fill();
            ctx.fillStyle = '#047857';
            ctx.font = '800 17px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('✓  ' + qrPassData.statusLabel, cardX + 60, cardY + 138);

            // Logo PNJ kanan header
            drawRoundRect(ctx, cardX + cardW - 122, cardY + 42, 80, 80, 16);
            ctx.fillStyle = 'rgba(255,255,255,0.16)';
            ctx.fill();
            ctx.fillStyle = '#FFFFFF';
            ctx.textAlign = 'center';
            ctx.font = '800 24px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('PNJ', cardX + cardW - 82, cardY + 80);
            ctx.font = '700 12px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('PRIME', cardX + cardW - 82, cardY + 102);
            ctx.textAlign = 'left';

            // Kotak QR Code Tajam (Background Putih + Quiet Zone)
            const qrOuterSize = 372;
            const qrOuterX = Math.round((W - qrOuterSize) / 2);
            const qrOuterY = cardY + headerH + 34;

            drawRoundRect(ctx, qrOuterX, qrOuterY, qrOuterSize, qrOuterSize, 20);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.setLineDash([8, 6]);
            ctx.lineWidth = 2.5;
            ctx.strokeStyle = '#00877A';
            ctx.stroke();
            ctx.setLineDash([]);

            const modulePx = 11; // 29 * 11 = 319px crisp integer grid
            const qrDrawSize = qrMatrix.length * modulePx;
            const qrStartX = Math.round(qrOuterX + (qrOuterSize - qrDrawSize) / 2);
            const qrStartY = Math.round(qrOuterY + (qrOuterSize - qrDrawSize) / 2);

            ctx.imageSmoothingEnabled = false;
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(qrStartX - 12, qrStartY - 12, qrDrawSize + 24, qrDrawSize + 24);
            ctx.fillStyle = '#0F172A';
            for (let r = 0; r < qrMatrix.length; r++) {
                for (let c = 0; c < qrMatrix[r].length; c++) {
                    if (qrMatrix[r][c] === 1) {
                        ctx.fillRect(qrStartX + c * modulePx, qrStartY + r * modulePx, modulePx, modulePx);
                    }
                }
            }
            // Aksen tengah QR
            ctx.fillStyle = '#00877A';
            ctx.fillRect(qrStartX + 13 * modulePx + 2, qrStartY + 13 * modulePx + 2, 3 * modulePx - 4, 3 * modulePx - 4);
            ctx.imageSmoothingEnabled = true;

            // Pill Kode Pass
            const passPillY = qrOuterY + qrOuterSize + 24;
            const passText = '#' + qrPassData.passCode;
            ctx.font = '800 22px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
            const passPillW = Math.max(280, ctx.measureText(passText).width + 56);
            const passPillX = Math.round((W - passPillW) / 2);

            drawRoundRect(ctx, passPillX, passPillY, passPillW, 44, 12);
            ctx.fillStyle = '#F1F5F9';
            ctx.fill();
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = '#CBD5E1';
            ctx.stroke();
            ctx.fillStyle = '#0F172A';
            ctx.textAlign = 'center';
            ctx.fillText(passText, W / 2, passPillY + 30);

            // Nama Fasilitas Lab & Unit
            const titleY = passPillY + 82;
            ctx.fillStyle = '#0F172A';
            ctx.font = '800 26px "Plus Jakarta Sans", Arial, sans-serif';
            drawWrappedText(ctx, qrPassData.facilityName, W / 2, titleY, cardW - 100, 34, 2);

            ctx.fillStyle = '#00877A';
            ctx.font = '700 18px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText(qrPassData.unitName, W / 2, titleY + 56);
            ctx.textAlign = 'left';

            // Garis pemisah putus-putus
            const divY = titleY + 84;
            ctx.beginPath();
            ctx.setLineDash([7, 6]);
            ctx.moveTo(cardX + 40, divY);
            ctx.lineTo(cardX + cardW - 40, divY);
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#CBD5E1';
            ctx.stroke();
            ctx.setLineDash([]);

            // Grid 4 Kotak Informasi Penting
            const gridY = divY + 26;
            const boxGap = 20;
            const boxW = (cardW - 80 - boxGap) / 2;
            const boxH = 112;

            const infoBoxes = [
                {
                    label: 'KODE PESANAN',
                    value: qrPassData.orderCode,
                    sub: 'Invoice: ' + qrPassData.invoiceNumber,
                    x: cardX + 40,
                    y: gridY,
                    accent: '#0F172A',
                },
                {
                    label: 'NAMA PEMESAN',
                    value: qrPassData.customerName,
                    sub: 'NIM/NIP: ' + qrPassData.customerId,
                    x: cardX + 40 + boxW + boxGap,
                    y: gridY,
                    accent: '#0F172A',
                },
                {
                    label: 'TANGGAL & SLOT JAM',
                    value: qrPassData.bookingDate,
                    sub: 'Slot: ' + qrPassData.bookingSlot,
                    x: cardX + 40,
                    y: gridY + boxH + boxGap,
                    accent: '#006E63',
                },
                {
                    label: 'STATUS PEMBAYARAN',
                    value: qrPassData.statusLabel,
                    sub: qrPassData.totalFormatted + ' • ' + qrPassData.paidAt,
                    x: cardX + 40 + boxW + boxGap,
                    y: gridY + boxH + boxGap,
                    accent: '#047857',
                },
            ];

            infoBoxes.forEach((box) => {
                drawRoundRect(ctx, box.x, box.y, boxW, boxH, 14);
                ctx.fillStyle = '#F8FAFC';
                ctx.fill();
                ctx.lineWidth = 1.5;
                ctx.strokeStyle = '#E2E8F0';
                ctx.stroke();

                ctx.fillStyle = '#64748B';
                ctx.font = '700 14px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.fillText(box.label, box.x + 20, box.y + 30);

                ctx.fillStyle = box.accent;
                ctx.font = '800 20px "Plus Jakarta Sans", Arial, sans-serif';
                drawWrappedText(ctx, box.value, box.x + 20, box.y + 62, boxW - 40, 24, 1);

                ctx.fillStyle = '#475569';
                ctx.font = '600 14px "Plus Jakarta Sans", Arial, sans-serif';
                drawWrappedText(ctx, box.sub, box.x + 20, box.y + 92, boxW - 40, 18, 1);
            });

            // Notice K3 & Footer
            const noticeY = gridY + (boxH + boxGap) * 2 + 6;
            drawRoundRect(ctx, cardX + 40, noticeY, cardW - 80, 74, 12);
            ctx.fillStyle = '#FFFBEB';
            ctx.fill();
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = '#FDE68A';
            ctx.stroke();

            ctx.fillStyle = '#92400E';
            ctx.font = '700 14px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('PROTOKOL K3 & AKSES LABORATORIUM:', cardX + 58, noticeY + 28);
            ctx.font = '500 14px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('Tunjukkan QR Pass ini beserta KTM / kartu pegawai asli kepada laboran saat masuk lab.', cardX + 58, noticeY + 53);

            ctx.fillStyle = '#64748B';
            ctx.font = '600 13px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Dokumen Digital Resmi BLU Politeknik Negeri Jakarta • PNJ Prime', W / 2, cardY + cardH - 22);
            ctx.textAlign = 'left';

            ctx.restore();
            return canvas;
        }

        function triggerDownloadUrl(url, filename) {
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
        }

        function handleDownloadQrPassPng(triggerBtn) {
            const labelEl = triggerBtn?.querySelector('span');
            const originalLabel = labelEl ? labelEl.textContent : '';
            if (labelEl) labelEl.textContent = 'Menyiapkan PNG...';
            if (triggerBtn) triggerBtn.disabled = true;

            const safeCode = String(qrPassData.orderCode || qrPassData.passCode || 'LAB-PNJ')
                .replace(/[^A-Za-z0-9_-]+/g, '-');
            const filename = `QR-Pass-${safeCode}.png`;

            const finish = (ok) => {
                if (triggerBtn) triggerBtn.disabled = false;
                if (labelEl) {
                    labelEl.textContent = ok ? '✓ PNG Terunduh' : originalLabel;
                    if (ok) {
                        setTimeout(() => { labelEl.textContent = originalLabel; }, 2000);
                    }
                }
            };

            try {
                const canvas = generateQrPassCanvas();
                if (typeof canvas.toBlob === 'function') {
                    canvas.toBlob((blob) => {
                        if (blob) {
                            const url = URL.createObjectURL(blob);
                            triggerDownloadUrl(url, filename);
                            setTimeout(() => URL.revokeObjectURL(url), 1500);
                            finish(true);
                        } else {
                            const dataUrl = canvas.toDataURL('image/png');
                            triggerDownloadUrl(dataUrl, filename);
                            finish(true);
                        }
                    }, 'image/png', 1.0);
                } else {
                    const dataUrl = canvas.toDataURL('image/png');
                    triggerDownloadUrl(dataUrl, filename);
                    finish(true);
                }
            } catch (_) {
                finish(false);
                // Fallback aman ke cetak halaman jika browser memblokir ekspor canvas
                closeModal();
                window.print();
            }
        }

        document.querySelectorAll('[data-download-qrpass-png]').forEach((btn) => {
            btn.addEventListener('click', () => handleDownloadQrPassPng(btn));
        });
    })();
</script>
@endpush
