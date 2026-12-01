@extends('mitra.layouts.app')

@section('title', 'Pelacakan Pesanan #' . $order->order_code)
@section('nav', 'pesanan')
@section('search_placeholder', 'Cari pesanan, produk, atau nomor invoice...')

@php
    $firstItem = $order->items->first();
    $product = $firstItem?->product;
    $invoice = $order->invoice;
    $companyName = $mitra->company_name ?: ($order->user?->company_name ?: 'PT Inovasi Teknologi Nusantara');
    $picName = $mitra->name ?: ($order->user?->name ?: 'Budi Santoso');
    $npwp = $mitra->npwp ?: ($order->user?->npwp ?: '0123456789012345');
    $isQrisPayment = ($invoice?->payment_method === 'qris');
    $paymentMethodLabel = $isQrisPayment ? 'QRIS Kas BLU PNJ' : 'Mandiri Virtual Account (BLU)';
    $qtyTotal = (int) $order->items->sum('quantity');
    $unitLabel = $order->order_type === 'lab_reservation' ? 'Sesi' : 'Unit';
    $typeLabel = match ($order->order_type) {
        'ready_stock' => 'Ready Stock Langsung',
        'pre_order' => 'Make-to-Order (Pre-Order)',
        'lab_reservation' => 'Reservasi Fasilitas Lab',
        default => 'Pesanan B2B',
    };

    $bastNumber = $meta['bast_number'] ?? ('#BAST-PNJ-' . now()->format('Y') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT));
    $trxRef = 'TRX-PNJ-' . ($invoice?->paid_at?->format('Ymd') ?? now()->format('Ymd')) . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    $estimasiSelesai = $order->created_at
        ? $order->created_at->copy()->addWeekdays($order->estimasi_hari ?? 7)->locale('id')->translatedFormat('d F Y')
        : now()->addWeekdays(7)->locale('id')->translatedFormat('d F Y');

    $statusBadge = match ($order->status) {
        'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi Admin RTPU', 'class' => 'border-amber-200 bg-amber-50 text-amber-800'],
        'menunggu_pembayaran' => ['label' => 'Menunggu Pelunasan (100%)', 'class' => 'border-amber-200 bg-amber-50 text-amber-800'],
        'diproses' => ['label' => $order->order_type === 'ready_stock' ? 'Dalam Penyiapan & Kalibrasi' : 'Dalam Proses Fabrikasi', 'class' => 'border-teal-200 bg-[#E6F4F2] text-[#007266]'],
        'siap_diambil' => ['label' => 'Dikirim / Siap Diambil', 'class' => 'border-teal-200 bg-[#E6F4F2] text-[#007266]'],
        'selesai' => ['label' => 'Selesai & Diserahterimakan', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-700'],
        default => ['label' => 'Dibatalkan / Ditolak', 'class' => 'border-rose-200 bg-rose-50 text-rose-700'],
    };

    $stageRank = match ($order->status) {
        'menunggu_verifikasi' => 2,
        'menunggu_pembayaran' => 3,
        'diproses' => 4,
        'siap_diambil' => 5,
        'selesai' => 6,
        default => 0,
    };

    $printSteps = [
        ['no' => 1, 'label' => 'Pengajuan & Registrasi Pesanan B2B'],
        ['no' => 2, 'label' => 'Verifikasi Kapasitas / Stok Gudang RTPU'],
        ['no' => 3, 'label' => 'Penerbitan Invoice & Pelunasan 100% BLU'],
        ['no' => 4, 'label' => $order->order_type === 'ready_stock' ? 'Penyiapan, Kalibrasi & Quality Control' : 'Fabrikasi Instrumen & Quality Control'],
        ['no' => 5, 'label' => 'Pengiriman / Serah Terima & BAST Resmi'],
    ];
@endphp

