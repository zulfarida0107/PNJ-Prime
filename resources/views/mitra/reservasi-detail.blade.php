@extends('mitra.layouts.app')

@section('title', 'Pelacakan Reservasi Lab #' . $order->order_code)
@section('nav', 'pesanan')
@section('search_placeholder', 'Cari nomor tiket, laboratorium, atau nomor invoice...')

@php
    $invoice = $order->invoice;
    $isPaid = $invoice && $invoice->payment_status === 'paid';
    $companyName = $mitra->company_name ?: ($order->user?->company_name ?: 'PT Inovasi Teknologi Nusantara');
    $companyNpwp = $mitra->npwp ?: ($order->user?->npwp ?: '01.234.567.8-901.000');
    $companyNib = $mitra->nib ?: ($order->user?->nib ?: '1234567890123');
    $picName = $meta['lab_pic_name'] ?: ($mitra->name ?: ($order->user?->name ?: 'Budi Santoso'));
    $picPhone = $meta['lab_pic_phone'] ?: ($mitra->phone ?: ($order->user?->phone ?: '081298765432'));
    $picEmail = $meta['lab_pic_email'] ?: ($mitra->email ?: ($order->user?->email ?: 'budi@inovasiteknologi.co.id'));

    $labName = $product?->name ?? 'Fasilitas Laboratorium Terpadu PNJ';
    $labCode = $product?->code ?? 'LAB-PNJ';
    $unitName = $product?->unit?->name ?? 'UPA-RTPU Politeknik Negeri Jakarta';
    $unitCode = $product?->unit?->code ?? 'RTPU';
    $labLocation = $meta['lab_location'] ?: ($facilityMeta['location'] ?? 'Kampus Politeknik Negeri Jakarta, Depok');
    $technicianLabel = $meta['lab_technician'] ?: ($facilityMeta['default_technician'] ?? 'Bambang Sujarwo, S.T. (Kepala Teknisi Lab BNSP)');
    $researchTopic = $meta['lab_topic'] ?: (! empty($meta['clean_notes']) ? $meta['clean_notes'][0] : 'Pengujian dan pemanfaatan fasilitas laboratorium industri BLU PNJ.');

    $qtySesi = max(1, (int) $order->items->sum('quantity'));
    $bookingDateLabel = $order->booking_date
        ? $order->booking_date->copy()->locale('id')->translatedFormat('l, d F Y')
        : 'Menunggu Konfirmasi Jadwal';
    $bookingDateShort = $order->booking_date
        ? $order->booking_date->copy()->locale('id')->translatedFormat('d F Y')
        : '-';
    $bookingSlotLabel = $order->booking_slot ?: 'Sesi Pagi (08:00 - 12:00 WIB)';
    $createdAtLabel = $order->created_at
        ? $order->created_at->copy()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
        : '-';
    $updatedAtLabel = $order->updated_at
        ? $order->updated_at->copy()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
        : $createdAtLabel;

    $qrPassCode = $invoice?->qr_pass_code ?: ('PASS-LAB-' . now()->format('Y') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT));
    $trxRef = 'TRX-PNJ-' . ($invoice?->paid_at?->format('Ymd') ?? now()->format('Ymd')) . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    $bastNumber = $meta['bast_number'] ?: ('BAST/LAB-' . $unitCode . '/' . now()->format('Y') . '/' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT));
    $kwitansiNumber = 'KWT-LAB-' . now()->format('Y') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);

    $stateNumber = match ($order->status) {
        'menunggu_verifikasi' => 1,
        'menunggu_pembayaran' => 2,
        'diproses', 'siap_diambil' => 3,
        'selesai' => 4,
        default => 0,
    };

    $statusBadge = match ($stateNumber) {
        1 => ['label' => 'Menunggu Verifikasi Jadwal & Admin RTPU', 'class' => 'border-amber-200 bg-amber-50 text-amber-800', 'dot' => 'bg-amber-500'],
        2 => ['label' => 'Menunggu Pembayaran Invoice (100% Lunas)', 'class' => 'border-amber-200 bg-amber-50 text-amber-800', 'dot' => 'bg-amber-500'],
        3 => ['label' => 'Jadwal Terkunci & Lunas', 'class' => 'border-teal-200 bg-[#E6F4F2] text-[#007266]', 'dot' => 'bg-[#00877A]'],
        4 => ['label' => 'Selesai & BAST Terbit', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-700', 'dot' => 'bg-emerald-500'],
        default => ['label' => 'Dibatalkan / Ditolak', 'class' => 'border-rose-200 bg-rose-50 text-rose-700', 'dot' => 'bg-rose-500'],
    };

    $qrPayloadString = implode('|', [
        'PNJ-PRIME',
        $qrPassCode,
        $order->order_code,
        $labCode,
        $order->booking_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
        'LUNAS',
    ]);
    $bastMitraQrString = 'BAST-MITRA|' . $bastNumber . '|' . $order->order_code . '|' . $companyName;
    $bastPnjQrString = 'BAST-BLU-PNJ|' . $bastNumber . '|' . $order->order_code . '|RTPU-PNJ';
@endphp

@push('styles')
<style>
    @page {
        size: A4 portrait;
        margin: 10mm 12mm;
    }

    @media print {
        html, body {
            background: #ffffff !important;
            color: #0f172a !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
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
            min-height: 0 !important;
            height: auto !important;
        }

        #b2b-sidebar,
        header,
        footer,
        #b2b-search-status-bar,
        #b2b-logout-modal,
        .no-print,
        .print\:hidden {
            display: none !important;
        }

        main {
            max-width: 100% !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        /* Mode Cetak 1 Halaman A4: Bukti Pengajuan Reservasi Lab */
        body.print-mode-bukti .lab-track-screen,
        body.print-mode-bukti #rl-modal-invoice,
        body.print-mode-bukti #rl-modal-va,
        body.print-mode-bukti #rl-modal-qr,
        body.print-mode-bukti #rl-modal-bast,
        body.print-mode-bukti #rl-modal-cancel {
            display: none !important;
        }

        body.print-mode-bukti #rl-print-bukti-pengajuan {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            font-size: 10.5px !important;
            line-height: 1.35 !important;
        }

        /* Mode Cetak 1 Halaman A4: Invoice Resmi (10b.1) */
        body.print-mode-invoice .lab-track-screen,
        body.print-mode-invoice #rl-print-bukti-pengajuan,
        body.print-mode-invoice #rl-modal-va,
        body.print-mode-invoice #rl-modal-qr,
        body.print-mode-invoice #rl-modal-bast,
        body.print-mode-invoice #rl-modal-cancel {
            display: none !important;
        }

        body.print-mode-invoice #rl-modal-invoice {
            display: block !important;
            position: static !important;
            inset: auto !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
            backdrop-filter: none !important;
            width: 100% !important;
            height: auto !important;
        }

        body.print-mode-invoice #rl-modal-invoice .print-sheet {
            max-height: none !important;
            max-width: 100% !important;
            width: 100% !important;
            overflow: visible !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
            font-size: 10px !important;
            line-height: 1.32 !important;
        }

        body.print-mode-invoice #rl-modal-invoice .print-sheet > * + * {
            margin-top: 8px !important;
        }

        body.print-mode-invoice #rl-modal-invoice .print-compact-gap {
            margin-top: 6px !important;
            gap: 8px !important;
        }

        /* Mode Cetak 1 Halaman A4: Berita Acara Serah Terima (12a) */
        body.print-mode-bast .lab-track-screen,
        body.print-mode-bast #rl-print-bukti-pengajuan,
        body.print-mode-bast #rl-modal-invoice,
        body.print-mode-bast #rl-modal-va,
        body.print-mode-bast #rl-modal-qr,
        body.print-mode-bast #rl-modal-cancel {
            display: none !important;
        }

        body.print-mode-bast #rl-modal-bast {
            display: block !important;
            position: static !important;
            inset: auto !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
            backdrop-filter: none !important;
            width: 100% !important;
            height: auto !important;
        }

        body.print-mode-bast #rl-modal-bast .print-sheet {
            max-height: none !important;
            max-width: 100% !important;
            width: 100% !important;
            overflow: visible !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
            font-size: 10px !important;
            line-height: 1.3 !important;
        }

        body.print-mode-bast #rl-modal-bast .bast-print-pad {
            padding: 0 !important;
        }

        body.print-mode-bast #rl-modal-bast .bast-print-pad > * + * {
            margin-top: 8px !important;
        }

        body.print-mode-bast #rl-modal-bast canvas {
            width: 62px !important;
            height: 62px !important;
            margin-top: 4px !important;
            margin-bottom: 4px !important;
        }

        .print-avoid-break {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
    }
</style>
@endpush

@section('content')
<div class="lab-track-screen space-y-4">
    {{-- ===================================================================== --}}
    {{-- BREADCRUMB & PAGE HEADER                                              --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400 print:hidden">
                <a href="{{ route('b2b.dashboard') }}" class="transition-colors hover:text-[#00877A]">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <a href="{{ route('b2b.pesanan.index', ['type' => 'lab_reservation']) }}" class="transition-colors hover:text-[#00877A]">Status Pesanan</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="tabular-nums font-semibold text-[#00877A]">Reservasi #{{ $order->order_code }}</span>
            </nav>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Pelacakan Status Reservasi Laboratorium</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Pantau tahapan verifikasi jadwal RTPU, penerbitan invoice resmi, pelunasan 100%, QR Gate Pass, serta dokumen BAST.
            </p>
        </div>

        {{-- Contextual Action Buttons per State 1-4 --}}
        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('b2b.pesanan.index', ['type' => 'lab_reservation']) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:border-slate-300 hover:bg-slate-50">
                &larr; Daftar Pesanan
            </a>

            @if ($stateNumber === 1)
                <button type="button" onclick="window.rlPrintSection('bukti')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Cetak Bukti Pengajuan (PDF)
                </button>
                <button type="button" onclick="window.rlDetailOpenModal('cancel')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50">
                    Batalkan Pengajuan
                </button>
            @elseif ($stateNumber === 2)
                <button type="button" onclick="window.rlDetailOpenModal('cancel')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50">
                    Batalkan Pengajuan
                </button>
                @if ($invoice)
                    <button type="button" onclick="window.rlDetailOpenModal('invoice')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        Pratinjau Invoice Resmi
                    </button>
                    <button type="button" onclick="window.rlDetailOpenModal('va')"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        Bayar Invoice Sekarang
                    </button>
                @endif
            @elseif ($stateNumber === 3)
                @if ($invoice)
                    <button type="button" onclick="window.rlDetailOpenModal('invoice')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        Invoice &amp; Kuitansi Lunas
                    </button>
                @endif
                @if ($order->order_type === 'lab_reservation' && $isPaid)
                    <button type="button" onclick="window.rlDetailOpenModal('qr')"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="3" height="3"/><path d="M21 14h-3v3m3 4h-6"/></svg>
                        Buka QR Gate Pass
                    </button>
                @endif
            @elseif ($stateNumber === 4)
                @if ($invoice)
                    <button type="button" onclick="window.rlDetailOpenModal('invoice')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                        Invoice Lunas (PDF)
                    </button>
                @endif
                <button type="button" onclick="window.rlDetailOpenModal('bast')"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                    Pratinjau &amp; Cetak BAST (PDF)
                </button>
            @endif
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- SUMMARY HEADER CARD (TICKET, LAB, SCHEDULE, TOTAL)                    --}}
    {{-- ===================================================================== --}}
    <section class="rounded-lg border border-slate-200/80 bg-white p-4">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-center">
            {{-- Ticket + Lab Name --}}
            <div class="lg:col-span-6 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="tabular-nums rounded-md border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 text-[11px] font-bold text-[#007266]">
                        NO. TIKET: {{ $order->order_code }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadge['class'] }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                        {{ $statusBadge['label'] }}
                    </span>
                </div>
                <p class="tabular-nums text-[11px] text-slate-400">Diajukan: {{ $createdAtLabel }}</p>
                <h2 class="text-base font-extrabold tracking-tight text-slate-900">{{ $labName }}</h2>
                <p class="flex items-center gap-1.5 text-xs text-slate-500">
                    <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span>{{ $labLocation }}</span>
                </p>
            </div>

            {{-- Jadwal Sesi --}}
            <div class="flex items-start gap-2.5 border-t border-slate-100 pt-3 lg:col-span-3 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </span>
                <div class="min-w-0 text-xs">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Jadwal Sesi Penggunaan</p>
                    <p class="mt-0.5 font-bold text-slate-900">{{ $bookingDateLabel }}</p>
                    <p class="tabular-nums text-[11px] text-slate-600">{{ $bookingSlotLabel }} &bull; {{ $qtySesi }} Sesi</p>
                </div>
            </div>

            {{-- Total Tagihan --}}
            <div class="flex items-start gap-2.5 border-t border-slate-100 pt-3 lg:col-span-3 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </span>
                <div class="min-w-0 text-xs">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                        {{ $isPaid ? 'Total Tagihan Resmi (Lunas)' : ($invoice ? 'Total Tagihan Resmi' : 'Estimasi Tagihan Resmi') }}
                    </p>
                    <p class="tabular-nums mt-0.5 text-base font-extrabold text-slate-900">
                        Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}
                    </p>
                    @if ($isPaid)
                        <p class="tabular-nums text-[10px] font-semibold text-emerald-700">
                            Lunas via VA Mandiri ({{ $invoice->paid_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB)
                        </p>
                    @elseif ($stateNumber === 2 && $invoice?->due_at)
                        <p class="tabular-nums text-[10px] font-semibold text-rose-600">
                            Jatuh Tempo: {{ $invoice->due_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    @elseif ($stateNumber === 1)
                        <p class="text-[10px] font-medium text-[#007266]">Invoice terbit pasca verifikasi RTPU</p>
                    @else
                        <p class="text-[10px] font-medium text-rose-600">Reservasi dibatalkan</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- STATE 0: DIBATALKAN / DITOLAK                                         --}}
    {{-- ===================================================================== --}}
    @if ($stateNumber === 0)
        <section class="rounded-lg border border-rose-200 bg-rose-50/70 p-5 space-y-2 text-xs">
            <h2 class="text-sm font-bold text-rose-900">Reservasi Laboratorium Dibatalkan / Ditolak</h2>
            <p class="text-rose-800">
                {{ $meta['rejection_reason'] ?? 'Pengajuan reservasi laboratorium ini telah dibatalkan sehingga slot jadwal dibuka kembali untuk pemesanan baru.' }}
            </p>
            <div class="pt-2 print:hidden">
                <a href="{{ route('b2b.reservasi.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                    Ajukan Reservasi Jadwal Baru &rarr;
                </a>
            </div>
        </section>
    @else
        {{-- ===================================================================== --}}
        {{-- 4-STAGE VERTICAL TIMELINE (STATE 1 s.d. STATE 4)                      --}}
        {{-- ===================================================================== --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Tahapan Verifikasi &amp; Realisasi Fasilitas</h2>
                    <p class="text-[11px] text-slate-500">Alur legalitas dan teknis pemanfaatan instrumen laboratorium terstandar BLU Politeknik Negeri Jakarta.</p>
                </div>
                <span class="tabular-nums text-[11px] font-medium text-slate-500">Pembaruan Terakhir: {{ $updatedAtLabel }}</span>
            </div>

            <div class="space-y-3 text-xs">
                {{-- TAHAP 1: PENGAJUAN DITERIMA (SELALU SELESAI DI STATE 1-4) --}}
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="flex-1 rounded-lg border border-slate-200/80 bg-slate-50/50 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-slate-900">
                                Tahap 1: Pengajuan Reservasi Diterima
                                <span class="ml-1.5 rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Selesai</span>
                            </p>
                            <span class="tabular-nums text-[11px] text-slate-400">{{ $createdAtLabel }}</span>
                        </div>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                            Formulir pemesanan sesi laboratorium dan identitas PIC riset berhasil dicatat ke dalam antrean sistem Unit Layanan Pengujian &amp; Riset Terapan (RTPU) PNJ.
                        </p>
                    </div>
                </div>

                {{-- TAHAP 2: VERIFIKASI JADWAL & ADMIN RTPU (AKTIF DI STATE 1, SELESAI DI STATE 2-4) --}}
                @if ($stateNumber === 1)
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-amber-400 bg-amber-50 text-amber-700">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-amber-300 bg-amber-50/40 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-900">
                                    Tahap 2: Verifikasi Jadwal, Teknis &amp; Admin RTPU
                                    <span class="ml-1.5 rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Sedang Berjalan</span>
                                </p>
                                <span class="tabular-nums text-[11px] font-semibold text-amber-800">SLA: Maks. 1&times;24 Jam Kerja</span>
                            </div>
                            <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                                Pengecekan ketersediaan jadwal sesi, kesiapan instrumen, perlengkapan APD K3, serta penugasan teknisi laboratorium sedang dilakukan oleh Admin RTPU dan unit pengelola {{ $unitName }}.
                            </p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-4 border-t border-amber-200/80 pt-2 text-[11px] font-semibold text-amber-900">
                                <span>PIC Penelaah: {{ $technicianLabel }}</span>
                                <span>Standar Mutu Laboratorium BLU PNJ</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-slate-200/80 bg-slate-50/50 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-900">
                                    Tahap 2: Verifikasi Jadwal, Teknis &amp; Admin RTPU
                                    <span class="ml-1.5 rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Selesai</span>
                                </p>
                                <span class="tabular-nums text-[11px] text-slate-400">Disetujui RTPU PNJ</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-600">
                                Jadwal sesi dan kesiapan instrumen telah disetujui oleh Admin RTPU serta pranata laboratorium {{ $unitName }} ({{ $technicianLabel }}).
                            </p>
                        </div>
                    </div>
                @endif

                {{-- TAHAP 3: PENERBITAN INVOICE & PEMBAYARAN VA (MENUNGGU DI STATE 1, AKTIF DI STATE 2, SELESAI DI STATE 3-4) --}}
                @if ($stateNumber === 1)
                    <div class="flex items-start gap-3 opacity-70">
                        <span class="tabular-nums flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-[11px] font-bold text-slate-500">3</span>
                        <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-700">
                                    Tahap 3: Penerbitan Invoice &amp; Pembayaran VA Mandiri BLU
                                    <span class="ml-1.5 rounded bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Menunggu</span>
                                </p>
                                <span class="tabular-nums text-[11px] text-slate-500">Estimasi: Rp {{ number_format($financials['grand_total'], 0, ',', '.') }} (100% Lunas)</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500">
                                Faktur resmi BLU PNJ (dilengkapi DPP, PPN 11%, PPh 23, e-Meterai, dan nomor Virtual Account Mandiri Kas BLU) diterbitkan otomatis setelah verifikasi jadwal disetujui.
                            </p>
                        </div>
                    </div>
                @elseif ($stateNumber === 2)
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-amber-400 bg-amber-50 text-amber-700">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-amber-300 bg-amber-50/40 p-3.5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-900">
                                    Tahap 3: Penerbitan Invoice &amp; Pembayaran VA Mandiri BLU
                                    <span class="ml-1.5 rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Menunggu Pembayaran</span>
                                </p>
                                <span class="tabular-nums text-[11px] font-bold text-slate-800">
                                    Nominal: Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-700">
                                Faktur resmi BLU PNJ (<strong class="tabular-nums">{{ $invoice?->invoice_number ?? '-' }}</strong>) telah diterbitkan. Selesaikan pembayaran <strong>100% Lunas</strong> melalui Virtual Account Bank Mandiri Kas BLU untuk mengunci jadwal sesi dan mengaktifkan QR Gate Pass.
                            </p>
                            <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-lg border border-amber-200/80 bg-white px-3.5 py-2.5 print:hidden">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" onclick="window.rlDetailOpenModal('invoice')"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 transition-colors hover:bg-amber-100">
                                        Pratinjau Invoice Resmi
                                    </button>
                                    <button type="button" onclick="window.rlDetailOpenModal('va')"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                                        Instruksi VA &amp; Bayar Lunas &rarr;
                                    </button>
                                </div>
                                @if ($invoice?->due_at)
                                    <span class="tabular-nums text-[11px] font-semibold text-rose-600">
                                        Batas pelunasan: {{ $invoice->due_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-slate-200/80 bg-slate-50/50 p-3.5 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-900">
                                    Tahap 3: Penerbitan Invoice &amp; Pembayaran VA Mandiri BLU
                                    <span class="ml-1.5 rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Selesai</span>
                                </p>
                                <span class="tabular-nums text-[11px] text-slate-400">
                                    {{ $invoice?->paid_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-600">
                                Pembayaran tagihan resmi <strong class="tabular-nums">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</strong> telah terverifikasi lunas 100% melalui Virtual Account Kas BLU Politeknik Negeri Jakarta.
                            </p>
                            <div class="flex flex-wrap items-center gap-3 print:hidden">
                                <span class="tabular-nums rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                    Kwitansi: #{{ $kwitansiNumber }} (Lunas)
                                </span>
                                @if ($invoice)
                                    <button type="button" onclick="window.rlDetailOpenModal('invoice')"
                                            class="text-[11px] font-semibold text-[#00877A] hover:underline">
                                        Lihat &amp; Cetak Invoice Lunas
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- TAHAP 4: JADWAL TERKUNCI, QR GATE PASS & BAST (MENDATANG DI STATE 1-2, AKTIF DI STATE 3, SELESAI DI STATE 4) --}}
                @if ($stateNumber < 3)
                    <div class="flex items-start gap-3 opacity-70">
                        <span class="tabular-nums flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-[11px] font-bold text-slate-500">4</span>
                        <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-700">
                                    Tahap 4: Jadwal Terkunci, QR Gate Pass &amp; Pelaksanaan
                                    <span class="ml-1.5 rounded bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Mendatang</span>
                                </p>
                                <span class="text-[11px] text-slate-400">Akses Masuk &amp; Induksi K3</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500">
                                QR Gate Pass digital akan terbit otomatis pasca pelunasan untuk akses masuk laboratorium dan verifikasi kehadiran tim peneliti. Wajib mengikuti safety briefing 15 menit sebelum sesi dimulai.
                            </p>
                        </div>
                    </div>
                @elseif ($stateNumber === 3)
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="3" height="3"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-[#00877A]/50 bg-[#E6F4F2]/30 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-900">
                                    Tahap 4: Jadwal Terkunci &amp; Pelaksanaan Riset
                                    <span class="ml-1.5 rounded border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#007266]">Jadwal Siap &amp; QR Gate Pass Aktif</span>
                                </p>
                                <span class="text-[11px] font-semibold text-[#007266]">Akses Masuk &amp; Induksi K3</span>
                            </div>
                            <p class="text-[11px] leading-relaxed text-slate-600">
                                Sesi penggunaan <strong>{{ $labName }}</strong> telah terkunci untuk jadwal <strong>{{ $bookingDateLabel }} ({{ $bookingSlotLabel }})</strong>. Tunjukkan QR Gate Pass digital kepada petugas jaga laboratorium saat registrasi K3.
                            </p>

                            @if ($order->order_type === 'lab_reservation' && $isPaid)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3.5">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Kode Pass</span>
                                            <span class="tabular-nums rounded border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 text-[11px] font-bold text-[#007266]">#{{ $qrPassCode }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-600">
                                            PIC: <strong class="text-slate-800">{{ $picName }}</strong> &bull; Berlaku: <strong class="tabular-nums text-slate-800">{{ $bookingDateShort }} ({{ $bookingSlotLabel }})</strong>
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 print:hidden">
                                        <button type="button" onclick="window.rlDetailOpenModal('qr')"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="3" height="3"/></svg>
                                            Tampilkan QR Gate Pass
                                        </button>
                                        <button type="button" onclick="window.rlDownloadQrPng()"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                            Unduh QR Pass (.PNG)
                                        </button>
                                    </div>
                                </div>
                            @endif

                            @if ($order->status === 'siap_diambil')
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 print:hidden">
                                    <p class="text-[11px] font-medium text-emerald-900">
                                        Petugas RTPU telah menandai sesi pengujian siap untuk serah terima hasil &amp; pengesahan Berita Acara Serah Terima (BAST).
                                    </p>
                                    <form method="POST" action="{{ route('b2b.reservasi.selesai', $order->id) }}">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-emerald-700 active:scale-[0.98]">
                                            Konfirmasi Selesai &amp; Terbitkan BAST
                                        </button>
                                    </form>
                                </div>
                            @endif

                            <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-[11px] text-amber-900">
                                <strong>Pengingat Keselamatan K3:</strong> Wajib hadir 15 menit sebelum sesi dimulai untuk safety induction dan pemindaian QR Gate Pass di pintu laboratorium.
                            </div>
                        </div>
                    </div>
                @else
                    {{-- STATE 4: SELESAI & BAST TERBIT --}}
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-emerald-200 bg-emerald-50/40 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-900">
                                    Tahap 4: Pelaksanaan Selesai &amp; Berita Acara Serah Terima (BAST)
                                    <span class="ml-1.5 rounded border border-emerald-200 bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Selesai &amp; BAST Terbit</span>
                                </p>
                                <span class="tabular-nums text-[11px] font-semibold text-emerald-700">Terverifikasi Digital BLU</span>
                            </div>
                            <p class="text-[11px] leading-relaxed text-slate-700">
                                Penggunaan fasilitas <strong>{{ $labName }}</strong> telah tuntas dilaksanakan sesuai SOP K3 laboratorium. Berita Acara Serah Terima nomor <strong class="tabular-nums">{{ $bastNumber }}</strong> telah diterbitkan dan disahkan secara elektronik.
                            </p>
                            <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-lg border border-emerald-200/80 bg-white px-3.5 py-2.5 print:hidden">
                                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                    <span class="tabular-nums rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-bold text-emerald-700">
                                        {{ $bastNumber }}
                                    </span>
                                    <span class="text-slate-500">Sah sesuai standar arsip BLU PNJ</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" onclick="window.rlDetailOpenModal('bast')"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                                        Pratinjau Dokumen BAST
                                    </button>
                                    @if ($invoice)
                                        <button type="button" onclick="window.rlDetailOpenModal('invoice')"
                                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                                            Invoice Lunas
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ===================================================================== --}}
    {{-- DETAIL RESERVASI, RINCIAN BIAYA & PROTOKOL K3 (2 KOLOM COMPACT)       --}}
    {{-- ===================================================================== --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- Kiri: Detail Reservasi & PIC Pengusul --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-7 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md bg-[#E6F4F2] text-[#00877A]">
                        <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Detail Reservasi &amp; PIC Pengusul</h3>
                </div>
                <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Identitas Mitra</span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Nama Pemohon / PIC Riset</p>
                    <p class="mt-0.5 font-bold text-slate-900">{{ $picName }}</p>
                    <p class="tabular-nums text-[11px] text-slate-500">NIB Mitra: {{ $companyNib }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Institusi / Perusahaan Pemohon</p>
                    <p class="mt-0.5 font-bold text-slate-900">{{ $companyName }}</p>
                    <p class="tabular-nums text-[11px] text-slate-500">NPWP: {{ $companyNpwp }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Kontak Darurat / WhatsApp</p>
                    <p class="tabular-nums mt-0.5 font-semibold text-slate-800">{{ $picPhone }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Alamat Surel Resmi</p>
                    <p class="mt-0.5 font-semibold text-slate-800">{{ $picEmail }}</p>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-3">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Topik &amp; Deskripsi Pengujian / Riset</p>
                <div class="mt-1.5 rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs leading-relaxed text-slate-700">
                    {{ $researchTopic }}
                </div>
            </div>

            <div class="border-t border-slate-100 pt-3">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Dokumen Terlampir &amp; TOR Teknis</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @if ($order->attachment_path)
                        <a href="{{ asset('storage/' . $order->attachment_path) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                            <svg width="14" height="14" class="h-3.5 w-3.5 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span>{{ basename($order->attachment_path) }}</span>
                        </a>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-1.5 text-[11px] text-slate-500">
                            Sesuai standar SOP &amp; spesifikasi katalog laboratorium BLU PNJ.
                        </span>
                    @endif
                </div>
            </div>
        </section>

        {{-- Kanan: Rincian Biaya Sinkron Admin RTPU + Protokol K3 --}}
        <div class="space-y-4 lg:col-span-5">
            <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h3 class="text-sm font-bold text-slate-900">Rincian Biaya &amp; Pajak BLU</h3>
                    <span class="rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600">SK Tarif PNBP PNJ</span>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Sewa Lab ({{ $qtySesi }} Sesi)</span>
                        <span class="tabular-nums font-semibold text-slate-900">Rp {{ number_format($financials['dpp'], 0, ',', '.') }}</span>
                    </div>
                    @if ($financials['discount_b2b'] > 0)
                        <div class="flex items-center justify-between text-emerald-700">
                            <span>Diskon Kemitraan B2B</span>
                            <span class="tabular-nums font-semibold">&minus; Rp {{ number_format($financials['discount_b2b'], 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between border-t border-slate-100 pt-1.5 text-slate-600">
                        <span>Dasar Pengenaan Pajak (DPP)</span>
                        <span class="tabular-nums font-semibold text-slate-800">Rp {{ number_format($financials['dpp_net'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>PPN 11%</span>
                        <span class="tabular-nums font-semibold text-slate-800">+ Rp {{ number_format($financials['ppn_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Pemotongan PPh Pasal 23 (2%)</span>
                        <span class="tabular-nums font-semibold text-sky-700">&minus; Rp {{ number_format($financials['pph23_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>e-Meterai PERURI</span>
                        <span class="tabular-nums font-semibold text-slate-800">+ Rp {{ number_format($financials['emeterai_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 pt-2.5">
                        <span class="font-bold text-slate-900">Total Tagihan (100% Lunas)</span>
                        <span class="tabular-nums text-base font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                    </div>
                </div>
                <p class="text-[10px] leading-relaxed text-slate-400">
                    Perhitungan pajak komersial sinkron dengan sistem keuangan Admin RTPU BLU Politeknik Negeri Jakarta.
                </p>
            </section>

            <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3 text-xs">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md bg-[#E6F4F2] text-[#00877A]">
                        <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Protokol K3 &amp; Keselamatan Kerja Lab</h3>
                </div>
                <p class="text-[11px] leading-relaxed text-slate-600">
                    Wajib mengenakan <strong>Jas Lab Standar</strong>, <strong>Kacamata Pelindung</strong>, dan <strong>Sepatu Safety Tertutup</strong>. Hadir 15 menit sebelum sesi dimulai untuk verifikasi QR Gate Pass dan safety induction.
                </p>
                <div class="grid grid-cols-3 gap-2 text-center text-[10px] font-semibold text-slate-700">
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-2 py-2.5">
                        <svg width="16" height="16" class="mx-auto mb-1 h-4 w-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
                        Jas Lab Katun
                    </div>
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-2 py-2.5">
                        <svg width="16" height="16" class="mx-auto mb-1 h-4 w-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        Safety Goggles
                    </div>
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-2 py-2.5">
                        <svg width="16" height="16" class="mx-auto mb-1 h-4 w-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Sepatu Tertutup
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- LAYOUT CETAK FORMAL TERISOLASI (1 HALAMAN A4): BUKTI PENGAJUAN LAB        --}}
{{-- ========================================================================= --}}
<section id="rl-print-bukti-pengajuan" class="hidden bg-white text-slate-900 space-y-3">
    {{-- Kop Surat Resmi UPA-RTPU PNJ --}}
    <div class="flex items-center justify-between gap-3 border-b-2 border-[#00877A] pb-3 print-avoid-break">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                <svg width="22" height="22" class="h-5.5 w-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
            </span>
            <div>
                <p class="text-[9.5px] font-bold tracking-wider text-slate-500 uppercase">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p>
                <h2 class="text-base font-extrabold tracking-tight text-[#00877A]">POLITEKNIK NEGERI JAKARTA</h2>
                <p class="text-[10.5px] font-bold text-slate-800">Unit Penunjang Akademik Riset Terapan &amp; Pengembangan Usaha (UPA-RTPU)</p>
                <p class="text-[9.5px] text-slate-500">Jl. Prof. Dr. G.A. Siwabessy, Kampus Baru UI Depok 16425 &bull; Telp: (021) 7270036 &bull; rtpu@pnj.ac.id</p>
            </div>
        </div>
        <div class="shrink-0 rounded-lg border border-teal-200 bg-[#E6F4F2] px-3 py-1.5 text-right">
            <p class="text-[9px] font-bold text-slate-500 uppercase">Dokumen Resmi BLU</p>
            <p class="tabular-nums text-xs font-extrabold text-[#00877A]">#{{ $order->order_code }}</p>
            <p class="tabular-nums text-[9px] text-slate-600">{{ $createdAtLabel }}</p>
        </div>
    </div>

    {{-- Judul Dokumen --}}
    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 print-avoid-break">
        <div>
            <p class="text-[9.5px] font-bold uppercase tracking-wider text-[#00877A]">Tanda Terima Pengajuan Layanan Laboratorium</p>
            <h3 class="text-sm font-extrabold tracking-tight text-slate-900">BUKTI PENGAJUAN RESERVASI FASILITAS LABORATORIUM</h3>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[10px] font-bold {{ $statusBadge['class'] }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
            {{ $statusBadge['label'] }}
        </span>
    </div>

    {{-- Ringkasan 4 Kolom --}}
    <div class="grid grid-cols-4 gap-2 rounded-lg border border-slate-200 p-2.5 text-[10.5px] print-avoid-break">
        <div>
            <p class="text-[9px] font-bold uppercase text-slate-400">Nomor Tiket</p>
            <p class="tabular-nums mt-0.5 font-extrabold text-[#00877A]">#{{ $order->order_code }}</p>
        </div>
        <div>
            <p class="text-[9px] font-bold uppercase text-slate-400">Tanggal Penggunaan</p>
            <p class="mt-0.5 font-bold text-slate-900">{{ $bookingDateLabel }}</p>
        </div>
        <div>
            <p class="text-[9px] font-bold uppercase text-slate-400">Sesi Operasional</p>
            <p class="tabular-nums mt-0.5 font-bold text-slate-900">{{ $bookingSlotLabel }} ({{ $qtySesi }} Sesi)</p>
        </div>
        <div>
            <p class="text-[9px] font-bold uppercase text-slate-400">Skema Pembayaran</p>
            <p class="mt-0.5 font-bold text-slate-900">100% Lunas (VA BLU)</p>
        </div>
    </div>

    {{-- Identitas Pemohon & Fasilitas Lab --}}
    <div class="grid grid-cols-2 gap-3 text-[10.5px] print-avoid-break">
        <div class="rounded-lg border border-slate-200 p-3 space-y-1">
            <p class="text-[9.5px] font-bold uppercase tracking-wider text-[#00877A]">Identitas Mitra &amp; PIC Riset</p>
            <table class="w-full">
                <tr><td class="w-24 py-0.5 text-slate-500">Perusahaan</td><td class="py-0.5 font-bold text-slate-900">: {{ $companyName }}</td></tr>
                <tr><td class="py-0.5 text-slate-500">NIB / NPWP</td><td class="tabular-nums py-0.5 text-slate-700">: {{ $companyNib }} / {{ $companyNpwp }}</td></tr>
                <tr><td class="py-0.5 text-slate-500">PIC Riset</td><td class="py-0.5 font-semibold text-slate-900">: {{ $picName }}</td></tr>
                <tr><td class="py-0.5 text-slate-500">Kontak / Surel</td><td class="tabular-nums py-0.5 text-slate-700">: {{ $picPhone }} &bull; {{ $picEmail }}</td></tr>
            </table>
        </div>
        <div class="rounded-lg border border-slate-200 p-3 space-y-1">
            <p class="text-[9.5px] font-bold uppercase tracking-wider text-[#00877A]">Fasilitas Laboratorium Tujuan</p>
            <table class="w-full">
                <tr><td class="w-24 py-0.5 text-slate-500">Laboratorium</td><td class="py-0.5 font-bold text-slate-900">: {{ $labName }} ({{ $labCode }})</td></tr>
                <tr><td class="py-0.5 text-slate-500">Unit Pengelola</td><td class="py-0.5 text-slate-700">: {{ $unitName }}</td></tr>
                <tr><td class="py-0.5 text-slate-500">Lokasi</td><td class="py-0.5 text-slate-700">: {{ $labLocation }}</td></tr>
                <tr><td class="py-0.5 text-slate-500">Penelaah / Lab</td><td class="py-0.5 text-slate-700">: {{ $technicianLabel }}</td></tr>
            </table>
        </div>
    </div>

    {{-- Topik Pengujian & Lampiran --}}
    <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 text-[10.5px] print-avoid-break">
        <p class="text-[9.5px] font-bold uppercase tracking-wider text-slate-500">Topik Pengujian / Keperluan Pemanfaatan Laboratorium</p>
        <p class="mt-1 text-slate-800 leading-relaxed">{{ $researchTopic }}</p>
        <p class="mt-1 text-[9.5px] text-slate-500">
            Lampiran TOR / CAD: <strong class="text-slate-700">{{ $order->attachment_path ? basename($order->attachment_path) : 'Mengacu SOP standar katalog laboratorium BLU PNJ' }}</strong>
        </p>
    </div>

    {{-- Rincian Biaya & Pajak BLU --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 print-avoid-break">
        <table class="min-w-full divide-y divide-slate-200 text-[10.5px]">
            <thead class="bg-slate-50 text-[9.5px] font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-3 py-1.5 text-left">Komponen Biaya &amp; Perpajakan BLU (SK Tarif PNBP PNJ)</th>
                    <th class="px-3 py-1.5 text-right">Nominal (IDR)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                <tr>
                    <td class="px-3 py-1.5 text-slate-700">Sewa Fasilitas {{ $labName }} ({{ $qtySesi }} Sesi)</td>
                    <td class="tabular-nums px-3 py-1.5 text-right font-semibold text-slate-900">Rp {{ number_format($financials['dpp'], 0, ',', '.') }}</td>
                </tr>
                @if ($financials['discount_b2b'] > 0)
                    <tr>
                        <td class="px-3 py-1.5 text-emerald-700">Diskon Kemitraan B2B</td>
                        <td class="tabular-nums px-3 py-1.5 text-right font-semibold text-emerald-700">&minus; Rp {{ number_format($financials['discount_b2b'], 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="px-3 py-1.5 text-slate-600">Dasar Pengenaan Pajak (DPP Neto)</td>
                    <td class="tabular-nums px-3 py-1.5 text-right font-semibold text-slate-800">Rp {{ number_format($financials['dpp_net'], 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="px-3 py-1.5 text-slate-600">PPN 11% (Faktur Pajak BLU)</td>
                    <td class="tabular-nums px-3 py-1.5 text-right font-semibold text-slate-800">+ Rp {{ number_format($financials['ppn_amount'], 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="px-3 py-1.5 text-slate-600">Pemotongan PPh Pasal 23 (2% Jasa/Sewa Lab)</td>
                    <td class="tabular-nums px-3 py-1.5 text-right font-semibold text-sky-700">&minus; Rp {{ number_format($financials['pph23_amount'], 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="px-3 py-1.5 text-slate-600">e-Meterai PERURI</td>
                    <td class="tabular-nums px-3 py-1.5 text-right font-semibold text-slate-800">+ Rp {{ number_format($financials['emeterai_amount'], 0, ',', '.') }}</td>
                </tr>
                <tr class="bg-[#E6F4F2]/70">
                    <td class="px-3 py-2 font-extrabold text-slate-900 uppercase">Total Estimasi Tagihan Resmi (100% Lunas)</td>
                    <td class="tabular-nums px-3 py-2 text-right text-sm font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
        <div class="border-t border-slate-200 bg-slate-50 px-3 py-1.5 text-[10px] text-slate-600">
            Terbilang: <em class="font-semibold text-slate-800">{{ $grandTotalWords }}</em>
        </div>
    </div>

    {{-- Status Verifikasi & Protokol K3 --}}
    <div class="grid grid-cols-2 gap-3 text-[10px] print-avoid-break">
        <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-2.5 text-amber-950">
            <p class="font-bold uppercase text-amber-900">Tahap Verifikasi &amp; SLA RTPU</p>
            <p class="mt-0.5 leading-relaxed">
                Pengajuan sedang diverifikasi oleh Admin UPA-RTPU &amp; teknisi unit {{ $unitName }} (SLA maks. 1&times;24 jam kerja). Invoice resmi &amp; nomor VA Bank Mandiri BLU terbit otomatis setelah verifikasi jadwal disetujui.
            </p>
        </div>
        <div class="rounded-lg border border-teal-200 bg-[#E6F4F2]/60 p-2.5 text-slate-700">
            <p class="font-bold uppercase text-[#007266]">Protokol Keselamatan K3 Laboratorium</p>
            <p class="mt-0.5 leading-relaxed">
                Tim peneliti wajib mengenakan <strong>Jas Lab Katun</strong>, <strong>Safety Goggles</strong>, dan <strong>Sepatu Safety Tertutup</strong>, serta hadir 15 menit sebelum sesi untuk safety induction &amp; pemindaian QR Gate Pass.
            </p>
        </div>
    </div>

    {{-- Footer Pengesahan --}}
    <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-[9px] text-slate-500 print-avoid-break">
        <span>Dicetak otomatis melalui Portal Mitra Industri (B2B) PNJ Prime &bull; {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB</span>
        <span class="tabular-nums font-bold text-slate-700">Doc ID: {{ $order->order_code }}-BUKTI</span>
    </div>
</section>

{{-- ========================================================================= --}}
{{-- MODAL 10b.1: INVOICE RESMI B2B (SINKRON PAJAK ADMIN RTPU + 1-PAGE A4)     --}}
{{-- ========================================================================= --}}
@if ($invoice)
    <div id="rl-modal-invoice"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rl-inv-title">
        <div class="print-sheet max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-3.5 text-xs">
            {{-- Header Kop Invoice --}}
            <div class="flex items-start justify-between gap-3 border-b-2 border-[#00877A] pb-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                        <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 id="rl-inv-title" class="text-sm font-extrabold tracking-tight text-slate-900">FAKTUR TAGIHAN RESMI (INVOICE B2B)</h3>
                            @if ($isPaid)
                                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">LUNAS 100%</span>
                            @else
                                <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800">MENUNGGU PEMBAYARAN</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-500">Sistem Informasi Manajemen BLU Politeknik Negeri Jakarta &bull; ISO 9001:2015</p>
                    </div>
                </div>
                <button type="button" onclick="window.rlDetailCloseModals()" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 print:hidden" aria-label="Tutup">&times;</button>
            </div>

            {{-- Metadata 4 Kolom --}}
            <div class="print-compact-gap grid grid-cols-2 gap-2.5 rounded-lg border border-slate-200/80 bg-slate-50 p-3 sm:grid-cols-4">
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">No. Invoice</p>
                    <p class="tabular-nums font-bold text-slate-900">{{ $invoice->invoice_number }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">No. Tiket Reservasi</p>
                    <p class="tabular-nums font-bold text-[#00877A]">#{{ $order->order_code }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Tanggal Terbit</p>
                    <p class="tabular-nums font-semibold text-slate-800">{{ $invoice->created_at?->locale('id')->translatedFormat('d M Y, H:i') }} WIB</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">{{ $isPaid ? 'Tanggal Lunas' : 'Jatuh Tempo' }}</p>
                    <p class="tabular-nums font-bold {{ $isPaid ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ $isPaid ? ($invoice->paid_at?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB') : ($invoice->due_at?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB') }}
                    </p>
                </div>
            </div>

            {{-- Penerbit & Tertagih --}}
            <div class="print-compact-gap grid grid-cols-2 gap-3">
                <div class="rounded-lg border border-slate-200/80 p-3 space-y-0.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold tracking-wider text-[#00877A] uppercase">Penerbit / BLU</span>
                        <span class="rounded bg-[#E6F4F2] px-1.5 py-0.5 text-[9px] font-bold text-[#007266]">PNBP BLU</span>
                    </div>
                    <p class="pt-1 font-bold text-slate-900">Politeknik Negeri Jakarta (BLU PNJ)</p>
                    <p class="text-[11px] text-slate-600">Unit Pengelola Kerja Sama &amp; Layanan Riset Terapan (RTPU)</p>
                    <p class="text-[10px] text-slate-500">Jl. Prof. Dr. G.A. Siwabessy, Kampus UI Depok 16425</p>
                    <p class="tabular-nums pt-0.5 text-[10px] font-semibold text-slate-700">NPWP: 00.123.456.7-412.000</p>
                </div>
                <div class="rounded-lg border border-slate-200/80 p-3 space-y-0.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold tracking-wider text-[#00877A] uppercase">Tertagih / Mitra Industri</span>
                        <span class="tabular-nums rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-600">B2B VERIFIED</span>
                    </div>
                    <p class="pt-1 font-bold text-slate-900">{{ $companyName }}</p>
                    <p class="text-[11px] text-slate-600">PIC: {{ $picName }} &bull; {{ $picPhone }}</p>
                    <p class="text-[10px] text-slate-500">{{ $picEmail }}</p>
                    <p class="tabular-nums pt-0.5 text-[10px] font-semibold text-slate-700">NPWP: {{ $companyNpwp }}</p>
                </div>
            </div>

            {{-- Status Banner Total --}}
            <div class="flex items-center justify-between gap-3 rounded-lg border {{ $isPaid ? 'border-emerald-200 bg-emerald-50' : 'border-teal-200 bg-[#E6F4F2]/50' }} px-3.5 py-2.5">
                <div>
                    <p class="font-bold {{ $isPaid ? 'text-emerald-900' : 'text-slate-900' }}">
                        Status: {{ $isPaid ? 'Lunas 100% Terverifikasi (Ref: ' . $trxRef . ')' : 'Menunggu Pelunasan Penuh (100% Lunas)' }}
                    </p>
                    <p class="text-[10px] {{ $isPaid ? 'text-emerald-700' : 'text-slate-600' }}">
                        Terbilang: <em>{{ $grandTotalWords }}</em>
                    </p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Total Tagihan Resmi</p>
                    <p class="tabular-nums text-lg font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</p>
                </div>
            </div>

            {{-- Tabel Item Layanan & Pajak Sinkron Admin RTPU --}}
            <div class="overflow-hidden rounded-lg border border-slate-200/80 print-avoid-break">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50 text-[10px] font-bold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-3 py-2 text-left">Deskripsi Layanan Laboratorium</th>
                            <th class="px-3 py-2 text-center">Qty / Durasi</th>
                            <th class="px-3 py-2 text-right">Harga Satuan</th>
                            <th class="px-3 py-2 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-3 py-2.5">
                                    <p class="font-bold text-slate-900">{{ $item->product?->name ?? $labName }}</p>
                                    <p class="text-[10px] text-slate-500">
                                        Jadwal: {{ $bookingDateLabel }} &bull; {{ $bookingSlotLabel }} &bull; Unit {{ $unitName }}
                                    </p>
                                </td>
                                <td class="tabular-nums px-3 py-2.5 text-center font-semibold text-slate-800">{{ $item->quantity }} Sesi</td>
                                <td class="tabular-nums px-3 py-2.5 text-right text-slate-700">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td class="tabular-nums px-3 py-2.5 text-right font-bold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Breakdown Pajak Sinkron Admin RTPU --}}
                <div class="border-t border-slate-200 bg-slate-50/70 px-3.5 py-2.5 space-y-1 text-[11px]">
                    <div class="flex justify-between">
                        <span class="text-slate-600">Subtotal Layanan (DPP Awal)</span>
                        <span class="tabular-nums font-semibold text-slate-900">Rp {{ number_format($financials['dpp'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Potongan / Diskon Kemitraan</span>
                        <span class="tabular-nums font-semibold {{ $financials['discount_b2b'] > 0 ? 'text-emerald-700' : 'text-slate-500' }}">
                            {{ $financials['discount_b2b'] > 0 ? '− Rp ' . number_format($financials['discount_b2b'], 0, ',', '.') : 'Rp 0' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Dasar Pengenaan Pajak (DPP Neto)</span>
                        <span class="tabular-nums font-semibold text-slate-900">Rp {{ number_format($financials['dpp_net'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">PPN 11%</span>
                        <span class="tabular-nums font-semibold text-slate-900">+ Rp {{ number_format($financials['ppn_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Pemotongan PPh Pasal 23 (2% Jasa/Lab)</span>
                        <span class="tabular-nums font-semibold text-sky-700">&minus; Rp {{ number_format($financials['pph23_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Biaya e-Meterai PERURI</span>
                        <span class="tabular-nums font-semibold text-slate-900">+ Rp {{ number_format($financials['emeterai_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-300 pt-2 text-xs">
                        <span class="font-extrabold text-slate-900 uppercase">Total Tagihan Akhir (100% Lunas)</span>
                        <span class="tabular-nums text-base font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Info VA & Legal Footer --}}
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 print-avoid-break">
                <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-2 text-[10px] text-slate-600">
                    <p class="font-bold text-slate-800">Kanal Pembayaran Resmi Kas BLU PNJ</p>
                    <p class="tabular-nums mt-0.5 font-bold text-slate-900">Bank Mandiri VA: {{ $invoice->va_number }}</p>
                    <p class="mt-0.5">Verifikasi otomatis tanpa unggah bukti transfer manual.</p>
                </div>
                <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-2 text-[10px] text-slate-600">
                    <p class="font-bold text-slate-800">Pengesahan Dokumen Elektronik</p>
                    <p class="mt-0.5">Diterbitkan sah oleh SIM-Keuangan BLU Politeknik Negeri Jakarta &amp; diakui untuk keperluan audit pajak korporat B2B.</p>
                </div>
            </div>

            {{-- Modal Footer Actions (Hidden on Print) --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 print:hidden">
                <button type="button" onclick="window.rlPrintSection('invoice')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Cetak / Unduh PDF (1 Hal. A4)
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="window.rlDetailCloseModals()"
                            class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                        Tutup
                    </button>
                    @if (! $isPaid)
                        <button type="button" onclick="window.rlDetailOpenModal('va')"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                            Bayar Sekarang via VA &rarr;
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif

{{-- ========================================================================= --}}
{{-- MODAL 10b.2: INSTRUKSI VA MANDIRI KAS BLU + SIMULASI KONFIRMASI BAYAR     --}}
{{-- ========================================================================= --}}
@if ($stateNumber === 2 && $invoice)
    <div id="rl-modal-va"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px] print:hidden"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rl-va-title">
        <div class="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h3 id="rl-va-title" class="text-base font-bold text-slate-900">Instruksi Pembayaran</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Selesaikan pembayaran 100% Lunas untuk mengunci jadwal reservasi laboratorium.</p>
                </div>
                <button type="button" onclick="window.rlDetailCloseModals()" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">&times;</button>
            </div>

            <div class="flex items-center justify-between gap-2 rounded-lg border border-teal-200 bg-[#E6F4F2]/60 px-3.5 py-3">
                <div>
                    <p class="text-[10px] font-bold tracking-wider text-[#007266] uppercase">Total Pembayaran (100% Lunas)</p>
                    <p class="tabular-nums text-xl font-extrabold text-[#00877A]">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</p>
                </div>
                <div class="text-right">
                    <span class="tabular-nums rounded border border-teal-200 bg-white px-2 py-0.5 text-[10px] font-bold text-slate-700">#{{ $order->order_code }}</span>
                    <p class="mt-1 text-[10px] font-medium text-[#007266]">Termasuk PPN 11%, PPh 23 &amp; e-Meterai</p>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-11 items-center justify-center rounded bg-[#003d79] text-[10px] font-extrabold text-white">BMRI</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Bank Mandiri (Kas BLU PNJ)</p>
                            <p class="text-[10px] text-slate-500">Rekening Penampung Layanan Riset Terapan</p>
                        </div>
                    </div>
                    <span class="rounded border border-sky-200 bg-sky-50 px-2 py-0.5 text-[9px] font-bold text-sky-700 uppercase">Virtual Account</span>
                </div>

                <div>
                    <p class="mb-1 text-[10px] font-semibold text-slate-500">Nomor Virtual Account (VA)</p>
                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <span class="tabular-nums text-base font-extrabold tracking-wide text-slate-900">{{ $invoice->va_number }}</span>
                        <button type="button"
                                onclick="navigator.clipboard?.writeText('{{ $invoice->va_number }}'); this.textContent='Tersalin';"
                                class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition-colors hover:bg-slate-100">
                            Salin
                        </button>
                    </div>
                </div>

                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-medium text-emerald-800">
                    Verifikasi otomatis 1–2 menit pasca transfer (tanpa unggah bukti manual).
                </div>
            </div>

            @if ($invoice->due_at)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-[11px] text-amber-900">
                    <p class="font-bold">Jatuh Tempo Pembayaran: <span class="tabular-nums">{{ $invoice->due_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB</span></p>
                    <p class="mt-0.5 text-amber-800">Harap selesaikan pelunasan tepat waktu agar slot jadwal laboratorium tidak terlepas otomatis.</p>
                </div>
            @endif

            <div class="rounded-lg border border-slate-200/80 bg-white p-3.5 text-[11px] space-y-2">
                <p class="font-bold text-slate-900">Petunjuk Transfer — Livin' by Mandiri / ATM / Internet Banking</p>
                <ol class="list-decimal space-y-1 pl-4 text-slate-600">
                    <li>Buka aplikasi <strong>Livin' by Mandiri</strong>, pilih menu <strong>Bayar</strong>.</li>
                    <li>Pilih kategori <strong>Pendidikan</strong>, cari penyedia jasa <strong>Politeknik Negeri Jakarta (BLU)</strong>.</li>
                    <li>Masukkan nomor VA <strong class="tabular-nums">{{ $invoice->va_number }}</strong>, pastikan tertera <strong>{{ $companyName }}</strong> dengan nominal tepat <strong class="tabular-nums">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</strong>.</li>
                </ol>
            </div>

            <form method="POST" action="{{ route('b2b.pesanan.bayar', $order->id) }}" class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                @csrf
                <button type="button" onclick="window.rlDetailCloseModals()"
                        class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    Tutup
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                    Simulasi Konfirmasi Bayar Lunas
                </button>
            </form>
        </div>
    </div>
@endif

{{-- ========================================================================= --}}
{{-- MODAL 11a: QR GATE PASS (KHUSUS LAB_RESERVATION LUNAS + UNDUH .PNG)       --}}
{{-- ========================================================================= --}}
@if ($order->order_type === 'lab_reservation' && $isPaid)
    <div id="rl-modal-qr"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px] print:hidden"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rl-qr-title">
        <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white shadow-xl">
            {{-- Header Teal Solid --}}
            <div class="flex items-start justify-between gap-3 bg-[#00877A] px-5 py-4 text-white">
                <div>
                    <div class="flex flex-wrap items-center gap-2 text-[10px] font-bold">
                        <span class="rounded bg-white/15 px-2 py-0.5 tracking-wider uppercase">Terverifikasi K3 &amp; Keuangan</span>
                        <span class="tabular-nums rounded bg-black/15 px-2 py-0.5">#{{ $order->order_code }}</span>
                    </div>
                    <h3 id="rl-qr-title" class="mt-2 text-base font-extrabold tracking-tight">PASS DIGITAL AKSES LABORATORIUM</h3>
                    <p class="text-[11px] text-teal-100">Politeknik Negeri Jakarta &bull; Unit Layanan Terpadu Laboratorium &amp; Riset</p>
                </div>
                <button type="button" onclick="window.rlDetailCloseModals()" class="rounded p-1 text-teal-100 hover:bg-white/15 hover:text-white" aria-label="Tutup">&times;</button>
            </div>

            <div class="p-5 space-y-4">
                {{-- QR Code + Lab Title --}}
                <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                    <div class="flex shrink-0 flex-col items-center rounded-lg border border-slate-200 bg-white p-3">
                        <canvas id="rl-qr-canvas" width="168" height="168" class="h-[168px] w-[168px]"></canvas>
                        <span class="mt-2 rounded bg-[#00877A] px-2.5 py-0.5 text-[9px] font-bold tracking-wider text-white uppercase">PNJ ACCESS</span>
                        <span class="tabular-nums mt-1 text-[10px] font-bold text-emerald-700">TERKONFIRMASI / LUNAS</span>
                    </div>

                    <div class="min-w-0 flex-1 space-y-2 text-xs">
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold tracking-wider text-[#00877A] uppercase">
                            Pintu Masuk Turnstile Lab &amp; Registrasi K3
                        </span>
                        <h4 class="text-base font-extrabold text-slate-900">{{ $labName }}</h4>
                        <p class="flex items-start gap-1.5 text-[11px] text-slate-500">
                            <svg width="13" height="13" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>{{ $labLocation }}</span>
                        </p>
                        <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-2 text-[11px] text-slate-600">
                            Tunjukkan kode QR ini ke kamera pemindai turnstile atau petugas jaga K3 laboratorium saat kedatangan.
                        </div>
                        <p class="tabular-nums text-[11px] text-slate-500">
                            Kode Pass: <strong class="text-slate-900">{{ $qrPassCode }}</strong>
                        </p>
                    </div>
                </div>

                {{-- 2x2 Info Grid --}}
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 text-xs">
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">Jadwal Sesi Reservasi</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $bookingDateLabel }}</p>
                        <p class="tabular-nums text-[11px] text-slate-600">{{ $bookingSlotLabel }}</p>
                    </div>
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">PIC Penanggung Jawab Mitra</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $picName }}</p>
                        <p class="text-[11px] text-slate-600">{{ $companyName }}</p>
                    </div>
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">Fasilitas Terkunci &amp; Pendamping</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $unitName }}</p>
                        <p class="text-[11px] text-[#007266]">Teknisi: {{ $technicianLabel }}</p>
                    </div>
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">Status Transaksi &amp; Finansial</p>
                        <p class="mt-0.5 flex items-center gap-1.5">
                            <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">TERKONFIRMASI / LUNAS</span>
                            <span class="tabular-nums font-bold text-slate-900">Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}</span>
                        </p>
                        <p class="tabular-nums mt-0.5 text-[10px] text-slate-500">Ref: {{ $trxRef }}</p>
                    </div>
                </div>

                {{-- K3 Reminder --}}
                <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-[11px] text-amber-900">
                    <strong>Protokol K3 &amp; Ketentuan Masuk Lab:</strong> Wajib membawa Jas Lab Standar, Kacamata Pelindung, Sepatu Safety Tertutup, serta Kartu Identitas Mitra yang sah. Dilarang membawa makanan/cairan ke area instrumen presisi.
                </div>

                {{-- Actions --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                    <button type="button" onclick="window.rlDownloadQrPng()"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Unduh QR Pass (.PNG)
                    </button>
                    <button type="button" onclick="window.rlDetailCloseModals()"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- ========================================================================= --}}
{{-- MODAL 12a: PRATINJAU DOKUMEN BAST (1-PAGE A4 PRINTABLE)                   --}}
{{-- ========================================================================= --}}
@if ($stateNumber === 4)
    <div id="rl-modal-bast"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rl-bast-title">
        <div class="print-sheet max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white shadow-xl">
            {{-- Modal Top Chrome (Hidden on Print) --}}
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3 print:hidden">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                    </span>
                    <div>
                        <h3 id="rl-bast-title" class="text-xs font-bold text-slate-900">Pratinjau Berita Acara Serah Terima (BAST)</h3>
                        <p class="tabular-nums text-[10px] text-slate-500">No: {{ $bastNumber }} &bull; Status: Sah &amp; Terverifikasi Digital BLU</p>
                    </div>
                </div>
                <button type="button" onclick="window.rlDetailCloseModals()" class="rounded p-1 text-slate-400 hover:bg-slate-200 hover:text-slate-700" aria-label="Tutup">&times;</button>
            </div>

            {{-- Printable A4 Document Body --}}
            <div class="bast-print-pad p-6 space-y-4 text-xs text-slate-800">
                {{-- Kop Surat Resmi BLU PNJ --}}
                <div class="flex items-center gap-4 border-b-2 border-slate-900 pb-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                        <svg width="24" height="24" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                    </span>
                    <div class="flex-1 text-center">
                        <p class="text-[10px] font-bold tracking-wider text-slate-600 uppercase">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p>
                        <p class="text-base font-extrabold tracking-tight text-[#007266]">POLITEKNIK NEGERI JAKARTA</p>
                        <p class="text-[11px] font-bold text-slate-800 uppercase">Unit Layanan Terpadu Riset &amp; Laboratorium Terpadu (RTPU)</p>
                        <p class="text-[10px] text-slate-500">Jl. Prof. Dr. G.A. Siwabessy, Kampus UI Depok 16425 &bull; Telp: (021) 7270036 &bull; Email: rtpu@pnj.ac.id</p>
                    </div>
                </div>

                {{-- Judul BAST --}}
                <div class="text-center">
                    <h4 class="text-sm font-extrabold tracking-wide text-slate-900 underline underline-offset-4 uppercase">
                        Berita Acara Serah Terima Penggunaan Fasilitas Laboratorium
                    </h4>
                    <p class="tabular-nums mt-1 text-[11px] font-semibold text-slate-600">Nomor: {{ $bastNumber }}</p>
                </div>

                {{-- Paragraf Pembuka --}}
                <p class="text-[11px] leading-relaxed text-slate-700">
                    Pada hari ini, <strong>{{ $bastDateWords }}</strong>, bertempat di Politeknik Negeri Jakarta Kampus Kukusan Depok, telah dilaksanakan penyelesaian penggunaan fasilitas laboratorium serta penyerahan hasil pengujian dan serah terima layanan oleh dan di antara:
                </p>

                {{-- Pihak Pertama & Pihak Kedua --}}
                <div class="grid grid-cols-2 gap-3 text-[11px] print-avoid-break">
                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3 space-y-1">
                        <p class="text-[10px] font-bold tracking-wider text-[#00877A] uppercase">Pihak Pertama (Penyedia Layanan)</p>
                        <table class="w-full text-[11px]">
                            <tr><td class="w-16 py-0.5 text-slate-500">Nama</td><td class="py-0.5 font-bold text-slate-900">: {{ $technicianLabel }}</td></tr>
                            <tr><td class="py-0.5 text-slate-500">Unit</td><td class="py-0.5 text-slate-700">: {{ $unitName }}</td></tr>
                            <tr><td class="py-0.5 text-slate-500">Instansi</td><td class="py-0.5 text-slate-700">: Politeknik Negeri Jakarta (BLU PNJ)</td></tr>
                        </table>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3 space-y-1">
                        <p class="text-[10px] font-bold tracking-wider text-[#00877A] uppercase">Pihak Kedua (Pengguna Layanan)</p>
                        <table class="w-full text-[11px]">
                            <tr><td class="w-16 py-0.5 text-slate-500">Nama</td><td class="py-0.5 font-bold text-slate-900">: {{ $picName }}</td></tr>
                            <tr><td class="py-0.5 text-slate-500">Mitra</td><td class="py-0.5 text-slate-700">: {{ $companyName }}</td></tr>
                            <tr><td class="py-0.5 text-slate-500">NPWP</td><td class="tabular-nums py-0.5 text-slate-700">: {{ $companyNpwp }}</td></tr>
                        </table>
                    </div>
                </div>

                {{-- Rincian Pelaksanaan --}}
                <div class="print-avoid-break">
                    <p class="mb-1.5 text-[10px] font-bold tracking-wider text-slate-700 uppercase">Rincian Pelaksanaan &amp; Pemanfaatan Fasilitas</p>
                    <div class="overflow-hidden rounded-lg border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-[11px]">
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr>
                                    <td class="w-40 bg-slate-50 px-3 py-1.5 font-semibold text-slate-600">Laboratorium</td>
                                    <td class="px-3 py-1.5 font-bold text-slate-900">{{ $labName }} ({{ $labCode }})</td>
                                </tr>
                                <tr>
                                    <td class="bg-slate-50 px-3 py-1.5 font-semibold text-slate-600">No. Tiket &amp; Invoice</td>
                                    <td class="tabular-nums px-3 py-1.5 text-slate-800">#{{ $order->order_code }} &bull; {{ $invoice?->invoice_number ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="bg-slate-50 px-3 py-1.5 font-semibold text-slate-600">Jadwal &amp; Sesi</td>
                                    <td class="tabular-nums px-3 py-1.5 text-slate-800">{{ $bookingDateLabel }} &bull; {{ $bookingSlotLabel }} ({{ $qtySesi }} Sesi)</td>
                                </tr>
                                <tr>
                                    <td class="bg-slate-50 px-3 py-1.5 font-semibold text-slate-600">Lokasi &amp; Fasilitas</td>
                                    <td class="px-3 py-1.5 text-slate-800">{{ $labLocation }}</td>
                                </tr>
                                <tr>
                                    <td class="bg-slate-50 px-3 py-1.5 font-semibold text-slate-600">Keperluan Riset</td>
                                    <td class="px-3 py-1.5 text-slate-800">{{ $researchTopic }}</td>
                                </tr>
                                <tr>
                                    <td class="bg-slate-50 px-3 py-1.5 font-semibold text-slate-600">Hasil &amp; Serah Terima</td>
                                    <td class="px-3 py-1.5 font-semibold text-emerald-700">Selesai 100% — Fasilitas telah dikembalikan dalam kondisi baik dan seluruh hasil uji diserahterimakan lengkap.</td>
                                </tr>
                                <tr>
                                    <td class="bg-slate-50 px-3 py-1.5 font-semibold text-slate-600">Total Nilai Layanan</td>
                                    <td class="tabular-nums px-3 py-1.5 font-bold text-[#00877A]">
                                        Rp {{ number_format($financials['grand_total'], 0, ',', '.') }}
                                        <span class="ml-1.5 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Lunas 100% VA Mandiri BLU</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <p class="text-center text-[10px] italic text-slate-500">
                    Demikian Berita Acara Serah Terima ini dibuat dalam bentuk dokumen elektronik berkekuatan hukum tetap, dan telah diverifikasi secara sah oleh kedua belah pihak.
                </p>

                {{-- Tanda Tangan Digital 2 Kolom --}}
                <div class="grid grid-cols-2 gap-4 pt-1 text-center print-avoid-break">
                    <div class="rounded-lg border border-slate-200 p-3 flex flex-col items-center">
                        <p class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Pihak Kedua (Pengguna Layanan)</p>
                        <canvas id="rl-bast-qr-mitra" width="76" height="76" class="my-2 h-[76px] w-[76px]"></canvas>
                        <p class="text-xs font-bold text-slate-900">{{ $picName }}</p>
                        <p class="text-[10px] text-slate-500">{{ $companyName }}</p>
                        <span class="tabular-nums mt-1.5 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[9px] font-semibold text-emerald-700">
                            Disahkan Digital via PNJ Prime &bull; {{ $order->updated_at?->format('d/m/Y H:i') }} WIB
                        </span>
                    </div>
                    <div class="rounded-lg border border-slate-200 p-3 flex flex-col items-center">
                        <p class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Pihak Pertama (Penyedia Layanan)</p>
                        <canvas id="rl-bast-qr-pnj" width="76" height="76" class="my-2 h-[76px] w-[76px]"></canvas>
                        <p class="text-xs font-bold text-slate-900">{{ $technicianLabel }}</p>
                        <p class="text-[10px] text-slate-500">{{ $unitName }}</p>
                        <span class="tabular-nums mt-1.5 rounded border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 text-[9px] font-semibold text-[#007266]">
                            Disahkan Digital BLU PNJ &bull; {{ $order->updated_at?->format('d/m/Y H:i') }} WIB
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-[9px] text-slate-400">
                    <span>Sah sesuai UU ITE No. 11/2008 &amp; PP No. 71/2019 tentang Penyelenggaraan Sistem Elektronik.</span>
                    <span class="tabular-nums font-semibold">Doc ID: {{ $order->order_code }}-BAST</span>
                </div>
            </div>

            {{-- Footer Buttons (Hidden on Print) --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3 print:hidden">
                <span class="text-[11px] font-medium text-slate-500">Format cetak terkunci 1 halaman A4 portrait.</span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="window.rlDetailCloseModals()"
                            class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                        Tutup
                    </button>
                    <button type="button" onclick="window.rlPrintSection('bast')"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        Cetak / Unduh BAST (PDF)
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- ========================================================================= --}}
{{-- MODAL KONFIRMASI PEMBATALAN RESERVASI (STATE 1 & STATE 2)                 --}}
{{-- ========================================================================= --}}
@if (in_array($stateNumber, [1, 2], true))
    <div id="rl-modal-cancel"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px] print:hidden"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rl-cancel-title">
        <div class="w-full max-w-sm rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
            <div>
                <h3 id="rl-cancel-title" class="text-sm font-bold text-slate-900">Batalkan Pengajuan Reservasi?</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                    Pengajuan <strong class="tabular-nums text-slate-800">#{{ $order->order_code }}</strong> pada <strong>{{ $bookingDateLabel }} ({{ $bookingSlotLabel }})</strong> akan dibatalkan dan slot jadwal akan dibuka kembali.
                </p>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" onclick="window.rlDetailCloseModals()"
                        class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    Kembali
                </button>
                <form method="POST" action="{{ route('b2b.reservasi.batal', $order->id) }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-rose-700 active:scale-[0.98]">
                        Ya, Batalkan Reservasi
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        /* =====================================================================
         * Pure-JS Scannable ISO/IEC 18004 QR Code Generator (Byte Mode, ECC-M)
         * Zero external CDN dependency, crisp module rendering on Canvas.
         * ===================================================================== */
        const PnjQr = (function () {
            const EXP = new Uint8Array(512);
            const LOG = new Uint8Array(256);
            (function initGalois() {
                let x = 1;
                for (let i = 0; i < 255; i++) {
                    EXP[i] = x;
                    LOG[x] = i;
                    x <<= 1;
                    if (x & 0x100) x ^= 0x11d;
                }
                for (let i = 255; i < 512; i++) EXP[i] = EXP[i - 255];
            })();

            function gfMul(a, b) {
                if (a === 0 || b === 0) return 0;
                return EXP[LOG[a] + LOG[b]];
            }

            function rsGenPoly(degree) {
                let poly = [1];
                for (let i = 0; i < degree; i++) {
                    const next = new Array(poly.length + 1).fill(0);
                    for (let j = 0; j < poly.length; j++) {
                        next[j] ^= poly[j];
                        next[j + 1] ^= gfMul(poly[j], EXP[i]);
                    }
                    poly = next;
                }
                return poly;
            }

            function rsRemainder(data, ecLen) {
                const gen = rsGenPoly(ecLen);
                const res = new Uint8Array(ecLen);
                for (let i = 0; i < data.length; i++) {
                    const factor = data[i] ^ res[0];
                    res.copyWithin(0, 1);
                    res[ecLen - 1] = 0;
                    for (let j = 0; j < ecLen; j++) {
                        res[j] ^= gfMul(gen[j + 1], factor);
                    }
                }
                return res;
            }

            // Version table for ECC-M (single-block or 2-block versions 2..6, capacity up to 106 bytes)
            const VERSIONS = [
                { ver: 2, size: 25, totalData: 28, ecPerBlock: 16, blocks: [28], align: [6, 18] },
                { ver: 3, size: 29, totalData: 44, ecPerBlock: 26, blocks: [44], align: [6, 22] },
                { ver: 4, size: 33, totalData: 64, ecPerBlock: 18, blocks: [32, 32], align: [6, 26] },
                { ver: 5, size: 37, totalData: 86, ecPerBlock: 24, blocks: [43, 43], align: [6, 30] },
                { ver: 6, size: 41, totalData: 108, ecPerBlock: 16, blocks: [27, 27, 27, 27], align: [6, 34] },
            ];

            function buildMatrix(text) {
                const bytes = Array.from(new TextEncoder().encode(text));
                let spec = VERSIONS[VERSIONS.length - 1];
                for (let i = 0; i < VERSIONS.length; i++) {
                    if (bytes.length + 2 <= VERSIONS[i].totalData) {
                        spec = VERSIONS[i];
                        break;
                    }
                }
                const payload = bytes.slice(0, spec.totalData - 2);

                // Bit stream: 0100 (Byte mode), 8-bit length, payload, terminator, pad bytes
                const bits = [];
                function pushBits(val, len) {
                    for (let i = len - 1; i >= 0; i--) bits.push((val >> i) & 1);
                }
                pushBits(0b0100, 4);
                pushBits(payload.length, 8);
                for (let i = 0; i < payload.length; i++) pushBits(payload[i], 8);
                const maxBits = spec.totalData * 8;
                const termLen = Math.min(4, maxBits - bits.length);
                pushBits(0, termLen);
                while (bits.length % 8 !== 0) bits.push(0);

                const dataBytes = [];
                for (let i = 0; i < bits.length; i += 8) {
                    let b = 0;
                    for (let j = 0; j < 8; j++) b = (b << 1) | bits[i + j];
                    dataBytes.push(b);
                }
                const pads = [0xEC, 0x11];
                let pIdx = 0;
                while (dataBytes.length < spec.totalData) {
                    dataBytes.push(pads[pIdx % 2]);
                    pIdx++;
                }

                // Split into RS blocks & interleave
                const dBlocks = [];
                const eBlocks = [];
                let offset = 0;
                for (let i = 0; i < spec.blocks.length; i++) {
                    const len = spec.blocks[i];
                    const blk = dataBytes.slice(offset, offset + len);
                    offset += len;
                    dBlocks.push(blk);
                    eBlocks.push(rsRemainder(blk, spec.ecPerBlock));
                }

                const codewords = [];
                const maxDataLen = Math.max.apply(null, spec.blocks);
                for (let i = 0; i < maxDataLen; i++) {
                    for (let b = 0; b < dBlocks.length; b++) {
                        if (i < dBlocks[b].length) codewords.push(dBlocks[b][i]);
                    }
                }
                for (let i = 0; i < spec.ecPerBlock; i++) {
                    for (let b = 0; b < eBlocks.length; b++) {
                        codewords.push(eBlocks[b][i]);
                    }
                }

                const n = spec.size;
                const mat = Array.from({ length: n }, function () { return new Int8Array(n); });
                const isFunc = Array.from({ length: n }, function () { return new Uint8Array(n); });

                function setFunc(r, c, dark) {
                    if (r < 0 || c < 0 || r >= n || c >= n) return;
                    mat[r][c] = dark ? 1 : 0;
                    isFunc[r][c] = 1;
                }

                function drawFinder(top, left) {
                    for (let r = -1; r <= 7; r++) {
                        for (let c = -1; c <= 7; c++) {
                            const rr = top + r, cc = left + c;
                            if (rr < 0 || cc < 0 || rr >= n || cc >= n) continue;
                            const inOuter = r >= 0 && r <= 6 && c >= 0 && c <= 6 && (r === 0 || r === 6 || c === 0 || c === 6);
                            const inInner = r >= 2 && r <= 4 && c >= 2 && c <= 4;
                            setFunc(rr, cc, inOuter || inInner);
                        }
                    }
                }

                drawFinder(0, 0);
                drawFinder(0, n - 7);
                drawFinder(n - 7, 0);

                // Timing patterns
                for (let i = 8; i < n - 8; i++) {
                    setFunc(6, i, i % 2 === 0);
                    setFunc(i, 6, i % 2 === 0);
                }

                // Alignment pattern (bottom-right for ver 2..6)
                const ac = spec.align[spec.align.length - 1];
                for (let r = -2; r <= 2; r++) {
                    for (let c = -2; c <= 2; c++) {
                        const dark = Math.max(Math.abs(r), Math.abs(c)) !== 1;
                        setFunc(ac + r, ac + c, dark);
                    }
                }

                // Reserve format areas + dark module
                for (let i = 0; i < 9; i++) {
                    if (!isFunc[8][i]) setFunc(8, i, false);
                    if (!isFunc[i][8]) setFunc(i, 8, false);
                }
                for (let i = 0; i < 8; i++) {
                    setFunc(8, n - 1 - i, false);
                    setFunc(n - 1 - i, 8, false);
                }
                setFunc(n - 8, 8, true);

                // Place data bits (zigzag upwards/downwards) with mask 0 ((r + c) % 2 === 0)
                let bitIdx = 0;
                const totalBits = codewords.length * 8;
                let upward = true;
                for (let right = n - 1; right >= 1; right -= 2) {
                    if (right === 6) right = 5;
                    for (let step = 0; step < n; step++) {
                        const r = upward ? (n - 1 - step) : step;
                        for (let dx = 0; dx < 2; dx++) {
                            const c = right - dx;
                            if (isFunc[r][c]) continue;
                            let bit = 0;
                            if (bitIdx < totalBits) {
                                bit = (codewords[bitIdx >> 3] >> (7 - (bitIdx & 7))) & 1;
                                bitIdx++;
                            }
                            if ((r + c) % 2 === 0) bit ^= 1;
                            mat[r][c] = bit;
                        }
                    }
                    upward = !upward;
                }

                // Format info for ECC-M (00) + Mask 0 (000) => 5-bit data 00000 => BCH + XOR 101010000010010 = 0x5412
                const formatBits = 0x5412;
                for (let i = 0; i <= 5; i++) setFunc(8, i, ((formatBits >> (14 - i)) & 1) === 1);
                setFunc(8, 7, ((formatBits >> 8) & 1) === 1);
                setFunc(8, 8, ((formatBits >> 7) & 1) === 1);
                setFunc(7, 8, ((formatBits >> 6) & 1) === 1);
                for (let i = 9; i < 15; i++) setFunc(14 - i, 8, ((formatBits >> (14 - i)) & 1) === 1);

                for (let i = 0; i < 8; i++) setFunc(8, n - 1 - i, ((formatBits >> i) & 1) === 1);
                for (let i = 8; i < 15; i++) setFunc(n - 15 + i, 8, ((formatBits >> i) & 1) === 1);

                return mat;
            }

            function drawToCanvas(canvas, text, colorDark, colorLight) {
                if (!canvas) return;
                const mat = buildMatrix(text);
                const n = mat.length;
                const ctx = canvas.getContext('2d');
                const w = canvas.width;
                const quiet = 2;
                const cell = Math.floor(w / (n + quiet * 2));
                const actualSize = cell * (n + quiet * 2);
                const pad = Math.floor((w - actualSize) / 2);

                ctx.fillStyle = colorLight || '#FFFFFF';
                ctx.fillRect(0, 0, w, w);
                ctx.fillStyle = colorDark || '#0F172A';
                for (let r = 0; r < n; r++) {
                    for (let c = 0; c < n; c++) {
                        if (mat[r][c]) {
                            ctx.fillRect(pad + (c + quiet) * cell, pad + (r + quiet) * cell, cell, cell);
                        }
                    }
                }
            }

            return { buildMatrix: buildMatrix, drawToCanvas: drawToCanvas };
        })();

        // Render QR canvases present on page
        const qrPayload = @json($qrPayloadString);
        const qrModalCanvas = document.getElementById('rl-qr-canvas');
        if (qrModalCanvas) {
            PnjQr.drawToCanvas(qrModalCanvas, qrPayload, '#005A50', '#FFFFFF');
        }

        const bastQrMitra = document.getElementById('rl-bast-qr-mitra');
        if (bastQrMitra) {
            PnjQr.drawToCanvas(bastQrMitra, @json($bastMitraQrString), '#0F172A', '#FFFFFF');
        }
        const bastQrPnj = document.getElementById('rl-bast-qr-pnj');
        if (bastQrPnj) {
            PnjQr.drawToCanvas(bastQrPnj, @json($bastPnjQrString), '#007266', '#FFFFFF');
        }

        // Export High-DPI Clean White PNG Gate Pass
        window.rlDownloadQrPng = function () {
            const canvas = document.createElement('canvas');
            const W = 900;
            const H = 1140;
            canvas.width = W;
            canvas.height = H;
            const ctx = canvas.getContext('2d');

            // Crisp white background
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, W, H);

            // Outer subtle card border
            ctx.strokeStyle = '#CBD5E1';
            ctx.lineWidth = 3;
            ctx.strokeRect(24, 24, W - 48, H - 48);

            // Top PNJ Teal Header Banner
            ctx.fillStyle = '#00877A';
            ctx.fillRect(24, 24, W - 48, 152);

            ctx.fillStyle = '#CCF0EC';
            ctx.font = '600 20px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('POLITEKNIK NEGERI JAKARTA  •  UNIT LAYANAN TERPADU RTPU', 64, 72);

            ctx.fillStyle = '#FFFFFF';
            ctx.font = '800 34px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('QR GATE PASS LABORATORIUM', 64, 118);

            ctx.fillStyle = '#E6F4F2';
            ctx.font = '600 18px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('Kode Pesanan: #' + @json($order->order_code) + '   |   Kode Pass: #' + @json($qrPassCode), 64, 152);

            // Status Pill TERKONFIRMASI / LUNAS
            ctx.fillStyle = '#ECFDF5';
            ctx.fillRect(64, 206, 350, 44);
            ctx.strokeStyle = '#A7F3D0';
            ctx.lineWidth = 2;
            ctx.strokeRect(64, 206, 350, 44);

            ctx.fillStyle = '#047857';
            ctx.font = '800 20px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('STATUS: TERKONFIRMASI / LUNAS', 84, 235);

            // Sharp QR Code Centered
            const qrSize = 420;
            const qrX = Math.floor((W - qrSize) / 2);
            const qrY = 278;

            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(qrX - 16, qrY - 16, qrSize + 32, qrSize + 32);
            ctx.strokeStyle = '#E2E8F0';
            ctx.lineWidth = 2;
            ctx.strokeRect(qrX - 16, qrY - 16, qrSize + 32, qrSize + 32);

            const qrTemp = document.createElement('canvas');
            qrTemp.width = qrSize;
            qrTemp.height = qrSize;
            PnjQr.drawToCanvas(qrTemp, qrPayload, '#0F172A', '#FFFFFF');
            ctx.drawImage(qrTemp, qrX, qrY);

            // Divider
            ctx.strokeStyle = '#E2E8F0';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(64, 748);
            ctx.lineTo(W - 64, 748);
            ctx.stroke();

            // Structured Metadata Rows
            const rows = [
                ['KODE PESANAN', '#' + @json($order->order_code)],
                ['NAMA MITRA', @json($companyName) + ' (PIC: ' + @json($picName) + ')'],
                ['FASILITAS LAB', @json($labName)],
                ['LOKASI UNIT', @json($labLocation)],
                ['JADWAL & SESI', @json($bookingDateLabel) + '  •  ' + @json($bookingSlotLabel)],
                ['STATUS LAYANAN', 'TERKONFIRMASI / LUNAS (100% VA MANDIRI BLU)'],
            ];

            let y = 790;
            rows.forEach(function (row) {
                ctx.fillStyle = '#64748B';
                ctx.font = '700 15px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.fillText(row[0], 64, y);

                ctx.fillStyle = row[0] === 'STATUS LAYANAN' ? '#047857' : '#0F172A';
                ctx.font = '700 20px "Plus Jakarta Sans", Arial, sans-serif';
                const val = String(row[1]);
                ctx.fillText(val.length > 56 ? val.slice(0, 54) + '...' : val, 260, y);
                y += 46;
            });

            // Footer line
            ctx.fillStyle = '#F8FAFC';
            ctx.fillRect(26, H - 92, W - 52, 66);
            ctx.fillStyle = '#475569';
            ctx.font = '600 15px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.fillText('Tunjukkan QR Pass ini kepada petugas K3 laboratorium 15 menit sebelum sesi dimulai.', 64, H - 52);

            const link = document.createElement('a');
            link.download = 'QR-Pass-' + @json($order->order_code) + '.png';
            link.href = canvas.toDataURL('image/png');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        };

        // Modal management
        const modalMap = {
            invoice: document.getElementById('rl-modal-invoice'),
            va: document.getElementById('rl-modal-va'),
            qr: document.getElementById('rl-modal-qr'),
            bast: document.getElementById('rl-modal-bast'),
            cancel: document.getElementById('rl-modal-cancel'),
        };

        window.rlDetailCloseModals = function () {
            Object.values(modalMap).forEach(function (m) {
                if (!m) return;
                m.classList.add('hidden');
                m.classList.remove('flex');
            });
        };

        window.rlDetailOpenModal = function (key) {
            window.rlDetailCloseModals();
            const target = modalMap[key];
            if (!target) return;
            target.classList.remove('hidden');
            target.classList.add('flex');
        };

        // Isolated 1-page A4 print trigger for Bukti Pengajuan, Invoice (10b.1) & BAST (12a)
        function clearRlPrintModes() {
            document.body.classList.remove('print-mode-bukti', 'print-mode-invoice', 'print-mode-bast');
        }

        window.rlPrintSection = function (mode) {
            const cls = mode === 'bast'
                ? 'print-mode-bast'
                : (mode === 'bukti' ? 'print-mode-bukti' : 'print-mode-invoice');
            clearRlPrintModes();
            document.body.classList.add(cls);

            window.addEventListener('afterprint', clearRlPrintModes, { once: true });
            window.print();
            setTimeout(clearRlPrintModes, 1500);
        };

        window.addEventListener('beforeprint', function () {
            if (document.body.classList.contains('print-mode-bukti')
                || document.body.classList.contains('print-mode-invoice')
                || document.body.classList.contains('print-mode-bast')) {
                return;
            }
            if (modalMap.bast && !modalMap.bast.classList.contains('hidden')) {
                document.body.classList.add('print-mode-bast');
            } else if (modalMap.invoice && !modalMap.invoice.classList.contains('hidden')) {
                document.body.classList.add('print-mode-invoice');
            } else {
                document.body.classList.add('print-mode-bukti');
            }
        });
        window.addEventListener('afterprint', clearRlPrintModes);

        Object.values(modalMap).forEach(function (m) {
            if (!m) return;
            m.addEventListener('click', function (e) {
                if (e.target === m) window.rlDetailCloseModals();
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') window.rlDetailCloseModals();
        });

        // Auto-open modal via ?modal=invoice|va|qr|bast
        const params = new URLSearchParams(window.location.search);
        const requestedModal = params.get('modal');
        if (requestedModal && modalMap[requestedModal]) {
            window.rlDetailOpenModal(requestedModal);
        }
    })();
</script>
@endpush