@push('styles')
<style>
    @page {
        size: A4 portrait;
        margin: 10mm 12mm;
    }

    @media print {
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        html, body {
            display: block !important;
            background: #ffffff !important;
            color: #0f172a !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
        }

        body > div.flex,
        body > div.flex > div.flex {
            display: block !important;
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
        }

        #b2b-sidebar,
        header,
        footer,
        #b2b-search-status-bar,
        #b2b-logout-modal,
        #pd-modal-invoice,
        #pd-modal-va,
        #pd-modal-payment-success,
        #pd-modal-review,
        .pd-web-screen,
        .no-print,
        .print\:hidden {
            display: none !important;
        }

        main {
            display: block !important;
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        #pd-print-berkas-sheet {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            break-after: avoid !important;
            page-break-after: avoid !important;
        }

        .print-avoid-break {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
    }
</style>
@endpush

@section('content')
<div class="pd-web-screen space-y-4">
    {{-- ===================================================================== --}}
    {{-- BREADCRUMB & HEADER PELACAKAN                                         --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400 no-print">
                <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A]">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <a href="{{ route('b2b.pesanan.index') }}" class="hover:text-[#00877A]">Status Pesanan</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="tabular-nums font-semibold text-[#00877A]">Pelacakan #{{ $order->order_code }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                    Pelacakan Status {{ $order->order_type === 'ready_stock' ? 'Pesanan Ready Stock' : 'Pre-Order B2B' }}
                </h1>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $statusBadge['class'] }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    {{ $statusBadge['label'] }}
                </span>
            </div>
            <p class="mt-0.5 text-xs text-slate-500">
                Pemantauan terpusat alur validasi spesifikasi, pelunasan resmi 100%, manufaktur &amp; serah terima BAST BLU Politeknik Negeri Jakarta.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 no-print">
            <a href="{{ route('b2b.pesanan.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 active:scale-95">
                &larr; Daftar Pesanan
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-[#00877A] hover:text-[#00877A] active:scale-95">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Cetak Berkas
            </button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- MULTI-STATE CONTROLLER: STATE A s/d STATE E BERDASARKAN STATUS        --}}
    {{-- ===================================================================== --}}

    @if ($order->status === 'menunggu_verifikasi')
        {{-- ================================================================= --}}
        {{-- STATE A (07a): MENUNGGU VERIFIKASI & PENERBITAN INVOICE ADMIN     --}}
        {{-- ================================================================= --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4 transition-all duration-300 hover:shadow-md">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2 text-xs">
                    <span class="rounded bg-[#E6F4F2] px-2 py-0.5 font-bold text-[#00877A]">RINCIAN SPESIFIKASI INSTRUMEN RISET</span>
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $typeLabel }}</span>
                </div>
                <span class="tabular-nums text-xs font-bold text-slate-700">Kode Registrasi: #{{ $order->order_code }}</span>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 items-center">
                <div class="lg:col-span-8 space-y-2">
                    <p class="text-[11px] font-bold tracking-wider text-[#00877A] uppercase">{{ $product?->unit?->name ?? 'UPA-RTPU PNJ' }}</p>
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $product?->name ?? 'Produk Riset B2B PNJ' }}</h2>
                    <p class="text-xs leading-relaxed text-slate-600">{{ $product?->description }}</p>

                    <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px]">
                        <span class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700">PPN 11% Siap</span>
                        <span class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700">
                            {{ $financials['pph23_applicable'] ? 'PPh 23 (2%)' : 'Barang Fisik (Non-PPh 23)' }}
                        </span>
                        <span class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700">e-Meterai Rp 10.000</span>
                        <span class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700">BAST Resmi BLU</span>
                    </div>
                </div>

                <div class="lg:col-span-4 rounded-lg border border-slate-200/80 bg-slate-50 p-4 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Kuantitas Pemesanan</span>
                        <strong class="tabular-nums text-slate-900">{{ $qtyTotal }} {{ $unitLabel }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Estimasi Nilai Kontrak</span>
                        <strong class="tabular-nums text-slate-900">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Target Selesai</span>
                        <strong class="tabular-nums text-[#00877A]">{{ $estimasiSelesai }}</strong>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2">
                        <span class="text-slate-500">Skema Tagihan</span>
                        <strong class="text-[#00877A]">Pelunasan Penuh (100%)</strong>
                    </div>
                </div>
            </div>
        </section>

        {{-- Log Alur Tahapan State A --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Log Alur Tahapan Pengadaan &amp; Manufaktur</h2>
                    <p class="text-[11px] text-slate-500">Status diperbarui otomatis oleh sistem terintegrasi BLU Politeknik Negeri Jakarta.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#00877A]"></span>
                    Real-time Live Tracker
                </span>
            </div>

            <div class="space-y-3 text-xs">
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="flex-1 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-slate-900">1. Pengajuan Diterima <span class="ml-1 rounded bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700">Selesai</span></p>
                            <span class="tabular-nums text-[11px] text-slate-500">{{ $order->created_at?->locale('id')->translatedFormat('d F Y, H:i') }} WIB</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-600">Formulir spesifikasi Make-to-Order telah diverifikasi dan diterima oleh sistem antrean BLU PNJ.</p>
                        @if ($order->attachment_path)
                            <p class="mt-1.5 inline-flex items-center gap-1 rounded bg-white px-2 py-0.5 text-[10px] font-semibold text-[#00877A] border border-teal-200">
                                Lampiran: {{ basename($order->attachment_path) }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-amber-400 bg-amber-50 text-amber-700">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <div class="flex-1 rounded-lg border-2 border-amber-300 bg-amber-50/50 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-slate-900">2. Verifikasi Kapasitas Manufaktur <span class="ml-1 rounded bg-amber-100 px-2 py-0.5 text-[10px] text-amber-800">Sedang Diproses</span></p>
                            <span class="text-[11px] font-semibold text-amber-800">Menunggu Verifikasi Admin RTPU</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-600">
                            Peninjauan kelayakan produksi &amp; alokasi bahan baku oleh Admin RTPU dan Kepala Bengkel {{ $product?->unit?->name }} sebelum penerbitan Invoice resmi.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3 opacity-65">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-slate-400">3</span>
                    <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <div class="flex items-center justify-between">
                            <p class="font-bold text-slate-700">3. Penerbitan Invoice Resmi &amp; Pelunasan 100% <span class="ml-1 rounded bg-slate-200 px-2 py-0.5 text-[10px] text-slate-600">Mendatang</span></p>
                            <span class="text-[11px] text-slate-400">Menunggu Tahap Sebelumnya</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">Dokumen Invoice Resmi BLU PNJ beserta nomor Virtual Account (100% Lunas) akan diterbitkan setelah verifikasi disetujui.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 opacity-65">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-slate-400">4</span>
                    <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <div class="flex items-center justify-between">
                            <p class="font-bold text-slate-700">4. Konfirmasi Pembayaran &amp; Mulai Fabrikasi <span class="ml-1 rounded bg-slate-200 px-2 py-0.5 text-[10px] text-slate-600">Mendatang</span></p>
                            <span class="text-[11px] text-slate-400">Terjadwal</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">Fabrikasi instrumen dan kalibrasi akurasi dimulai setelah pelunasan 100% terverifikasi.</p>
                    </div>
                </div>
            </div>
        </section>

    @elseif ($order->status === 'menunggu_pembayaran')
        {{-- ================================================================= --}}
        {{-- STATE B (07b): INVOICE TERBIT & MENUNGGU PELUNASAN 100%           --}}
        {{-- ================================================================= --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4 transition-all duration-300 hover:shadow-md">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-slate-500 font-semibold">Nomor Registrasi:</span>
                    <span class="tabular-nums rounded bg-[#E6F4F2] px-2 py-0.5 font-bold text-[#00877A]">#{{ $order->order_code }}</span>
                    <span class="rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ $typeLabel }}</span>
                </div>
                <span class="tabular-nums text-[11px] text-slate-500">
                    Pengajuan: <strong>{{ $order->created_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB</strong> &bull;
                    Estimasi Selesai: <strong class="text-slate-800">{{ $estimasiSelesai }}</strong>
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 items-start">
                <div class="lg:col-span-7 space-y-3">
                    <div>
                        <p class="text-[11px] font-bold tracking-wider text-[#00877A] uppercase">{{ $product?->unit?->name }}</p>
                        <h2 class="text-lg font-extrabold text-slate-900">{{ $product?->name }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $product?->description }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 text-[11px]">
                        <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-2.5">
                            <p class="text-slate-400">Kuantitas</p>
                            <p class="tabular-nums font-bold text-slate-800">{{ $qtyTotal }} {{ $unitLabel }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-2.5">
                            <p class="text-slate-400">PPN 11%</p>
                            <p class="tabular-nums font-bold text-slate-800">Rp {{ number_format($financials['ppn_amount'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-2.5">
                            <p class="text-slate-400">e-Meterai</p>
                            <p class="tabular-nums font-bold text-slate-800">Rp {{ number_format($financials['emeterai_amount'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-2.5">
                            <p class="text-slate-400">BAST</p>
                            <p class="font-bold text-emerald-700">Siap Terbit</p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 rounded-lg border border-slate-200/80 bg-slate-50 p-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Total Tagihan Resmi (100% Lunas)</span>
                        <span class="tabular-nums text-lg font-extrabold text-slate-900">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                    </div>

                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 space-y-1">
                        <div class="flex items-center justify-between font-bold text-amber-900">
                            <span>Pelunasan Penuh (100%)</span>
                            <span class="text-amber-700">Menunggu Pembayaran</span>
                        </div>
                        <p class="text-[11px] text-amber-800">Jatuh tempo: {{ $invoice?->due_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB</p>
                    </div>

                    <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11px]">
                        <div>
                            <p class="text-slate-400">No. Invoice Resmi</p>
                            <p class="tabular-nums font-bold text-slate-900">{{ $invoice?->invoice_number ?? '-' }}</p>
                        </div>
                        <span class="rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ $paymentMethodLabel }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Log Alur Tahapan State B --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Log Alur Tahapan Pengadaan &amp; Manufaktur</h2>
                    <p class="text-[11px] text-slate-500">Prosedur operasional baku pengadaan &amp; penagihan resmi BLU Politeknik Negeri Jakarta.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">Real-time Live Tracker</span>
            </div>

            <div class="space-y-3 text-xs">
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="flex-1 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3">
                        <p class="font-bold text-slate-900">1. Pengajuan Diterima <span class="ml-1 rounded bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700">Selesai</span></p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Formulir &amp; spesifikasi pesanan tercatat resmi di sistem BLU PNJ.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="flex-1 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3">
                        <p class="font-bold text-slate-900">2. Verifikasi Kelayakan &amp; Kapasitas <span class="ml-1 rounded bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700">Selesai</span></p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Disetujui Admin RTPU &amp; Unit {{ $product?->unit?->name }} untuk diproses.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-amber-400 bg-amber-50 text-amber-700">3</span>
                    <div class="flex-1 rounded-lg border-2 border-amber-300 bg-amber-50/40 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-slate-900">3. Penerbitan Invoice Resmi &amp; Pelunasan 100% <span class="ml-1 rounded bg-amber-100 px-2 py-0.5 text-[10px] text-amber-800">Sedang Diproses</span></p>
                            <span class="rounded bg-rose-50 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-700">
                                Jatuh tempo: {{ $invoice?->due_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-700">
                            <strong>Menunggu Pelunasan Penuh (100%) oleh Mitra Industri.</strong> Dokumen invoice resmi (<strong>{{ $invoice?->invoice_number }}</strong>) telah diterbitkan oleh unit keuangan RTPU PNJ.
                        </p>

                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3.5">
                            <div>
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Total Tagihan Pelunasan (100%)</p>
                                <p class="tabular-nums text-lg font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 no-print">
                                <button type="button" onclick="window.pdOpenModal('invoice')"
                                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                                    Pratinjau Invoice
                                </button>
                                <button type="button" onclick="window.pdOpenModal('va')"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-1.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                                    Lihat Invoice &amp; Bayar &rarr;
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-3 opacity-60">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-slate-400">4</span>
                    <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <p class="font-bold text-slate-700">4. Konfirmasi Pembayaran &amp; Mulai Fabrikasi / Penyiapan <span class="ml-1 rounded bg-slate-200 px-2 py-0.5 text-[10px] text-slate-600">Mendatang</span></p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Dimulai segera setelah pembayaran VA Mandiri BLU 100% Lunas terverifikasi.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- MODAL 07b.1: FAKTUR TAGIHAN RESMI (INVOICE B2B) --}}
        <div id="pd-modal-invoice" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
            <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4 text-xs">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#00877A] text-white">
                            <svg width="18" height="18" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16l3-2 2 2 2-2 2 2 3-2V8z"/><path d="M14 2v6h6"/></svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">FAKTUR TAGIHAN RESMI (INVOICE B2B) <span class="ml-1 rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] text-[#00877A]">RESMI BLU</span></h3>
                            <p class="text-[11px] text-slate-500">Badan Layanan Umum (BLU) Politeknik Negeri Jakarta &bull; Unit Layanan RTPU</p>
                        </div>
                    </div>
                    <button type="button" onclick="window.pdCloseModals()" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
                </div>

                <div class="grid grid-cols-2 gap-3 rounded-lg border border-slate-200/80 bg-slate-50 p-3 sm:grid-cols-4">
                    <div>
                        <p class="text-[10px] text-slate-400">No. Invoice</p>
                        <p class="tabular-nums font-bold text-[#00877A]">{{ $invoice?->invoice_number }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-400">No. Purchase Order</p>
                        <p class="tabular-nums font-bold text-slate-800">#{{ $order->order_code }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-400">Tanggal Terbit</p>
                        <p class="tabular-nums font-semibold text-slate-800">{{ $invoice?->created_at?->locale('id')->translatedFormat('d F Y') }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-400">Jatuh Tempo</p>
                        <p class="tabular-nums font-bold text-rose-600">{{ $invoice?->due_at?->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-200/80 p-3">
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Penerbit Tagihan (Billed By)</p>
                        <p class="mt-1 font-bold text-[#00877A]">Politeknik Negeri Jakarta (BLU PNJ)</p>
                        <p class="text-[11px] text-slate-500">Jl. Prof. Dr. G.A. Siwabessy, Kampus UI Depok 16425</p>
                        <p class="mt-0.5 tabular-nums text-[11px] text-slate-600">NPWP: 00.123.456.7-412.000</p>
                    </div>
                    <div class="rounded-lg border border-slate-200/80 p-3">
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Ditujukan Kepada (Billed To)</p>
                        <p class="mt-1 font-bold text-slate-900">{{ $companyName }}</p>
                        <p class="text-[11px] text-slate-600">PIC: {{ $picName }}</p>
                        <p class="text-[11px] text-slate-500">{{ $order->shipping_address }}</p>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5">
                    <div>
                        <p class="font-bold text-amber-900">Status: Menunggu Pelunasan Penuh (100%)</p>
                        <p class="text-[11px] text-amber-800">Pengerjaan dimulai otomatis setelah pelunasan terverifikasi.</p>
                    </div>
                    <span class="tabular-nums text-base font-extrabold text-amber-900">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200/80">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50 text-[10px] font-bold text-slate-500 uppercase">
                            <tr>
                                <th class="px-3 py-2 text-left">Deskripsi Layanan / Produk</th>
                                <th class="px-3 py-2 text-center">Qty</th>
                                <th class="px-3 py-2 text-right">Harga Satuan</th>
                                <th class="px-3 py-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $it)
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <p class="font-bold text-slate-900">{{ $it->product?->name }}</p>
                                        <p class="text-[10px] text-slate-500">SKU: {{ $it->product?->code }}</p>
                                    </td>
                                    <td class="tabular-nums px-3 py-2.5 text-center font-semibold">{{ $it->quantity }} {{ $unitLabel }}</td>
                                    <td class="tabular-nums px-3 py-2.5 text-right">Rp {{ number_format($it->unit_price, 0, ',', '.') }}</td>
                                    <td class="tabular-nums px-3 py-2.5 text-right font-bold">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-teal-200 bg-[#E6F4F2]/50 p-3 space-y-2">
                        <p class="text-[10px] font-bold text-[#00877A] uppercase">Kanal Pembayaran Resmi Terintegrasi</p>
                        <div class="flex items-center justify-between rounded bg-white px-3 py-2 border border-teal-200">
                            <div>
                                <p class="text-[10px] text-slate-500">Bank Mandiri VA (BLU PNJ)</p>
                                <p class="tabular-nums text-sm font-extrabold text-slate-900">{{ $invoice?->va_number }}</p>
                            </div>
                            <button type="button" onclick="navigator.clipboard?.writeText('{{ $invoice?->va_number }}'); this.textContent='Tersalin!';"
                                    class="rounded border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-700">Salin</button>
                        </div>
                        <p class="text-[10px] text-[#007266]">Verifikasi otomatis 1–3 menit tanpa upload bukti manual.</p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 space-y-1 text-[11px]">
                        <div class="flex justify-between">
                            <span class="text-slate-500">DPP (Produk + Ongkir)</span>
                            <span class="tabular-nums font-bold">Rp {{ number_format($financials['dpp_net'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">PPN 11%</span>
                            <span class="tabular-nums font-semibold">Rp {{ number_format($financials['ppn_amount'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">PPh 23</span>
                            <span class="tabular-nums font-semibold">{{ $financials['pph23_amount'] > 0 ? '− Rp ' . number_format($financials['pph23_amount'], 0, ',', '.') : 'Rp 0' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">e-Meterai PERURI</span>
                            <span class="tabular-nums font-semibold">Rp {{ number_format($financials['emeterai_amount'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-200 pt-2">
                            <span class="font-bold text-slate-900">Total Pelunasan (100%)</span>
                            <span class="tabular-nums text-base font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 no-print">
                    <button type="button" onclick="window.print()"
                            class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 font-semibold text-slate-700 hover:bg-slate-50 active:scale-95">
                        Unduh / Cetak Faktur (PDF)
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="window.pdCloseModals()"
                                class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 font-semibold text-slate-600 hover:bg-slate-50">
                            Tutup
                        </button>
                        <button type="button" onclick="window.pdOpenModal('va')"
                                class="rounded-lg bg-[#00877A] px-4 py-2 font-bold text-white hover:bg-[#007266] active:scale-95">
                            Bayar Sekarang via VA &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- MODAL 07b.2: PEMBAYARAN VA MANDIRI BLU (100% LUNAS) --}}
        <div id="pd-modal-va" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">ESCROW BLU PNJ &bull; PROTOKOL KEUANGAN RESMI</span>
                        <h3 class="mt-1 text-base font-extrabold text-slate-900">Selesaikan Pembayaran Anda</h3>
                        <p class="text-[11px] text-slate-500">No. Tagihan: <strong class="tabular-nums">{{ $invoice?->invoice_number }}</strong> &bull; Pelunasan Penuh 100%</p>
                    </div>
                    <button type="button" onclick="window.pdCloseModals()" class="rounded p-1 text-slate-400 hover:bg-slate-100">&times;</button>
                </div>

                <div class="flex items-center justify-between rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs">
                    <div>
                        <p class="font-bold text-amber-900">Selesaikan pembayaran sebelum</p>
                        <p class="text-[11px] text-amber-700">Jatuh tempo: {{ $invoice?->due_at?->locale('id')->translatedFormat('d F Y, H:i') }} WIB</p>
                    </div>
                    <span class="tabular-nums rounded border border-amber-300 bg-white px-2.5 py-1 font-extrabold text-amber-700">23:59:57</span>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-12 items-center justify-center rounded bg-[#003d79] text-[10px] font-extrabold text-white">mandiri</span>
                            <div>
                                <p class="text-xs font-bold text-slate-900">Bank Mandiri</p>
                                <p class="text-[10px] text-slate-500">Mandiri Virtual Account (Escrow BLU PNJ)</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Verifikasi Otomatis</span>
                    </div>

                    <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                        <div>
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Nomor Virtual Account</p>
                            <p class="tabular-nums text-lg font-extrabold text-slate-900">{{ $invoice?->va_number }}</p>
                        </div>
                        <button type="button" onclick="navigator.clipboard?.writeText('{{ $invoice?->va_number }}'); this.textContent='Tersalin!';"
                                class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                            Salin
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-lg border border-teal-200 bg-[#E6F4F2] px-4 py-3">
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase">Total Tagihan</p>
                        <p class="text-[11px] font-semibold text-[#007266]">Pelunasan Penuh (100% Full Payment)</p>
                    </div>
                    <span class="tabular-nums text-lg font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                </div>

                <div class="space-y-1.5 text-xs">
                    <details open class="rounded-lg border border-slate-200 p-3">
                        <summary class="cursor-pointer font-bold text-slate-800">Livin' by Mandiri (m-Banking) <span class="ml-1 rounded bg-[#E6F4F2] px-1.5 py-0.5 text-[10px] text-[#00877A]">Direkomendasikan</span></summary>
                        <ol class="mt-2 list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                            <li>Buka aplikasi Livin' by Mandiri &rarr; menu Bayar &rarr; Multipayment.</li>
                            <li>Pilih penyedia jasa <strong>PNJ BLU (89412)</strong> dan masukkan VA <strong>{{ $invoice?->va_number }}</strong>.</li>
                            <li>Pastikan nominal <strong>Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</strong> dan konfirmasi transaksi.</li>
                        </ol>
                    </details>
                </div>

                <form method="POST" action="{{ route('b2b.pesanan.bayar', $order->id) }}" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @csrf
                    <button type="submit"
                            class="flex items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                        Cek Status Pembayaran (Verifikasi Lunas)
                    </button>
                    <button type="button" onclick="window.print()"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                        Unduh Panduan (PDF)
                    </button>
                </form>
            </div>
        </div>

    @elseif ($order->status === 'diproses')
        {{-- ================================================================= --}}
        {{-- STATE C (07c): PEMBAYARAN TERVERIFIKASI / DALAM PRODUKSI          --}}
        {{-- ================================================================= --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4 transition-all duration-300 hover:shadow-md">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-slate-500 font-semibold">Nomor Registrasi:</span>
                    <span class="tabular-nums rounded bg-[#E6F4F2] px-2 py-0.5 font-bold text-[#00877A]">#{{ $order->order_code }}</span>
                    <span class="rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ $typeLabel }}</span>
                </div>
                <span class="tabular-nums text-[11px] text-slate-500">
                    Estimasi Selesai: <strong class="text-slate-800">{{ $estimasiSelesai }}</strong>
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 items-start">
                <div class="lg:col-span-7 space-y-2.5">
                    <p class="text-[11px] font-bold tracking-wider text-[#00877A] uppercase">{{ $product?->unit?->name }}</p>
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $product?->name }}</h2>
                    <p class="text-xs leading-relaxed text-slate-600">{{ $product?->description }}</p>
                    <div class="flex flex-wrap gap-2 text-[11px] pt-1">
                        <span class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold">Kuantitas: {{ $qtyTotal }} {{ $unitLabel }}</span>
                        <span class="rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700">Invoice &amp; Faktur Pajak Terverifikasi</span>
                    </div>
                </div>

                <div class="lg:col-span-5 rounded-lg border border-slate-200/80 bg-slate-50 p-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Total Nilai Kontrak</span>
                        <span class="tabular-nums text-lg font-extrabold text-slate-900">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 space-y-1">
                        <div class="flex items-center justify-between font-bold text-emerald-800">
                            <span>Pelunasan Penuh (100%)</span>
                            <span>Lunas (Terverifikasi)</span>
                        </div>
                        <p class="tabular-nums text-[11px] text-emerald-700">
                            Invoice: {{ $invoice?->invoice_number ?? '-' }} &bull; Dibayar: {{ $invoice?->paid_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </div>
                    @if (session('payment_success'))
                        <button type="button" onclick="window.pdOpenModal('payment-success')"
                                class="w-full rounded-lg bg-[#00877A] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#007266] no-print">
                            Lihat Bukti Verifikasi Pembayaran
                        </button>
                    @endif
                </div>
            </div>
        </section>

        {{-- Log Alur Tahapan State C --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900">Log Alur Tahapan Pengadaan &amp; Manufaktur</h2>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">Real-time Live Tracker</span>
            </div>

            <div class="space-y-3 text-xs">
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">&#10003;</span>
                    <div class="flex-1 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3">
                        <p class="font-bold text-slate-900">1. Pengajuan Diterima <span class="ml-1 rounded bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700">Selesai</span></p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">&#10003;</span>
                    <div class="flex-1 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3">
                        <p class="font-bold text-slate-900">2. Verifikasi Kapasitas &amp; Kelayakan RTPU <span class="ml-1 rounded bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700">Selesai</span></p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">&#10003;</span>
                    <div class="flex-1 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3">
                        <p class="font-bold text-slate-900">3. Penerbitan Invoice Resmi &amp; Pelunasan 100% <span class="ml-1 rounded bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700">Selesai &amp; Lunas</span></p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Pelunasan penuh 100% telah terverifikasi pada Rekening Kas BLU PNJ ({{ $invoice?->invoice_number }}).</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-amber-400 bg-amber-50 text-amber-700">4</span>
                    <div class="flex-1 rounded-lg border-2 border-amber-300 bg-amber-50/40 p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-slate-900">4. Konfirmasi Pembayaran &amp; {{ $order->order_type === 'ready_stock' ? 'Penyiapan Kalibrasi Gudang' : 'Proses Fabrikasi Instrumen' }}
                                <span class="ml-1 rounded bg-amber-100 px-2 py-0.5 text-[10px] text-amber-800">Sedang Diproses</span>
                            </p>
                            <span class="tabular-nums text-[11px] font-semibold text-amber-800">Target Selesai: {{ $estimasiSelesai }}</span>
                        </div>
                        <p class="text-[11px] leading-relaxed text-slate-700">
                            Tim teknis {{ $product?->unit?->name }} sedang melaksanakan proses perakitan, kalibrasi instrumen, dan quality control sebelum penerbitan Berita Acara Serah Terima (BAST).
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- MODAL 07b.3: PEMBAYARAN VA BERHASIL --}}
        <div id="pd-modal-payment-success" class="fixed inset-0 z-50 {{ session('payment_success') ? 'flex' : 'hidden' }} items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#00877A] text-white">
                    <svg width="24" height="24" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                </div>
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">Pembayaran Virtual Account Berhasil!</h3>
                    <p class="mt-1 text-xs text-slate-500">Dana Pelunasan Penuh (100% Full Payment) telah diverifikasi oleh sistem perbankan BLU Politeknik Negeri Jakarta.</p>
                </div>

                <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3.5 space-y-2 text-xs">
                    <p class="text-[10px] font-bold text-slate-500 uppercase">Total Pembayaran Terverifikasi</p>
                    <p class="tabular-nums text-2xl font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</p>
                    <span class="inline-block rounded-full bg-emerald-600 px-2.5 py-0.5 text-[10px] font-bold text-white">Pelunasan Penuh &bull; Otomatis Terverifikasi</span>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-left text-[11px] space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">No. Transaksi / Referensi</span><strong class="tabular-nums">{{ $trxRef }}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">No. Invoice</span><strong class="tabular-nums">{{ $invoice?->invoice_number }}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">No. Purchase Order</span><strong class="tabular-nums">#{{ $order->order_code }}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Waktu Pembayaran</span><strong class="tabular-nums">{{ $invoice?->paid_at?->locale('id')->translatedFormat('d F Y, H:i') }} WIB</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Instansi Pembayar</span><strong>{{ $companyName }}</strong></div>
                </div>

                <div class="rounded-lg border border-teal-200 bg-[#E6F4F2]/60 p-3 text-left text-[11px] text-[#005a50]">
                    <p class="font-bold">Status Produksi Dimulai</p>
                    <p class="mt-0.5">Unit Layanan RTPU PNJ telah mengunci jadwal pengerjaan/kalibrasi alat Anda.</p>
                </div>

                <div class="grid grid-cols-2 gap-2 no-print">
                    <button type="button" onclick="window.print()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Unduh Bukti (PDF)
                    </button>
                    <button type="button" onclick="window.pdCloseModals()" class="rounded-lg bg-[#00877A] px-3 py-2 text-xs font-bold text-white hover:bg-[#007266]">
                        Pantau Status Pesanan &rarr;
                    </button>
                </div>
            </div>
        </div>

    @elseif ($order->status === 'siap_diambil')
        {{-- ================================================================= --}}
        {{-- STATE D (08a): SELESAI PRODUKSI / SIAP KIRIM                      --}}
        {{-- ================================================================= --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <section class="rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-8 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="tabular-nums rounded bg-[#E6F4F2] px-2.5 py-0.5 text-[11px] font-bold text-[#00877A]">#{{ $order->order_code }}</span>
                    <span class="tabular-nums text-[11px] text-slate-500">Pengajuan: {{ $order->created_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>
                <p class="text-[11px] font-bold tracking-wider text-[#00877A] uppercase">{{ $product?->unit?->name }}</p>
                <h2 class="text-lg font-extrabold text-slate-900">{{ $product?->name }}</h2>
                <p class="text-xs leading-relaxed text-slate-600">{{ $product?->description }}</p>
                <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-3 text-xs font-semibold text-[#00877A]">
                    <span>Kuantitas: {{ $qtyTotal }} {{ $unitLabel }} (Ready-to-Deploy)</span>
                    <span>Garansi Riset 12 Bulan Dukungan Lab</span>
                </div>
            </section>

            <section class="rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-4 space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">Ringkasan Pembiayaan</h3>
                    <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">Escrow BLU PNJ</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <p class="text-[10px] text-slate-500">Total Nilai Kontrak (100% Lunas)</p>
                    <p class="tabular-nums text-xl font-extrabold text-slate-900">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-emerald-800">Pelunasan Penuh (100%)</p>
                        <p class="tabular-nums text-[10px] text-emerald-700">Invoice: {{ $invoice?->invoice_number }}</p>
                    </div>
                    <span class="rounded bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white">LUNAS</span>
                </div>
            </section>
        </div>

        <section class="rounded-lg border border-slate-200/80 bg-white p-4 space-y-2">
            <div class="flex items-center justify-between text-xs">
                <p class="font-bold text-slate-900">Progres Fabrikasi &amp; Quality Control Lab RTPU: <span class="text-emerald-700">Selesai (100%)</span></p>
                <span class="rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Siap Diserahterimakan</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full w-full rounded-full bg-emerald-600"></div>
            </div>
        </section>

        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3 text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900">Status Alur Pemesanan &amp; Verifikasi RTPU</h2>
                <span class="rounded bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">5 Tahap Layanan Terpadu</span>
            </div>

            @foreach (['Tahap 1: Pengajuan Diterima', 'Tahap 2: Verifikasi Kapasitas / Ketersediaan', 'Tahap 3: Penerbitan Invoice & Pelunasan 100%', 'Tahap 4: Produksi / Penyiapan & QC'] as $doneStep)
                <div class="flex items-center justify-between rounded-lg border border-teal-200/70 bg-[#E6F4F2]/30 px-4 py-2.5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#00877A] text-white">&#10003;</span>
                        <span class="font-bold text-slate-900">{{ $doneStep }}</span>
                    </div>
                    <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Selesai</span>
                </div>
            @endforeach

            <div class="rounded-lg border-2 border-[#00877A] bg-[#E6F4F2]/40 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-bold text-[#005a50]">Tahap 5: Pengiriman &amp; BAST (Aktif) <span class="ml-1 rounded bg-[#00877A] px-2 py-0.5 text-[10px] text-white">Sedang Diproses</span></p>
                    <span class="text-[11px] font-semibold text-[#007266]">Menunggu Konfirmasi Penerimaan &amp; BAST</span>
                </div>
                <p class="text-[11px] text-slate-700">
                    Unit produk/hasil layanan siap dikirim atau diambil di Workshop RTPU PNJ. Silakan lakukan konfirmasi penerimaan untuk menerbitkan BAST digital &amp; mengaktifkan garansi resmi.
                </p>
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-teal-200 bg-white p-3">
                    <div>
                        <p class="text-[10px] text-slate-400">Kode Pengiriman / QR Pass BAST</p>
                        <p class="tabular-nums font-extrabold text-slate-900">{{ $invoice?->qr_pass_code ?? ('RESI-' . $order->order_code) }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 no-print">
                        <button type="button" onclick="window.print()"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">
                            Unduh Draf BAST (PDF)
                        </button>
                        <form method="POST" action="{{ route('b2b.pesanan.terima', $order->id) }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-lg bg-[#00877A] px-4 py-1.5 font-bold text-white transition hover:bg-[#007266] active:scale-95">
                                Konfirmasi Diterima &amp; Selesaikan BAST
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

    @elseif ($order->status === 'selesai')
        {{-- ================================================================= --}}
        {{-- STATE E (08b): PESANAN SELESAI + MODAL ULASAN (08b.1)             --}}
        {{-- ================================================================= --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <section class="rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-8 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="tabular-nums rounded bg-[#E6F4F2] px-2.5 py-0.5 text-[11px] font-bold text-[#00877A]">#{{ $order->order_code }}</span>
                    <span class="tabular-nums text-[11px] text-slate-500">Selesai: {{ $order->updated_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>
                <p class="text-[11px] font-bold tracking-wider text-[#00877A] uppercase">{{ $product?->unit?->name }}</p>
                <h2 class="text-lg font-extrabold text-slate-900">{{ $product?->name }}</h2>
                <p class="text-xs leading-relaxed text-slate-600">{{ $product?->description }}</p>
                <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-3 text-xs font-semibold text-[#00877A]">
                    <span>Kuantitas: {{ $qtyTotal }} {{ $unitLabel }} (Tuntas)</span>
                    <span>Garansi Riset Aktif 12 Bulan</span>
                </div>
            </section>

            <section class="rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-4 space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">Ringkasan Pembiayaan</h3>
                    <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">Escrow BLU PNJ</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <p class="text-[10px] text-slate-500">Total Nilai Kontrak</p>
                    <p class="tabular-nums text-xl font-extrabold text-slate-900">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-emerald-800">Pelunasan Penuh (100%)</p>
                        <p class="tabular-nums text-[10px] text-emerald-700">Invoice: {{ $invoice?->invoice_number ?? '-' }}</p>
                    </div>
                    <span class="rounded bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white">LUNAS</span>
                </div>
            </section>
        </div>

        <section class="rounded-lg border border-slate-200/80 bg-white p-4 space-y-2">
            <div class="flex items-center justify-between text-xs">
                <p class="font-bold text-slate-900">Status Pemenuhan Pesanan: <span class="text-emerald-700">Tuntas &amp; Diserahterimakan (100%)</span></p>
                <span class="rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">BAST Terbit</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full w-full rounded-full bg-emerald-600"></div>
            </div>
        </section>

        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3 text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900">Status Alur Pemesanan &amp; Verifikasi RTPU</h2>
                <span class="rounded bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">5 Tahap Layanan Terpadu</span>
            </div>

            @foreach (['Tahap 1: Pengajuan Diterima', 'Tahap 2: Verifikasi Kapasitas / Ketersediaan', 'Tahap 3: Penerbitan Invoice Resmi & Pelunasan 100%', 'Tahap 4: Produksi / Penyiapan & Uji Fungsi'] as $doneStep)
                <div class="flex items-center justify-between rounded-lg border border-teal-200/70 bg-[#E6F4F2]/30 px-4 py-2.5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#00877A] text-white">&#10003;</span>
                        <span class="font-bold text-slate-900">{{ $doneStep }}</span>
                    </div>
                    <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Selesai</span>
                </div>
            @endforeach

            <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-white">&#10003;</span>
                        <span class="font-bold text-slate-900">Tahap 5: Pengiriman &amp; Serah Terima (BAST)</span>
                    </div>
                    <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Selesai</span>
                </div>
                <p class="text-[11px] text-slate-600 pl-8">Instrumen telah diterima dengan baik. Dokumen BAST dan Sertifikat Garansi resmi telah diserahkan.</p>
                <div class="flex flex-wrap gap-2 pl-8">
                    <span class="tabular-nums rounded border border-emerald-200 bg-white px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                        BAST No: {{ $bastNumber }} (Ditandatangani Digital)
                    </span>
                    <span class="rounded border border-teal-200 bg-white px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">
                        Sertifikat Garansi Resmi Aktif 12 Bulan
                    </span>
                </div>
            </div>

            @if (! empty($meta['review']))
                <div class="rounded-lg border border-teal-200 bg-[#E6F4F2]/50 p-4 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <p class="font-bold text-[#007266]">Ulasan &amp; Penilaian Terkirim ({{ $meta['review']['rating'] }}/5 Bintang)</p>
                        <span class="text-[10px] text-slate-500">{{ $meta['review']['date'] }} &bull; {{ $meta['review']['visibility'] }}</span>
                    </div>
                    <p class="text-[11px] font-semibold text-slate-700">Aspek: {{ $meta['review']['aspects'] }}</p>
                    <p class="text-xs italic text-slate-700">"{{ $meta['review']['comment'] }}"</p>
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-2.5 pt-2 no-print">
                <button type="button" onclick="window.pdOpenModal('review')"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    {{ ! empty($meta['review']) ? 'Perbarui Ulasan & Penilaian' : 'Tulis Ulasan & Penilaian' }}
                </button>
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                    Unduh BAST &amp; Sertifikat Garansi (PDF)
                </button>
            </div>
        </section>

        {{-- MODAL 08b.1: TULIS ULASAN & PENILAIAN --}}
        <div id="pd-modal-review" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">
                            ULASAN RESMI TERVERIFIKASI MITRA B2B
                        </span>
                        <h3 class="mt-1.5 text-lg font-extrabold text-slate-900">Nilai Layanan Kami</h3>
                        <p class="text-[11px] text-slate-500">Bantu tim riset &amp; bengkel vokasi RTPU Politeknik Negeri Jakarta meningkatkan mutu layanan.</p>
                    </div>
                    <button type="button" onclick="window.pdCloseModals()" class="rounded p-1 text-slate-400 hover:bg-slate-100">&times;</button>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs">
                    <p class="font-bold text-slate-900">{{ $product?->name }} <span class="ml-1 rounded bg-[#E6F4F2] px-1.5 py-0.5 text-[10px] text-[#00877A]">#{{ $order->order_code }}</span></p>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $qtyTotal }} {{ $unitLabel }} &bull; {{ $product?->unit?->name }}</p>
                </div>

                <form method="POST" action="{{ route('b2b.pesanan.ulasan', $order->id) }}" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="rating" id="pd-rating-input" value="5">

                    <div class="rounded-lg border border-slate-200 p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">Tingkat Kepuasan Keseluruhan</span>
                            <span id="pd-rating-label" class="rounded bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-bold text-amber-700">
                                5.0 - Sangat Memuaskan &amp; Presisi Tinggi
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            @for ($s = 1; $s <= 5; $s++)
                                <button type="button" data-star="{{ $s }}" class="pd-star-btn text-2xl text-amber-400 transition hover:scale-110">&#9733;</button>
                            @endfor
                            <span class="ml-2 text-[11px] text-slate-400">Klik untuk mengubah skor</span>
                        </div>

                        <p class="pt-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">Aspek Utama Terpenuhi:</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (['Akurasi Presisi', 'Ketepatan Waktu', 'Kualitas Finishing', 'Komunikasi Tim RTPU'] as $asp)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="aspects[]" value="{{ $asp }}" checked class="peer sr-only">
                                    <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 peer-checked:border-[#00877A] peer-checked:bg-[#E6F4F2] peer-checked:text-[#00877A]">
                                        &#10003; {{ $asp }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="pd-review-text" class="mb-1 block font-bold text-slate-800">Ulasan &amp; Umpan Balik Kualitas Instrumen</label>
                        <textarea id="pd-review-text" name="review" rows="3" minlength="15" maxlength="500" required
                                  placeholder="Tuliskan pengalaman Anda menggunakan produk riset, ketepatan waktu pengiriman, serta pelayanan tim ahli BLU PNJ..."
                                  class="w-full rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-800 outline-none focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15"></textarea>
                        <p class="mt-1 text-[10px] text-slate-400">Minimal 15 karakter &bull; <span id="pd-review-count" class="tabular-nums font-semibold">0</span>/500 karakter</p>
                    </div>

                    <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 text-[11px] text-slate-600">
                        <input type="checkbox" name="show_company" value="1" checked class="mt-0.5 h-3.5 w-3.5 accent-[#00877A]">
                        <span>Tampilkan nama perusahaan saya di ulasan publik (<strong class="text-[#00877A]">{{ $companyName }}</strong>) untuk mendukung akreditasi riset vokasi.</span>
                    </label>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <button type="button" onclick="window.pdCloseModals()"
                                class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Nanti Saja
                        </button>
                        <button type="submit"
                                class="rounded-lg bg-[#00877A] px-4 py-1.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                            Kirim Penilaian
                        </button>
                    </div>
                </form>
            </div>
        </div>

    @else
        {{-- ================================================================= --}}
        {{-- STATE DIBATALKAN / DITOLAK                                        --}}
        {{-- ================================================================= --}}
        <section class="rounded-lg border border-rose-200 bg-rose-50/70 p-5 space-y-2 text-xs">
            <h2 class="text-sm font-bold text-rose-900">Pesanan Dibatalkan / Ditolak Admin RTPU</h2>
            <p class="text-rose-800">{{ $meta['rejection_reason'] ?? 'Pesanan ini tidak dapat dilanjutkan. Silakan ajukan pesanan baru atau hubungi Helpdesk RTPU PNJ.' }}</p>
            <div class="pt-2">
                <a href="{{ route('b2b.katalog') }}" class="inline-flex rounded-lg bg-[#00877A] px-3.5 py-1.5 font-bold text-white hover:bg-[#007266]">
                    Jelajahi Katalog Riset &rarr;
                </a>
            </div>
        </section>
    @endif

    {{-- Footer Jaminan Transparansi Manufaktur BLU PNJ --}}
    <section class="rounded-lg border border-slate-200/80 bg-white p-4">
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-start gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div>
                    <p class="font-bold text-slate-900">Jaminan Transparansi Layanan BLU Politeknik Negeri Jakarta <span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] text-emerald-700">ISO 9001:2015</span></p>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        Seluruh pengadaan B2B dijamin tata kelola Badan Layanan Umum (BLU) Kemenkeu RI, skema 100% Lunas, faktur pajak PPN 11%, e-Meterai, dan BAST resmi.
                    </p>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- ========================================================================= --}}
{{-- TEMPLATE CETAK BERKAS PESANAN RESMI TERISOLASI — TEPAT 1 HALAMAN A4       --}}
{{-- ========================================================================= --}}
<article id="pd-print-berkas-sheet" class="hidden space-y-3 text-slate-900">
    {{-- Kop Resmi BLU PNJ --}}
    <div class="flex items-start justify-between gap-3 border-b-2 border-[#00877A] pb-2.5 print-avoid-break">
        <div class="flex items-center gap-2.5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M3 21h18"></path>
                    <path d="M5 21V7l7-4 7 4v14"></path>
                    <path d="M9 21v-6h6v6"></path>
                </svg>
            </span>
            <div>
                <p class="text-[9px] font-bold uppercase tracking-wider text-slate-500">
                    Kementerian Pendidikan Tinggi, Sains, dan Teknologi
                </p>
                <h1 class="text-sm font-extrabold text-[#00877A]">
                    POLITEKNIK NEGERI JAKARTA &mdash; BADAN LAYANAN UMUM (BLU)
                </h1>
                <p class="text-[9.5px] font-semibold text-slate-700">
                    Unit Pelaksana Teknis Layanan RTPU &amp; Hilirisasi Riset B2B
                </p>
                <p class="text-[8.5px] text-slate-500">
                    Jl. Prof. Dr. G.A. Siwabessy, Kampus Baru UI, Depok 16425 &bull; NPWP BLU: 00.123.456.7-412.000
                </p>
            </div>
        </div>
        <div class="shrink-0 rounded-md border border-teal-200 bg-[#E6F4F2] px-2.5 py-1.5 text-right">
            <p class="text-[8.5px] font-bold uppercase text-[#006E63]">Berkas Pesanan B2B</p>
            <p class="tabular-nums text-[10.5px] font-extrabold text-slate-900">#{{ $order->order_code }}</p>
            <p class="text-[8.5px] font-bold text-[#00877A]">{{ $statusBadge['label'] }}</p>
        </div>
    </div>

    {{-- Identitas Berkas & Entitas (2 Kolom) --}}
    <div class="grid grid-cols-12 gap-3 text-[9.5px] print-avoid-break">
        <div class="col-span-6 rounded-md border border-slate-200 bg-slate-50/70 p-2.5 space-y-1">
            <p class="text-[8.5px] font-extrabold uppercase tracking-wider text-[#00877A]">Identitas Entitas Pembeli (Mitra B2B)</p>
            <p class="text-[11px] font-extrabold text-slate-900">{{ $companyName }}</p>
            <p class="text-slate-700">PIC Lapangan: <strong class="text-slate-900">{{ $picName }}</strong></p>
            <p class="tabular-nums text-slate-600">NPWP Perusahaan: <strong class="text-slate-800">{{ $npwp }}</strong></p>
            <p class="text-slate-600 leading-snug">Alamat Tujuan: {{ $order->shipping_address ?: 'Alamat Terdaftar Mitra Industri' }}</p>
        </div>

        <div class="col-span-6 rounded-md border border-slate-200 bg-slate-50/70 p-2.5 space-y-1">
            <p class="text-[8.5px] font-extrabold uppercase tracking-wider text-[#00877A]">Metadata Transaksi &amp; Penagihan BLU</p>
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Tipe Pengadaan</span>
                <strong class="text-slate-900 text-right">{{ $typeLabel }}</strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Nomor Invoice Resmi</span>
                <strong class="tabular-nums text-[#00877A] text-right">{{ $invoice?->invoice_number ?? 'Menunggu Penerbitan' }}</strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Kanal &amp; Status Bayar</span>
                <strong class="text-slate-900 text-right">
                    {{ $paymentMethodLabel }} &bull; {{ $invoice?->payment_status === 'paid' ? 'LUNAS 100%' : 'Belum Lunas' }}
                </strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Pengajuan / Estimasi</span>
                <strong class="tabular-nums text-slate-800 text-right">
                    {{ $order->created_at?->locale('id')->translatedFormat('d M Y') }} &bull; {{ $estimasiSelesai }}
                </strong>
            </div>
        </div>
    </div>

    {{-- Tabel Item Produk & Layanan --}}
    <div class="overflow-hidden rounded-md border border-slate-200 print-avoid-break">
        <div class="flex items-center justify-between bg-[#00877A] px-3 py-1.5 text-white">
            <span class="text-[9.5px] font-bold uppercase tracking-wider">Rincian Item Pengadaan &amp; Distribusi</span>
            <span class="tabular-nums text-[8.5px] text-teal-100">Skema Pelunasan Penuh 100% BLU</span>
        </div>
        <table class="w-full border-collapse text-left text-[9.5px]">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-[8.5px] font-bold uppercase text-slate-500">
                    <th class="w-[7%] px-2.5 py-1.5">No</th>
                    <th class="w-[45%] px-2.5 py-1.5">Deskripsi Produk / Layanan</th>
                    <th class="w-[12%] px-2.5 py-1.5 text-center">Qty</th>
                    <th class="w-[18%] px-2.5 py-1.5 text-right">Harga Satuan</th>
                    <th class="w-[18%] px-2.5 py-1.5 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($order->items as $idx => $it)
                    <tr>
                        <td class="tabular-nums px-2.5 py-1.5 text-slate-500">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="px-2.5 py-1.5">
                            <p class="font-bold text-slate-900">{{ $it->product?->name ?? 'Produk Riset B2B PNJ' }}</p>
                            <p class="text-[8.5px] text-slate-500">
                                SKU: {{ $it->product?->code ?? '-' }} &bull; {{ $it->product?->unit?->name ?? 'UPA-RTPU PNJ' }}
                            </p>
                        </td>
                        <td class="tabular-nums px-2.5 py-1.5 text-center font-semibold">{{ $it->quantity }} {{ $unitLabel }}</td>
                        <td class="tabular-nums px-2.5 py-1.5 text-right">Rp {{ number_format($it->unit_price, 0, ',', '.') }}</td>
                        <td class="tabular-nums px-2.5 py-1.5 text-right font-bold text-slate-900">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="tabular-nums px-2.5 py-1.5 text-slate-500">{{ str_pad((string) ($order->items->count() + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="px-2.5 py-1.5">
                        <p class="font-bold text-slate-900">{{ $meta['courier_label'] ?? 'Pengiriman & Penanganan Kargo Presisi' }}</p>
                        <p class="text-[8.5px] text-slate-500">Pengemasan standar industri, asuransi instrumen &amp; dokumen BAST</p>
                    </td>
                    <td class="px-2.5 py-1.5 text-center font-semibold">1 Paket</td>
                    <td class="tabular-nums px-2.5 py-1.5 text-right">Rp {{ number_format($financials['shipping_cost'], 0, ',', '.') }}</td>
                    <td class="tabular-nums px-2.5 py-1.5 text-right font-bold text-slate-900">Rp {{ number_format($financials['shipping_cost'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Blok 2 Kolom: Progres Tahapan & Referensi (Kiri) + Ringkasan Finansial & Pajak (Kanan) --}}
    <div class="grid grid-cols-12 gap-3 text-[9.5px] print-avoid-break">
        <div class="col-span-6 rounded-md border border-slate-200 p-2.5 space-y-1.5">
            <p class="text-[8.5px] font-extrabold uppercase tracking-wider text-[#00877A]">Status Alur Pengadaan &amp; Verifikasi</p>
            <div class="space-y-1">
                @foreach ($printSteps as $st)
                    @php
                        $isDone = $stageRank > $st['no'];
                        $isCurrent = $stageRank === $st['no'];
                    @endphp
                    <div class="flex items-center justify-between gap-2 rounded border px-2 py-1 {{ $isDone ? 'border-teal-200 bg-[#E6F4F2]/50' : ($isCurrent ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-slate-50/60') }}">
                        <span class="font-semibold {{ $isDone || $isCurrent ? 'text-slate-900' : 'text-slate-500' }}">
                            {{ $st['no'] }}. {{ $st['label'] }}
                        </span>
                        <span class="shrink-0 rounded px-1.5 py-0.5 text-[8px] font-bold {{ $isDone ? 'bg-emerald-100 text-emerald-700' : ($isCurrent ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600') }}">
                            {{ $isDone ? 'Selesai' : ($isCurrent ? 'Aktif' : 'Mendatang') }}
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="rounded border border-teal-200/80 bg-[#E6F4F2]/40 px-2.5 py-1.5 text-[8.5px] text-slate-700 tabular-nums space-y-0.5">
                @if ($invoice?->va_number && ! $isQrisPayment)
                    <p>Nomor Virtual Account Mandiri BLU: <strong class="text-slate-900">{{ $invoice->va_number }}</strong></p>
                @elseif ($isQrisPayment)
                    <p>Kanal Pembayaran: <strong class="text-slate-900">QRIS Kas BLU PNJ (NMID: ID1026008941201)</strong></p>
                @endif
                <p>Referensi Transaksi: <strong class="text-slate-900">{{ $trxRef }}</strong> &bull; BAST: <strong class="text-[#006E63]">{{ $bastNumber }}</strong></p>
            </div>
        </div>

        <div class="col-span-6 rounded-md border border-slate-200 bg-slate-50/70 p-2.5 flex flex-col justify-between space-y-1.5">
            <div class="space-y-1">
                <p class="text-[8.5px] font-extrabold uppercase tracking-wider text-[#00877A]">Rincian Finansial &amp; Perpajakan BLU</p>
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal Produk (DPP)</span>
                    <span class="tabular-nums font-semibold text-slate-900">Rp {{ number_format($financials['dpp'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Ongkos Kirim &amp; Kargo</span>
                    <span class="tabular-nums font-semibold text-slate-900">Rp {{ number_format($financials['shipping_cost'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>PPN 11% (Faktur Pajak BLU)</span>
                    <span class="tabular-nums font-semibold text-slate-800">+ Rp {{ number_format($financials['ppn_amount'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>PPh Pasal 23</span>
                    <span class="tabular-nums font-semibold {{ $financials['pph23_amount'] > 0 ? 'text-sky-700' : 'text-slate-400' }}">
                        {{ $financials['pph23_amount'] > 0 ? '− Rp ' . number_format($financials['pph23_amount'], 0, ',', '.') : 'Rp 0' }}
                    </span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>e-Meterai PERURI</span>
                    <span class="tabular-nums font-semibold text-slate-800">+ Rp {{ number_format($financials['emeterai_amount'], 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between border-t border-slate-300 pt-1.5">
                    <span class="font-extrabold text-slate-900">TOTAL RESMI (100% LUNAS)</span>
                    <span class="tabular-nums text-sm font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="rounded border border-teal-200 bg-[#E6F4F2] px-2.5 py-1.5 text-[8.5px] font-bold italic text-[#006E63]">
                Terbilang: &ldquo;{{ $grandTotalWords }}&rdquo;
            </div>
        </div>
    </div>

    {{-- Footer Pengesahan Elektronik BLU (Compact 1 Halaman A4) --}}
    <div class="grid grid-cols-12 gap-3 border-t border-slate-300 pt-2.5 text-[8.5px] print-avoid-break">
        <div class="col-span-7 space-y-1 text-slate-600">
            <p class="font-bold text-slate-800">Jaminan Tata Kelola &amp; Pengesahan Elektronik (ISO 9001:2015)</p>
            <p class="leading-relaxed">
                Berkas ini diterbitkan otomatis oleh Sistem PNJ Prime B2B sebagai ringkasan resmi status pengadaan, perpajakan (PPN 11%, e-Meterai), dan serah terima BAST di bawah pengelolaan Kas Badan Layanan Umum (BLU) Politeknik Negeri Jakarta.
            </p>
            <p class="tabular-nums font-semibold text-[#00877A]">
                Dicetak: {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB &bull; SIMKEU-BLU PNJ
            </p>
        </div>
        <div class="col-span-5 text-right space-y-1">
            <p class="text-slate-500">Depok, {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p class="font-bold text-slate-800">Unit Layanan RTPU &amp; Bendahara BLU</p>
            <div class="my-1.5 inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[8px] font-bold text-emerald-700">
                <svg width="11" height="11" class="h-2.5 w-2.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                TERVERIFIKASI DIGITAL &bull; e-METERAI Rp 10.000
            </div>
            <p class="font-extrabold text-slate-900">Politeknik Negeri Jakarta</p>
        </div>
    </div>
</article>
@endsection

@push('scripts')
<script>
    (function () {
        const modalMap = {
            invoice: document.getElementById('pd-modal-invoice'),
            va: document.getElementById('pd-modal-va'),
            'payment-success': document.getElementById('pd-modal-payment-success'),
            review: document.getElementById('pd-modal-review'),
        };

        window.pdCloseModals = function () {
            Object.values(modalMap).forEach(function (m) {
                if (!m) return;
                m.classList.add('hidden');
                m.classList.remove('flex');
            });
        };

        window.pdOpenModal = function (key) {
            window.pdCloseModals();
            const target = modalMap[key];
            if (!target) return;
            target.classList.remove('hidden');
            target.classList.add('flex');
        };

        Object.values(modalMap).forEach(function (m) {
            if (!m) return;
            m.addEventListener('click', function (e) {
                if (e.target === m) window.pdCloseModals();
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') window.pdCloseModals();
        });

        // Auto-open modal from ?modal=... query parameter if available
        const params = new URLSearchParams(window.location.search);
        const requestedModal = params.get('modal');
        if (requestedModal && modalMap[requestedModal]) {
            window.pdOpenModal(requestedModal);
        }

        // Interactive Star Rating & Character Counter (State E Review Modal)
        const ratingInput = document.getElementById('pd-rating-input');
        const ratingLabel = document.getElementById('pd-rating-label');
        const starBtns = document.querySelectorAll('.pd-star-btn');
        const ratingTexts = {
            1: '1.0 - Perlu Perbaikan',
            2: '2.0 - Kurang Memuaskan',
            3: '3.0 - Cukup Baik',
            4: '4.0 - Baik & Profesional',
            5: '5.0 - Sangat Memuaskan & Presisi Tinggi',
        };

        starBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const val = parseInt(this.dataset.star, 10) || 5;
                if (ratingInput) ratingInput.value = String(val);
                if (ratingLabel) ratingLabel.textContent = ratingTexts[val] || ratingTexts[5];
                starBtns.forEach(function (b) {
                    const s = parseInt(b.dataset.star, 10);
                    b.classList.toggle('text-amber-400', s <= val);
                    b.classList.toggle('text-slate-300', s > val);
                });
            });
        });

        const reviewTa = document.getElementById('pd-review-text');
        const reviewCounter = document.getElementById('pd-review-count');
        if (reviewTa && reviewCounter) {
            reviewTa.addEventListener('input', function () {
                reviewCounter.textContent = String(this.value.length);
            });
        }
    })();
</script>
@endpush
