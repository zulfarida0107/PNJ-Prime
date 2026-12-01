@extends('mitra.layouts.app')

@section('title', $product->name . ' — Detail Produk Riset B2B')
@section('nav', $product->order_type === 'lab_reservation' ? 'lab' : 'katalog')
@section('search_placeholder', 'Cari produk riset B2B lainnya...')

@php
    $meta = $detailMeta;
    $detail = $richDetail;
    $imageUrl = $product->resolved_image_url;
    $imageExists = $imageUrl !== null;
    $showPrice = (bool) ($product->show_price ?? true);
    $maxQty = $product->order_type === 'pre_order' ? max(20, (int) $product->stock) : max(1, (int) $product->stock);

    // Gabungkan poster & galeri untuk navigasi Lightbox interaktif tanpa broken image
    $lightboxItems = [];
    $posterLightboxIndex = null;
    if (! empty($detail['poster']['url'])) {
        $posterLightboxIndex = count($lightboxItems);
        $lightboxItems[] = [
            'url' => $detail['poster']['url'],
            'title' => $detail['poster']['has_dedicated_poster']
                ? 'Poster Produk & Blueprint — ' . $product->name
                : 'Poster Ringkas — ' . $product->name,
            'caption' => $detail['poster']['caption'],
            'tag' => $detail['poster']['badge'],
        ];
    }

    $galleryStartIndex = count($lightboxItems);
    foreach ($detail['gallery'] as $gItem) {
        $lightboxItems[] = [
            'url' => $gItem['url'],
            'title' => $gItem['title'],
            'caption' => $gItem['caption'],
            'tag' => $gItem['tag'],
        ];
    }

    $primaryCheckoutUrl = match ($product->order_type) {
        'ready_stock' => route('b2b.checkout.ready-stock', ['product' => $product->id, 'qty' => 1]),
        'pre_order' => route('b2b.checkout.pre-order', ['product' => $product->id, 'qty' => 1]),
        default => route('b2b.reservasi.index', ['lab' => $product->id]),
    };

    $primaryBaseUrl = match ($product->order_type) {
        'ready_stock' => route('b2b.checkout.ready-stock', $product->id),
        'pre_order' => route('b2b.checkout.pre-order', $product->id),
        default => route('b2b.reservasi.index', ['lab' => $product->id]),
    };

    $backUrl = $product->order_type === 'lab_reservation'
        ? route('b2b.reservasi.index')
        : route('b2b.katalog');

    $breadcrumbSectionLabel = $product->order_type === 'lab_reservation'
        ? 'SEWA FASILITAS LAB'
        : 'KATALOG RISET B2B';

    $orderTypeBadgeMap = [
        'ready_stock' => ['label' => 'Ready Stock', 'pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500', 'trl' => 'TRL 7'],
        'pre_order' => ['label' => 'Pre-Order', 'pill' => 'bg-sky-50 text-sky-700 border-sky-200', 'dot' => 'bg-sky-500', 'trl' => 'TRL 6'],
        'lab_reservation' => ['label' => 'Reservasi Lab', 'pill' => 'bg-[#E6F4F2] text-[#00877A] border-teal-200', 'dot' => 'bg-[#00877A]', 'trl' => 'TRL 7'],
    ];

    $printSpecs = array_slice($detail['specifications'] ?? [], 0, 6);
    $printFeatures = array_slice($detail['features'] ?? [], 0, 4);
    $printLegalDocs = array_values(array_filter($detail['legal_documents'] ?? [], fn ($d) => ($d['action_type'] ?? '') !== 'print'));
@endphp

@push('styles')
<style>
    .tech-grid-bg {
        background-color: #0F172A;
        background-image:
            linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
        background-size: 20px 20px;
    }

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
            min-height: 0 !important;
            height: auto !important;
            width: 100% !important;
        }

        #b2b-sidebar,
        header,
        footer,
        #b2b-search-status-bar,
        #b2b-logout-modal,
        #b2b-lightbox-modal,
        #b2b-doc-modal,
        .b2b-detail-screen,
        .no-print,
        .print\:hidden {
            display: none !important;
        }

        main {
            display: block !important;
            max-width: 100% !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        #b2b-brochure-print-sheet {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }

        .print-avoid-break {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
    }
</style>
@endpush

@section('content')
{{-- ========================================================================= --}}
{{-- WEB VIEW: 1:1 IDENTIK DENGAN LAYOUT KATALOG PUBLIK + KALKULATOR B2B       --}}
{{-- ========================================================================= --}}
<div class="b2b-detail-screen space-y-5">
    {{-- ===================================================================== --}}
    {{-- BREADCRUMB & TOMBOL KEMBALI KE KATALOG (IDENTIK PUBLIK)               --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex items-center gap-1.5 text-[11px] font-semibold tracking-wider uppercase text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A] transition-colors">BERANDA</a>
            <svg width="12" height="12" class="h-3 w-3 text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 18 6-6-6-6"></path>
            </svg>
            <a href="{{ $backUrl }}" class="hover:text-[#00877A] transition-colors">{{ $breadcrumbSectionLabel }}</a>
            <svg width="12" height="12" class="h-3 w-3 text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 18 6-6-6-6"></path>
            </svg>
            <span class="tabular-nums text-[#00877A] truncate max-w-[220px]">{{ $product->code }}</span>
        </nav>

        <a href="{{ $backUrl }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-[#00877A] hover:text-[#00877A] active:scale-95 transition-all">
            <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"></path>
            </svg>
            <span>Kembali ke Katalog</span>
        </a>
    </div>

    {{-- ===================================================================== --}}
    {{-- 1. VIDEO YOUTUBE FULL-WIDTH PALING ATAS (1:1 SAMA DENGAN PUBLIK)      --}}
    {{-- ===================================================================== --}}
    <section id="section-video-produk"
             class="scroll-mt-24 overflow-hidden rounded-xl border border-slate-200/80 bg-slate-950 shadow-sm">
        {{-- Strip Header Atas Identik dengan /katalog/{id} Publik --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 bg-slate-900 px-4 py-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#00877A] px-2.5 py-0.5 text-[11px] font-bold text-white">
                    <svg width="11" height="11" class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                    <span>Video Demonstrasi Produk</span>
                </span>
                <span class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-slate-100">
                    {{ $detail['hero']['program_badge'] }}
                </span>
                <span class="hidden sm:inline-flex items-center gap-1 text-[11px] font-medium text-teal-300">
                    <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span>{{ $detail['hero']['verified_label'] }}</span>
                </span>
            </div>

            <a href="{{ $product->resolved_watch_video_url }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-md border border-slate-700 bg-slate-800 px-2.5 py-1 text-[11px] font-semibold text-slate-200 hover:border-teal-400 hover:text-teal-300 transition-colors">
                <svg width="12" height="12" class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                    <polyline points="15 3 21 3 21 9"></polyline>
                    <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
                <span>Buka di YouTube</span>
            </a>
        </div>

        {{-- Pemutar YouTube 16:9 Full-Width Proporsional --}}
        <div class="aspect-video w-full max-h-[460px] bg-slate-950">
            <iframe
                src="{{ $product->resolved_embed_video_url }}"
                title="Video Demo {{ $product->name }}"
                class="h-full w-full"
                frameborder="0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen
                loading="eager"></iframe>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 2. KARTU PUTIH UTAMA: INFO PRODUK & TRL (7) + KALKULATOR B2B (5)      --}}
    {{-- ===================================================================== --}}
    <section class="rounded-lg border border-slate-200/80 bg-white p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Kiri (7 Kolom): Identitas Produk, Kuota, Estimasi, TRL & Catatan Kurasi --}}
            <div class="flex flex-col justify-between space-y-4 lg:col-span-7">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $meta['order_pill'] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $meta['order_dot'] }}"></span>
                            <span>{{ $meta['order_label'] }}</span>
                        </span>
                        <span class="tabular-nums rounded-md bg-[#00877A] px-2.5 py-0.5 text-[11px] font-bold text-white">
                            {{ $meta['trl_label'] }}
                        </span>
                        <span class="tabular-nums rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                            Kode: {{ $product->code }}
                        </span>
                        <span class="tabular-nums rounded-md border border-teal-200 bg-teal-50/70 px-2.5 py-0.5 text-[11px] font-semibold text-[#006E63]">
                            {{ $detail['hero']['cert_badge'] }}
                        </span>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#00877A]">
                            {{ $detail['hero']['eyebrow'] }}
                        </p>
                        <h1 class="mt-1 text-xl sm:text-2xl font-extrabold tracking-tight text-[#0F172A] leading-snug">
                            {{ $product->name }}
                        </h1>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-[#0F172A]">
                                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 21h18"></path>
                                    <path d="M5 21V7l8-4v18"></path>
                                    <path d="M19 21V11l-6-4"></path>
                                </svg>
                                <span>Unit Pengelola: {{ $product->unit?->name ?? 'UPA-RTPU PNJ' }}</span>
                            </span>
                            <span class="text-slate-300" aria-hidden="true">&bull;</span>
                            <span>{{ $product->category?->name }} / {{ $product->subCategory?->name }}</span>
                        </div>
                    </div>

                    {{-- Strip Info Compact: Kuota Produksi / Kapasitas & Estimasi Waktu --}}
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 rounded-lg border border-slate-200/80 bg-[#F8FAFC] p-3.5 text-xs">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ $meta['stok_label'] }}</p>
                            <p class="mt-1 tabular-nums font-bold text-emerald-700">{{ $product->stock }} {{ $meta['satuan'] }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Estimasi Waktu</p>
                            <p class="mt-1 tabular-nums font-bold text-[#0F172A]">{{ $meta['estimasi'] }}</p>
                        </div>
                        <div class="col-span-2 sm:col-span-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Skema Transaksi</p>
                            <p class="mt-1 font-bold text-[#00877A]">100% Lunas BLU</p>
                        </div>
                    </div>

                    {{-- Progress Bar Tingkat Kesiapan Teknologi (TRL) --}}
                    <div class="rounded-lg border border-slate-200/80 bg-white p-3.5 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-600">
                                Tingkat Kesiapan Teknologi (<span class="tabular-nums">{{ $meta['trl_label'] }}</span>)
                            </span>
                            <span class="tabular-nums font-bold text-[#00877A]">
                                {{ $meta['readiness_pct'] }}% Siap Hilirisasi
                            </span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-[#00877A]" style="width: {{ $meta['readiness_pct'] }}%;"></div>
                        </div>
                    </div>
                </div>

                {{-- Catatan Kurasi Teknis UPA-RTPU PNJ --}}
                @if ($product->curation_notes)
                    <div class="flex items-start gap-3 rounded-lg border border-[#00877A]/20 bg-[#E6F4F2]/60 p-3.5 text-xs">
                        <svg width="16" height="16" class="mt-0.5 h-4 w-4 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                        <div>
                            <p class="font-bold text-[#006E63]">Catatan Kurasi Teknis UPA-RTPU PNJ</p>
                            <p class="mt-0.5 leading-relaxed text-slate-600">{{ $product->curation_notes }}</p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Kanan (5 Kolom): Panel Kalkulator Komersial & Pajak B2B + CTA --}}
            <div class="lg:col-span-5">
                <div class="flex h-full flex-col justify-between rounded-lg border border-slate-200/80 bg-slate-50 p-5 space-y-4">
                    <div class="space-y-3.5">
                        <div class="border-b border-slate-200/80 pb-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    {{ $meta['price_label'] }}
                                </span>
                                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                                    100% Lunas
                                </span>
                            </div>

                            @if ($showPrice)
                                <div class="mt-2 flex items-baseline gap-1.5">
                                    <span class="tabular-nums text-2xl lg:text-3xl font-bold tracking-tight text-slate-900">
                                        Rp {{ number_format($product->price_b2b, 0, ',', '.') }}
                                    </span>
                                    <span class="text-xs font-semibold text-slate-500">/ {{ $meta['satuan'] }}</span>
                                </div>
                                <p class="mt-1 text-[11px] text-slate-500">
                                    Tarif resmi komersial B2B BLU Politeknik Negeri Jakarta (belum termasuk PPN 11%).
                                </p>
                            @else
                                <div class="mt-2.5 rounded-lg border border-[#00877A]/25 bg-[#E6F4F2]/80 p-3">
                                    <span class="inline-flex items-center rounded-md bg-[#00877A] px-2 py-0.5 text-[10px] font-bold text-white">
                                        Penawaran Resmi BLU
                                    </span>
                                    <p class="mt-1.5 text-sm font-extrabold text-[#0F172A]">
                                        Hubungi UPA-RTPU untuk Penawaran Resmi
                                    </p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-slate-600">
                                        Nominal penawaran ditetapkan resmi oleh Admin UPA-RTPU PNJ sesuai spesifikasi teknis dan kuantitas.
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- Simulasi Jumlah (Qty) --}}
                        <div class="flex items-center justify-between gap-2">
                            <label for="b2b-qty-input" class="text-xs font-bold text-slate-800">
                                Simulasi Jumlah ({{ $meta['satuan'] }})
                            </label>
                            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white">
                                <button type="button" id="b2b-qty-dec"
                                        class="h-8 w-8 text-sm font-bold text-slate-600 transition hover:bg-slate-50 active:scale-95"
                                        aria-label="Kurangi jumlah">&minus;</button>
                                <input type="number" id="b2b-qty-input" value="1" min="1" max="{{ $maxQty }}"
                                       class="tabular-nums h-8 w-12 border-x border-slate-200 text-center text-xs font-bold text-slate-900 outline-none">
                                <button type="button" id="b2b-qty-inc"
                                        class="h-8 w-8 text-sm font-bold text-slate-600 transition hover:bg-slate-50 active:scale-95"
                                        aria-label="Tambah jumlah">+</button>
                            </div>
                        </div>

                        {{-- Panel Kalkulasi Pajak B2B Real-Time --}}
                        @if ($showPrice)
                            <div class="rounded-lg border border-slate-200/80 bg-white p-3 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between text-slate-600">
                                    <span>Subtotal / DPP (<span id="calc-qty-label" class="tabular-nums font-semibold">1</span> {{ $meta['satuan'] }})</span>
                                    <span id="calc-dpp" class="tabular-nums font-semibold text-slate-900">
                                        Rp {{ number_format($taxBreakdown['dpp'], 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-slate-600">
                                    <span>PPN 11% (Faktur Pajak BLU)</span>
                                    <span id="calc-ppn" class="tabular-nums font-semibold text-slate-800">
                                        + Rp {{ number_format($taxBreakdown['ppn_amount'], 0, ',', '.') }}
                                    </span>
                                </div>
                                @if ($isServiceOrLab)
                                    <div class="flex items-center justify-between text-slate-600">
                                        <span>Pemotongan PPh 23 (2%)</span>
                                        <span id="calc-pph23" class="tabular-nums font-semibold text-sky-700">
                                            &minus; Rp {{ number_format($taxBreakdown['pph23_amount'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                @else
                                    <div class="flex items-center justify-between text-slate-500">
                                        <span>PPh Pasal 23 (Barang Fisik)</span>
                                        <span id="calc-pph23" class="tabular-nums font-medium text-slate-400">Rp 0</span>
                                    </div>
                                @endif
                                <div class="flex items-center justify-between text-slate-600">
                                    <span>e-Meterai PERURI</span>
                                    <span class="tabular-nums font-semibold text-slate-800">
                                        + Rp {{ number_format($taxBreakdown['emeterai_amount'], 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between border-t border-slate-200 pt-2">
                                    <span class="font-bold text-slate-900">Total 100% Lunas</span>
                                    <span id="calc-grand-total" class="tabular-nums text-base font-extrabold text-[#00877A]">
                                        Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @else
                            <div class="rounded-lg border border-teal-200/80 bg-[#E6F4F2]/70 p-3 text-[11px] leading-relaxed text-slate-700">
                                Nominal harga untuk <span id="calc-qty-label" class="tabular-nums font-bold text-slate-900">1</span> {{ $meta['satuan'] }}, termasuk DPP, PPN 11%, {{ $isServiceOrLab ? 'PPh 23 (2%), ' : '' }}dan e-Meterai akan ditetapkan resmi pada Invoice BLU.
                            </div>
                        @endif
                    </div>

                    {{-- Tombol CTA B2B & Sekunder (Brosur PDF + Salin Link) --}}
                    <div class="space-y-2.5 pt-1">
                        <a href="{{ $primaryCheckoutUrl }}"
                           id="b2b-proceed-checkout-btn"
                           data-base-url="{{ $primaryBaseUrl }}"
                           data-supports-qty="{{ $product->order_type === 'lab_reservation' ? '0' : '1' }}"
                           class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] px-4 py-3 text-xs font-bold text-white active:scale-95 transition-all">
                            @if ($product->order_type === 'pre_order')
                                <svg width="15" height="15" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                            @else
                                <svg width="15" height="15" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="9" cy="21" r="1"></circle>
                                    <circle cx="20" cy="21" r="1"></circle>
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                </svg>
                            @endif
                            <span>{{ $meta['cta_label'] }}</span>
                        </a>

                        {{-- Baris Tombol Sekunder: Brosur PDF & Salin Link (Identik Publik) --}}
                        <div class="grid grid-cols-2 gap-2.5">
                            <button type="button"
                                    onclick="window.print()"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 hover:border-[#00877A] hover:text-[#00877A] active:scale-95 transition-all">
                                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                <span>Brosur PDF</span>
                            </button>

                            <button type="button"
                                    id="b2b-copy-link-btn"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 hover:border-[#00877A] hover:text-[#00877A] active:scale-95 transition-all">
                                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                                </svg>
                                <span id="b2b-copy-link-label">Salin Link</span>
                            </button>
                        </div>

                        <p class="text-center text-[10.5px] leading-relaxed text-slate-500">
                            Alur: {{ $meta['alur'] }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 3. BLOK 2 KOLOM: POSTER PRODUK & BLUEPRINT + GALERI & HASIL UJI       --}}
    {{-- ===================================================================== --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri (5 Kolom): Poster Produk & Blueprint --}}
        <div class="flex flex-col justify-between rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-5">
            <div>
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0F172A]">
                            Poster Produk &amp; Blueprint
                        </h2>
                    </div>
                    <span class="rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">
                        {{ $detail['poster']['badge'] }}
                    </span>
                </div>

                @if ($detail['poster']['has_dedicated_poster'] && ! empty($detail['poster']['url']))
                    <button type="button"
                            data-lightbox-open="{{ $posterLightboxIndex }}"
                            class="group relative block w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-950 text-left focus:outline-none focus:ring-2 focus:ring-[#00877A]">
                        <img src="{{ $detail['poster']['url'] }}"
                             alt="{{ $detail['poster']['caption'] }}"
                             loading="lazy"
                             class="mx-auto max-h-[410px] w-full object-contain transition-transform duration-300 group-hover:scale-[1.02]">
                        <span class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900/85 px-2.5 py-1.5 text-[11px] font-semibold text-white">
                            <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                <line x1="11" y1="8" x2="11" y2="14"></line>
                                <line x1="8" y1="11" x2="14" y2="11"></line>
                            </svg>
                            <span>Klik untuk Zoom</span>
                        </span>
                    </button>
                @else
                    <button type="button"
                            @if ($posterLightboxIndex !== null) data-lightbox-open="{{ $posterLightboxIndex }}" @endif
                            class="group tech-grid-bg relative flex w-full flex-col justify-between overflow-hidden rounded-lg border border-slate-800 p-4 text-left text-white focus:outline-none focus:ring-2 focus:ring-[#00877A]">
                        <div class="flex items-center justify-between gap-2 text-[10px] font-bold uppercase tracking-wider">
                            <span class="text-teal-300">PNJ PRIME &bull; <span class="tabular-nums">{{ $product->code }}</span></span>
                            <span class="tabular-nums rounded bg-[#00877A] px-2 py-0.5 text-white">{{ $meta['trl_label'] }}</span>
                        </div>

                        <h3 class="mt-2 text-sm font-extrabold leading-snug text-white">
                            {{ $product->name }}
                        </h3>

                        @if (! empty($detail['poster']['url']))
                            <div class="relative mt-3 h-48 w-full overflow-hidden rounded-md border border-white/10 bg-slate-950">
                                <img src="{{ $detail['poster']['url'] }}"
                                     alt="{{ $detail['poster']['caption'] }}"
                                     loading="lazy"
                                     class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-105">
                            </div>
                        @endif

                        <div class="mt-3 grid grid-cols-2 gap-2.5 text-[11px]">
                            <div class="rounded-md border border-white/10 bg-white/5 p-2.5">
                                <p class="text-[10px] text-slate-400">{{ $detail['poster']['metric_1_label'] }}</p>
                                <p class="mt-0.5 tabular-nums font-bold text-white">{{ $detail['poster']['metric_1_value'] }}</p>
                            </div>
                            <div class="rounded-md border border-white/10 bg-white/5 p-2.5">
                                <p class="text-[10px] text-slate-400">{{ $detail['poster']['metric_2_label'] }}</p>
                                <p class="mt-0.5 tabular-nums font-bold text-teal-300">{{ $detail['poster']['metric_2_value'] }}</p>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-white/10 pt-2.5 text-[10px] text-slate-300">
                            <span class="truncate">{{ $product->unit?->name ?? 'UPA-RTPU PNJ' }}</span>
                            <span class="shrink-0 font-semibold text-teal-300 group-hover:underline">Perbesar &rarr;</span>
                        </div>
                    </button>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-2 gap-2.5">
                <button type="button"
                        @if ($posterLightboxIndex !== null) data-lightbox-open="{{ $posterLightboxIndex }}" @endif
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:border-[#00877A] hover:text-[#00877A] active:scale-95 transition-all">
                    <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <polyline points="9 21 3 21 3 15"></polyline>
                        <line x1="21" y1="3" x2="14" y2="10"></line>
                        <line x1="3" y1="21" x2="10" y2="14"></line>
                    </svg>
                    <span>Perbesar Poster</span>
                </button>

                @if (! empty($detail['poster']['download_url']))
                    <a href="{{ $detail['poster']['download_url'] }}"
                       download="{{ $detail['poster']['download_name'] }}"
                       class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#00877A]/30 bg-[#E6F4F2]/70 px-3 py-2 text-xs font-semibold text-[#00877A] hover:bg-[#00877A] hover:text-white active:scale-95 transition-all">
                        <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Unduh Poster</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan (7 Kolom): Galeri Produk & Hasil Uji Komponen --}}
        <div class="flex flex-col justify-between rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-7">
            <div>
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                            <circle cx="12" cy="13" r="4"></circle>
                        </svg>
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0F172A]">
                            Galeri Produk &amp; Hasil Uji Komponen
                        </h2>
                    </div>
                    <span class="tabular-nums text-[11px] font-medium text-slate-500">
                        {{ count($detail['gallery']) }} Dokumentasi &bull; Klik foto untuk memperbesar
                    </span>
                </div>

                @if (count($detail['gallery']) > 0)
                    @php $primaryPhoto = $detail['gallery'][0]; @endphp
                    <div class="space-y-3.5">
                        {{-- Foto Sorotan Utama (Baris Atas) --}}
                        <button type="button"
                                data-lightbox-open="{{ $galleryStartIndex }}"
                                class="group relative block h-60 sm:h-64 w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-900 text-left focus:outline-none focus:ring-2 focus:ring-[#00877A]">
                            <img src="{{ $primaryPhoto['url'] }}"
                                 alt="{{ $primaryPhoto['title'] }}"
                                 loading="lazy"
                                 class="h-full w-full object-cover {{ $primaryPhoto['object_position'] }} transition-transform duration-300 group-hover:scale-105">
                            <div class="absolute inset-x-0 bottom-0 bg-slate-950/75 px-4 py-3 text-white">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <span class="inline-block rounded bg-[#00877A] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                            {{ $primaryPhoto['tag'] }}
                                        </span>
                                        <p class="mt-1 text-xs sm:text-sm font-bold text-white leading-snug">
                                            {{ $primaryPhoto['title'] }}
                                        </p>
                                    </div>
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-white group-hover:bg-[#00877A] transition-colors">
                                        <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="11" cy="11" r="8"></circle>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                            <line x1="11" y1="8" x2="11" y2="14"></line>
                                            <line x1="8" y1="11" x2="14" y2="11"></line>
                                        </svg>
                                    </span>
                                </div>
                            </div>
                        </button>

                        {{-- Grid Foto Pendukung / Hasil Uji (Baris Bawah) --}}
                        @if (count($detail['gallery']) > 1)
                            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                @foreach (array_slice($detail['gallery'], 1) as $idx => $gPhoto)
                                    <button type="button"
                                            data-lightbox-open="{{ $galleryStartIndex + $idx + 1 }}"
                                            class="group relative block h-40 w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-900 text-left focus:outline-none focus:ring-2 focus:ring-[#00877A]">
                                        <img src="{{ $gPhoto['url'] }}"
                                             alt="{{ $gPhoto['title'] }}"
                                             loading="lazy"
                                             class="h-full w-full object-cover {{ $gPhoto['object_position'] }} transition-transform duration-300 group-hover:scale-105">
                                        <div class="absolute inset-x-0 bottom-0 bg-slate-950/75 px-3 py-2.5 text-white">
                                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-teal-300">
                                                {{ $gPhoto['tag'] }}
                                            </span>
                                            <p class="mt-0.5 text-xs font-bold text-white line-clamp-1">
                                                {{ $gPhoto['title'] }}
                                            </p>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="mt-4 flex items-center justify-between rounded-lg border border-slate-200/80 bg-[#F8FAFC] px-3.5 py-2.5 text-[11px] text-slate-600">
                <span>Seluruh dokumentasi foto telah diverifikasi oleh unit pengelola {{ $product->unit?->name ?? 'UPA-RTPU PNJ' }}.</span>
                <span class="shrink-0 font-semibold text-[#00877A]">Dokumentasi Resmi PNJ</span>
            </div>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 4. KEUNGGULAN / FITUR UNGGULAN INOVASI (GRID 4 CARD — IDENTIK PUBLIK) --}}
    {{-- ===================================================================== --}}
    <section class="space-y-3.5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#00877A]">
                    Keunggulan Kompetitif Riset
                </p>
                <h2 class="mt-0.5 text-lg font-extrabold tracking-tight text-[#0F172A]">
                    Fitur Unggulan Inovasi
                </h2>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#00877A]/25 bg-[#E6F4F2] px-3 py-1 text-[11px] font-bold text-[#00877A]">
                <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span>Siap Implementasi B2B</span>
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($detail['features'] as $feature)
                <article class="flex flex-col justify-between rounded-lg border border-slate-200/80 bg-white p-5 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                    <div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                            @switch($feature['icon'])
                                @case('target')
                                    <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <circle cx="12" cy="12" r="6"></circle>
                                        <circle cx="12" cy="12" r="2"></circle>
                                    </svg>
                                    @break
                                @case('activity')
                                    <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                                    </svg>
                                    @break
                                @case('zap')
                                    <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                    </svg>
                                    @break
                                @default
                                    <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                        <polyline points="9 12 11 14 15 10"></polyline>
                                    </svg>
                            @endswitch
                        </span>
                        <h3 class="mt-3.5 text-sm font-bold text-[#0F172A] leading-snug">
                            {{ $feature['title'] }}
                        </h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                            {{ $feature['description'] }}
                        </p>
                    </div>
                    <div class="mt-3.5 border-t border-slate-100 pt-2.5 text-[11px] font-bold text-[#00877A]">
                        {{ $feature['tag'] }}
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 5. BLOK 2 KOLOM: DESKRIPSI LENGKAP (8) + KETUA TIM & LEGALITAS (4)    --}}
    {{-- ===================================================================== --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kiri (8 Kolom): Deskripsi Lengkap Produk & Konteks Industri --}}
        <div class="rounded-lg border border-slate-200/80 bg-white p-5 sm:p-6 lg:col-span-8 space-y-5">
            <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </span>
                <h2 class="text-base font-extrabold text-[#0F172A]">
                    Deskripsi Lengkap Produk &amp; Konteks Industri
                </h2>
            </div>

            <div class="space-y-3 text-sm leading-relaxed text-slate-600">
                <p>{{ $product->description }}</p>
                <p>{{ $detail['industry_context'] }}</p>
            </div>

            {{-- Grid 2x2 Kotak Sorotan Manfaat / Aplikasi --}}
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                @foreach ($detail['highlights'] as $hl)
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-3.5">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-white border border-slate-200 text-[#00877A]">
                                @switch($hl['icon'])
                                    @case('factory')
                                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"></path>
                                        </svg>
                                        @break
                                    @case('heart')
                                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                        </svg>
                                        @break
                                    @case('cog')
                                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="3"></circle>
                                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                        </svg>
                                        @break
                                    @default
                                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                                        </svg>
                                @endswitch
                            </span>
                            <div>
                                <h3 class="text-xs font-bold text-[#0F172A]">{{ $hl['title'] }}</h3>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $hl['description'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Banner Info Teal Lembut (Super Tax Deduction) --}}
            <div class="flex items-start gap-3 rounded-lg border border-teal-200/80 bg-teal-50/70 p-4">
                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-[#00877A] text-white">
                    <svg width="15" height="15" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <polyline points="9 12 11 14 15 10"></polyline>
                    </svg>
                </span>
                <div>
                    <h3 class="text-xs font-extrabold text-[#006E63]">{{ $detail['info_banner']['title'] }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $detail['info_banner']['body'] }}</p>
                </div>
            </div>
        </div>

        {{-- Kanan (4 Kolom): Ketua Tim Riset & Legalitas Dokumen (2 Card Bertumpuk) --}}
        <div class="space-y-5 lg:col-span-4">
            {{-- Card 1: Ketua Tim Riset --}}
            <div class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                        {{ $detail['researcher']['role_label'] }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">
                        <svg width="11" height="11" class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>{{ $detail['researcher']['badge'] }}</span>
                    </span>
                </div>

                <div class="flex items-start gap-3">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-[#0F172A] text-sm font-extrabold text-white">
                        {{ $detail['researcher']['initials'] }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-extrabold text-[#0F172A] leading-snug">
                            {{ $detail['researcher']['name'] }}
                        </h3>
                        <p class="mt-0.5 text-[11px] leading-snug text-slate-500">
                            {{ $detail['researcher']['title'] }}
                        </p>
                        <p class="mt-1.5 inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                            {{ $detail['researcher']['credentials'] }}
                        </p>
                    </div>
                </div>

                <blockquote class="rounded-lg border border-slate-200/80 bg-slate-50 p-3 text-xs italic leading-relaxed text-slate-600">
                    &ldquo;{{ $detail['researcher']['quote'] }}&rdquo;
                </blockquote>

                <div class="space-y-2 border-t border-slate-100 pt-3 text-xs text-slate-600">
                    <div class="flex items-center gap-2">
                        <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <span class="truncate font-medium text-[#0F172A]">{{ $detail['researcher']['email'] }}</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <svg width="14" height="14" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span class="leading-snug">{{ $detail['researcher']['location'] }}</span>
                    </div>
                </div>
            </div>

            {{-- Card 2: Legalitas & Dokumen Riset --}}
            <div class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0F172A]">
                        Legalitas &amp; Dokumen Riset
                    </h3>
                    <svg width="15" height="15" class="h-4 w-4 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>

                <div class="space-y-2.5">
                    @foreach ($detail['legal_documents'] as $doc)
                        @if ($doc['action_type'] === 'print')
                            <button type="button"
                                    onclick="window.print()"
                                    class="flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200/80 bg-slate-50 px-3.5 py-2.5 text-left hover:border-[#00877A] hover:bg-[#E6F4F2]/40 active:scale-[0.99] transition-all">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-white border border-slate-200 text-[#00877A]">
                                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-[#0F172A]">{{ $doc['title'] }}</p>
                                        <p class="truncate text-[11px] text-slate-500">{{ $doc['subtitle'] }}</p>
                                    </div>
                                </div>
                                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                            </button>
                        @else
                            <button type="button"
                                    data-doc-preview
                                    data-doc-title="{{ $doc['title'] }}"
                                    data-doc-number="{{ $doc['doc_number'] }}"
                                    data-doc-issuer="{{ $doc['issuer'] }}"
                                    data-doc-status="{{ $doc['status'] }}"
                                    data-doc-summary="{{ $doc['summary'] }}"
                                    class="flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200/80 bg-slate-50 px-3.5 py-2.5 text-left hover:border-[#00877A] hover:bg-[#E6F4F2]/40 active:scale-[0.99] transition-all">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-white border border-slate-200 text-[#00877A]">
                                        <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                            <polyline points="9 12 11 14 15 10"></polyline>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-[#0F172A]">{{ $doc['title'] }}</p>
                                        <p class="truncate tabular-nums text-[11px] text-slate-500">{{ $doc['subtitle'] }}</p>
                                    </div>
                                </div>
                                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        @endif
                    @endforeach
                </div>

                <div class="rounded-lg border border-[#00877A]/20 bg-[#E6F4F2]/50 p-3 text-[11px] leading-relaxed text-slate-600">
                    Seluruh dokumen legalitas dan sertifikasi terarsip resmi pada sistem UPA-RTPU &amp; LPPM Politeknik Negeri Jakarta.
                </div>
            </div>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 6. SPESIFIKASI TEKNIS LENGKAP (IDENTIK PUBLIK)                        --}}
    {{-- ===================================================================== --}}
    <section class="overflow-hidden rounded-lg border border-slate-200/80 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 sm:px-6">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="8" y1="6" x2="21" y2="6"></line>
                        <line x1="8" y1="12" x2="21" y2="12"></line>
                        <line x1="8" y1="18" x2="21" y2="18"></line>
                        <line x1="3" y1="6" x2="3.01" y2="6"></line>
                        <line x1="3" y1="12" x2="3.01" y2="12"></line>
                        <line x1="3" y1="18" x2="3.01" y2="18"></line>
                    </svg>
                </span>
                <h2 class="text-base font-extrabold text-[#0F172A]">Spesifikasi Teknis Lengkap</h2>
            </div>
            <span class="tabular-nums text-[11px] font-semibold text-slate-500">
                Standar Validasi Laboratorium PNJ &bull; 2026
            </span>
        </div>

        <div class="overflow-x-auto lg:overflow-visible">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-y border-slate-200/80 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th scope="col" class="w-[28%] px-5 py-3 sm:px-6">Parameter Teknis</th>
                        <th scope="col" class="w-[38%] px-4 py-3">Nilai / Spesifikasi</th>
                        <th scope="col" class="w-[34%] px-5 py-3 sm:px-6">Metode / Standar Pengujian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($detail['specifications'] as $spec)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 sm:px-6 font-bold text-[#0F172A] align-top">
                                {{ $spec['parameter'] }}
                            </td>
                            <td class="px-4 py-3.5 tabular-nums font-semibold text-[#00877A] align-top">
                                {{ $spec['value'] }}
                            </td>
                            <td class="px-5 py-3.5 sm:px-6 tabular-nums text-slate-600 align-top">
                                {{ $spec['method'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 7. BOTTOM CTA BANNER & PRODUK TERKAIT (IDENTIK PUBLIK)                --}}
    {{-- ===================================================================== --}}
    <section class="rounded-xl bg-[#00877A] p-6 lg:p-8 text-white">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-bold uppercase tracking-wider text-teal-100">
                    {{ $detail['cta_banner']['eyebrow'] }}
                </p>
                <h2 class="mt-1.5 text-xl sm:text-2xl font-extrabold tracking-tight text-white leading-snug">
                    {{ $detail['cta_banner']['title'] }}
                </h2>
                <p class="mt-2 text-xs sm:text-sm leading-relaxed text-teal-50/95">
                    {{ $detail['cta_banner']['subtitle'] }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ $primaryCheckoutUrl }}"
                   id="b2b-bottom-cta-btn"
                   data-base-url="{{ $primaryBaseUrl }}"
                   data-supports-qty="{{ $product->order_type === 'lab_reservation' ? '0' : '1' }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-5 py-3 text-xs font-bold text-[#00877A] hover:bg-slate-50 active:scale-95 transition-all">
                    <svg width="15" height="15" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span>{{ $meta['cta_label'] }}</span>
                </a>

                <a href="{{ route('b2b.inbox.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-white/35 bg-white/10 hover:bg-white/20 px-5 py-3 text-xs font-semibold text-white active:scale-95 transition-all">
                    <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span>Konsultasi Teknis RTPU</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Produk Riset B2B Terkait Lainnya (3 Kolom) --}}
    @if ($relatedProducts->isNotEmpty())
        <section class="space-y-4 pt-1">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-[#0F172A]">
                    {{ $detail['is_lab'] ? 'Fasilitas Laboratorium Terkait Lainnya' : 'Produk Riset Terkait Lainnya' }}
                </h2>
                <a href="{{ $backUrl }}" class="text-xs font-semibold text-[#00877A] hover:underline">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ($relatedProducts as $rel)
                    @php
                        $relMeta = $orderTypeBadgeMap[$rel->order_type] ?? $orderTypeBadgeMap['ready_stock'];
                        $relShowPrice = (bool) ($rel->show_price ?? true);
                        $relImg = $rel->resolved_image_url;
                        $relUnitSuffix = $rel->order_type === 'lab_reservation' ? 'Sesi' : 'Unit';
                    @endphp
                    <a href="{{ route('b2b.detail', $rel->id) }}"
                       class="group flex flex-col justify-between overflow-hidden rounded-lg border border-slate-200/80 bg-white transition-all duration-300 hover:-translate-y-1 hover:border-[#00877A]/50 hover:shadow-lg">
                        <div>
                            <div class="relative h-40 w-full overflow-hidden border-b border-slate-100 bg-slate-900">
                                @if ($relImg)
                                    <img src="{{ $relImg }}"
                                         alt="{{ $rel->name }}"
                                         loading="lazy"
                                         class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-105">
                                @else
                                    <div class="tech-grid-bg flex h-full w-full items-center justify-center p-4 text-center text-xs font-bold text-white">
                                        {{ $rel->code }}
                                    </div>
                                @endif
                                <span class="absolute top-3 right-3 inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-bold shadow-sm {{ $relMeta['pill'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $relMeta['dot'] }}"></span>
                                    <span>{{ $relMeta['label'] }}</span>
                                </span>
                                <span class="tabular-nums absolute bottom-3 left-3 rounded bg-slate-900/85 px-2 py-0.5 text-[10px] font-bold text-white">
                                    {{ $relMeta['trl'] }}
                                </span>
                            </div>

                            <div class="p-4">
                                <p class="truncate text-[11px] font-semibold text-[#00877A]">
                                    {{ $rel->unit?->name }}
                                </p>
                                <h3 class="mt-1 text-sm font-bold text-[#0F172A] group-hover:text-[#00877A] transition-colors line-clamp-2">
                                    {{ $rel->name }}
                                </h3>
                            </div>
                        </div>

                        <div class="mx-4 mb-4 flex items-center justify-between border-t border-slate-100 pt-3">
                            @if ($relShowPrice)
                                <span class="tabular-nums text-sm font-extrabold text-[#0F172A]">
                                    Rp {{ number_format($rel->price_b2b, 0, ',', '.') }}
                                    <span class="text-[10px] font-medium text-slate-400">/ {{ $relUnitSuffix }}</span>
                                </span>
                            @else
                                <span class="text-xs font-bold text-[#00877A]">
                                    Hubungi UPA-RTPU
                                </span>
                            @endif
                            <span class="shrink-0 text-xs font-bold text-[#00877A]">Lihat Detail &rarr;</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

{{-- ========================================================================= --}}
{{-- TEMPLATE CETAK BROSUR FORMAL TERISOLASI — TEPAT 1 HALAMAN A4              --}}
{{-- ========================================================================= --}}
<article id="b2b-brochure-print-sheet" class="hidden space-y-3 text-slate-900">
    {{-- Kop Resmi Brosur PNJ Prime B2B --}}
    <div class="flex items-start justify-between gap-4 border-b-2 border-[#00877A] pb-2.5 print-avoid-break">
        <div class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                <svg width="18" height="18" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path d="M3 21h18"></path>
                    <path d="M5 21V7l7-4 7 4v14"></path>
                    <path d="M9 21v-6h6v6"></path>
                </svg>
            </span>
            <div>
                <p class="text-[9px] font-bold uppercase tracking-wider text-[#00877A]">
                    PNJ Prime Enterprise B2B &bull; Badan Layanan Umum (BLU) Politeknik Negeri Jakarta
                </p>
                <h1 class="text-sm font-extrabold text-slate-900">
                    BROSUR SPESIFIKASI TEKNIS &amp; TARIF KOMERSIAL B2B
                </h1>
                <p class="text-[9px] text-slate-500">
                    UPA-RTPU Kampus Baru UI, Jl. Prof. Dr. G.A. Siwabessy, Depok 16425 &bull; rtpu@pnj.ac.id
                </p>
            </div>
        </div>
        <div class="shrink-0 rounded-md border border-teal-200 bg-[#E6F4F2] px-2.5 py-1.5 text-right tabular-nums">
            <p class="text-[9px] font-extrabold text-[#006E63]">KODE: {{ $product->code }}</p>
            <p class="text-[9px] font-bold text-slate-700">{{ $meta['trl_label'] }} &bull; {{ $meta['order_label'] }}</p>
            <p class="text-[8.5px] font-semibold text-emerald-700">Skema 100% Lunas BLU</p>
        </div>
    </div>

    {{-- Blok Utama 2 Kolom: Visual & Identitas (Kiri) + Ringkasan Tarif & Pajak B2B (Kanan) --}}
    <div class="grid grid-cols-12 gap-3.5 print-avoid-break">
        <div class="col-span-7 space-y-2">
            <div class="flex gap-3">
                @if ($imageExists)
                    <div class="h-28 w-36 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                        <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="h-full w-full object-cover object-center">
                    </div>
                @endif
                <div class="min-w-0 flex-1 space-y-1">
                    <p class="text-[8.5px] font-bold uppercase tracking-wider text-[#00877A]">
                        {{ $detail['hero']['eyebrow'] }}
                    </p>
                    <h2 class="text-sm font-extrabold leading-snug text-slate-900">
                        {{ $product->name }}
                    </h2>
                    <p class="text-[9.5px] font-semibold text-slate-700">
                        {{ $product->unit?->name ?? 'UPA-RTPU PNJ' }} &bull; {{ $product->category?->name }} / {{ $product->subCategory?->name }}
                    </p>
                    <div class="grid grid-cols-3 gap-1.5 pt-1 text-[9px]">
                        <div class="rounded border border-slate-200 bg-slate-50 px-2 py-1">
                            <p class="text-[8px] uppercase text-slate-400">{{ $meta['stok_label'] }}</p>
                            <p class="tabular-nums font-bold text-emerald-700">{{ $product->stock }} {{ $meta['satuan'] }}</p>
                        </div>
                        <div class="rounded border border-slate-200 bg-slate-50 px-2 py-1">
                            <p class="text-[8px] uppercase text-slate-400">Estimasi</p>
                            <p class="tabular-nums font-bold text-slate-800">{{ $meta['estimasi'] }}</p>
                        </div>
                        <div class="rounded border border-slate-200 bg-slate-50 px-2 py-1">
                            <p class="text-[8px] uppercase text-slate-400">Kesiapan</p>
                            <p class="tabular-nums font-bold text-[#00877A]">{{ $meta['readiness_pct'] }}% ({{ $meta['trl_label'] }})</p>
                        </div>
                    </div>
                </div>
            </div>

            <p class="text-[9.5px] leading-relaxed text-slate-600">
                {{ \Illuminate\Support\Str::limit($product->description . ' ' . $detail['industry_context'], 340) }}
            </p>
        </div>

        {{-- Kotak Tarif Komersial B2B --}}
        <div class="col-span-5 rounded-lg border border-teal-200 bg-slate-50 p-3 space-y-1.5">
            <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                <span class="text-[8.5px] font-bold uppercase tracking-wider text-slate-500">Simulasi Tarif B2B BLU</span>
                <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[8px] font-bold text-emerald-700">100% LUNAS</span>
            </div>

            @if ($showPrice)
                <div class="flex items-baseline justify-between">
                    <span class="text-[9px] text-slate-500">Harga Dasar / {{ $meta['satuan'] }}</span>
                    <span class="tabular-nums text-xs font-extrabold text-slate-900">Rp {{ number_format($product->price_b2b, 0, ',', '.') }}</span>
                </div>
                <div class="space-y-1 border-t border-slate-200/80 pt-1.5 text-[9.5px]">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal DPP (<span id="pr-qty" class="tabular-nums font-semibold">1</span> {{ $meta['satuan'] }})</span>
                        <span id="pr-dpp" class="tabular-nums font-semibold text-slate-900">Rp {{ number_format($taxBreakdown['dpp'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>PPN 11% (Faktur BLU)</span>
                        <span id="pr-ppn" class="tabular-nums font-semibold text-slate-800">+ Rp {{ number_format($taxBreakdown['ppn_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>PPh 23 ({{ $isServiceOrLab ? '2% Jasa/Lab' : 'Barang Fisik' }})</span>
                        <span id="pr-pph23" class="tabular-nums font-semibold {{ $isServiceOrLab ? 'text-sky-700' : 'text-slate-400' }}">
                            {{ $isServiceOrLab ? '− Rp ' . number_format($taxBreakdown['pph23_amount'], 0, ',', '.') : 'Rp 0' }}
                        </span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>e-Meterai PERURI</span>
                        <span class="tabular-nums font-semibold text-slate-800">+ Rp {{ number_format($taxBreakdown['emeterai_amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-300 pt-1.5">
                        <span class="font-extrabold text-slate-900">TOTAL (100% LUNAS)</span>
                        <span id="pr-grand-total" class="tabular-nums text-xs font-extrabold text-[#00877A]">Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}</span>
                    </div>
                </div>
            @else
                <p class="text-[10px] font-bold text-[#006E63]">Penawaran Resmi BLU PNJ</p>
                <p class="text-[9px] leading-relaxed text-slate-600">
                    Tarif komersial ditetapkan resmi oleh Admin UPA-RTPU PNJ berdasarkan spesifikasi, kuantitas, PPN 11%, dan e-Meterai PERURI.
                </p>
            @endif
            <p class="pt-0.5 text-[8.5px] text-slate-500">
                Pembayaran resmi via Mandiri VA BLU / QRIS Kas BLU PNJ &bull; Lengkap BAST &amp; Faktur Pajak.
            </p>
        </div>
    </div>

    {{-- Keunggulan Inovasi (2x2 Padat) --}}
    <div class="print-avoid-break space-y-1.5">
        <p class="text-[9px] font-extrabold uppercase tracking-wider text-[#00877A]">Keunggulan Utama Inovasi</p>
        <div class="grid grid-cols-2 gap-2">
            @foreach ($printFeatures as $pf)
                <div class="rounded-md border border-slate-200 bg-slate-50/70 px-2.5 py-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[10px] font-bold text-slate-900">{{ $pf['title'] }}</h3>
                        <span class="shrink-0 rounded bg-[#E6F4F2] px-1.5 py-0.5 text-[8px] font-bold text-[#007266]">{{ $pf['tag'] }}</span>
                    </div>
                    <p class="mt-0.5 text-[9px] leading-snug text-slate-600">{{ $pf['description'] }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tabel Spesifikasi Teknis Compact --}}
    <div class="print-avoid-break overflow-hidden rounded-md border border-slate-200">
        <div class="flex items-center justify-between bg-[#00877A] px-3 py-1.5 text-white">
            <span class="text-[9.5px] font-bold uppercase tracking-wider">Spesifikasi Teknis Tervalidasi Laboratorium PNJ</span>
            <span class="tabular-nums text-[8.5px] text-teal-100">{{ $detail['hero']['cert_badge'] }}</span>
        </div>
        <table class="w-full border-collapse text-left text-[9.5px]">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-[8.5px] font-bold uppercase text-slate-500">
                    <th class="w-[28%] px-2.5 py-1">Parameter Teknis</th>
                    <th class="w-[38%] px-2.5 py-1">Nilai / Spesifikasi</th>
                    <th class="w-[34%] px-2.5 py-1">Metode / Standar Uji</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($printSpecs as $sp)
                    <tr>
                        <td class="px-2.5 py-1 font-bold text-slate-900">{{ $sp['parameter'] }}</td>
                        <td class="px-2.5 py-1 tabular-nums font-semibold text-[#00877A]">{{ $sp['value'] }}</td>
                        <td class="px-2.5 py-1 tabular-nums text-slate-600">{{ $sp['method'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Footer Brosur 2 Kolom: Ketua Tim Riset & Legalitas + Tautan Video & Kontak --}}
    <div class="grid grid-cols-12 gap-3 border-t border-slate-200 pt-2.5 print-avoid-break text-[9px]">
        <div class="col-span-6 rounded-md border border-slate-200 bg-slate-50 p-2.5 space-y-1">
            <p class="text-[8.5px] font-extrabold uppercase tracking-wider text-[#00877A]">{{ $detail['researcher']['role_label'] }} &amp; Legalitas</p>
            <p class="text-[10px] font-extrabold text-slate-900">{{ $detail['researcher']['name'] }}</p>
            <p class="text-slate-600">{{ $detail['researcher']['title'] }}</p>
            <p class="text-slate-500">{{ $detail['researcher']['email'] }} &bull; {{ $detail['researcher']['location'] }}</p>
            <div class="flex flex-wrap gap-1.5 pt-1">
                @foreach ($printLegalDocs as $ld)
                    <span class="tabular-nums rounded border border-teal-200 bg-white px-1.5 py-0.5 text-[8px] font-bold text-[#006E63]">
                        {{ $ld['doc_number'] }} &bull; Terverifikasi
                    </span>
                @endforeach
            </div>
        </div>

        <div class="col-span-6 rounded-md border border-teal-200 bg-[#E6F4F2]/50 p-2.5 flex flex-col justify-between space-y-1.5">
            <div>
                <p class="text-[8.5px] font-extrabold uppercase tracking-wider text-[#006E63]">Akses Video Demo &amp; Pengadaan B2B</p>
                <p class="mt-0.5 text-slate-700">
                    Tautan Video Demonstrasi:
                    <span class="font-semibold text-[#00877A] break-all">{{ $product->resolved_watch_video_url }}</span>
                </p>
                <p class="mt-1 text-slate-600">
                    Insentif Pajak: Potensi Super Tax Deduction hingga 300% (PP No. 45/2019 &amp; PMK No. 153/2020) untuk kemitraan riset terapan bersama PNJ.
                </p>
            </div>
            <div class="flex items-center justify-between border-t border-teal-200/80 pt-1 text-[8.5px] font-semibold text-slate-600 tabular-nums">
                <span>Dicetak via PNJ Prime B2B</span>
                <span>{{ now()->locale('id')->translatedFormat('d F Y') }}</span>
            </div>
        </div>
    </div>
</article>

{{-- ========================================================================= --}}
{{-- MODAL LIGHTBOX INTERAKTIF (POSTER & GALERI — WEB ONLY)                    --}}
{{-- ========================================================================= --}}
<div id="b2b-lightbox-modal"
     class="print:hidden no-print fixed inset-0 z-50 hidden flex-col items-center justify-center bg-slate-950/90 p-4 backdrop-blur-sm"
     role="dialog"
     aria-modal="true"
     aria-labelledby="b2b-lb-title">
    <div class="flex w-full max-w-5xl flex-col gap-3">
        <div class="flex items-center justify-between gap-3 text-white">
            <div class="flex items-center gap-2.5 min-w-0">
                <span id="b2b-lb-tag" class="rounded bg-[#00877A] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white"></span>
                <span id="b2b-lb-counter" class="tabular-nums text-xs font-semibold text-slate-300"></span>
            </div>
            <button type="button" id="b2b-lb-close"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-white/15 bg-white/10 text-white hover:bg-white/20"
                    aria-label="Tutup pratinjau">
                <svg width="18" height="18" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="relative flex items-center justify-center overflow-hidden rounded-xl border border-white/10 bg-slate-900 p-3">
            <img id="b2b-lb-image" src="" alt="" class="max-h-[70vh] w-auto max-w-full rounded-lg object-contain">
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-white/10 bg-slate-900/90 px-4 py-3 text-white">
            <div class="min-w-0 flex-1">
                <h3 id="b2b-lb-title" class="text-sm font-bold text-white"></h3>
                <p id="b2b-lb-caption" class="mt-0.5 text-xs text-slate-300"></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="b2b-lb-prev"
                        class="inline-flex items-center gap-1 rounded-lg border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/20">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 18-6-6 6-6"/></svg>
                    Sebelumnya
                </button>
                <button type="button" id="b2b-lb-next"
                        class="inline-flex items-center gap-1 rounded-lg bg-[#00877A] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#007266]">
                    Berikutnya
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL PRATINJAU DOKUMEN LEGALITAS & SERTIFIKASI (WEB ONLY)                --}}
{{-- ========================================================================= --}}
<div id="b2b-doc-modal"
     class="print:hidden no-print fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 p-4 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="b2b-doc-title">
    <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
        <div class="h-1 w-full bg-[#00877A]"></div>
        <div class="p-5 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#00877A]">Verifikasi Dokumen PNJ Prime</span>
                    <h3 id="b2b-doc-title" class="mt-0.5 text-sm font-extrabold text-slate-900"></h3>
                </div>
                <button type="button" id="b2b-doc-close" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                    <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <dl class="space-y-2 rounded-lg border border-slate-200/80 bg-slate-50 p-3.5 text-xs">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Nomor Referensi</dt>
                    <dd id="b2b-doc-number" class="tabular-nums font-bold text-slate-900 text-right"></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Penerbit</dt>
                    <dd id="b2b-doc-issuer" class="font-semibold text-slate-800 text-right"></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Status</dt>
                    <dd id="b2b-doc-status" class="font-bold text-[#00877A] text-right"></dd>
                </div>
            </dl>

            <p id="b2b-doc-summary" class="text-xs leading-relaxed text-slate-600"></p>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" id="b2b-doc-print"
                        class="rounded-lg bg-[#00877A] px-3.5 py-2 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-[0.98]">
                    Cetak Brosur PDF
                </button>
                <button type="button" id="b2b-doc-dismiss"
                        class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // 1. Real-time B2B Tax Calculator & Quantity Sync (Web + Brochure Print Sheet)
        const unitPrice = {{ (float) $product->price_b2b }};
        const ppnRate = {{ (float) $taxBreakdown['ppn_rate'] }};
        const pph23Rate = {{ (float) $taxBreakdown['pph23_rate'] }};
        const emeterai = {{ (float) $taxBreakdown['emeterai_amount'] }};
        const maxQty = {{ $maxQty }};

        const qtyInput = document.getElementById('b2b-qty-input');
        const decBtn = document.getElementById('b2b-qty-dec');
        const incBtn = document.getElementById('b2b-qty-inc');
        const qtyLabel = document.getElementById('calc-qty-label');
        const dppEl = document.getElementById('calc-dpp');
        const ppnEl = document.getElementById('calc-ppn');
        const pph23El = document.getElementById('calc-pph23');
        const grandTotalEl = document.getElementById('calc-grand-total');

        const prQtyEl = document.getElementById('pr-qty');
        const prDppEl = document.getElementById('pr-dpp');
        const prPpnEl = document.getElementById('pr-ppn');
        const prPph23El = document.getElementById('pr-pph23');
        const prGrandTotalEl = document.getElementById('pr-grand-total');

        const proceedBtns = [
            document.getElementById('b2b-proceed-checkout-btn'),
            document.getElementById('b2b-bottom-cta-btn'),
        ].filter(Boolean);

        function formatIdr(val) {
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }

        function recalc() {
            if (!qtyInput) return;
            let qty = parseInt(qtyInput.value, 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            if (qty > maxQty) qty = maxQty;
            qtyInput.value = qty;

            const dpp = unitPrice * qty;
            const ppn = Math.round(dpp * ppnRate);
            const pph23 = Math.round(dpp * pph23Rate);
            const grandTotal = dpp + ppn - pph23 + emeterai;

            if (qtyLabel) qtyLabel.textContent = String(qty);
            if (dppEl) dppEl.textContent = formatIdr(dpp);
            if (ppnEl) ppnEl.textContent = '+ ' + formatIdr(ppn);
            if (pph23El && pph23Rate > 0) pph23El.textContent = '− ' + formatIdr(pph23);
            if (grandTotalEl) grandTotalEl.textContent = formatIdr(grandTotal);

            if (prQtyEl) prQtyEl.textContent = String(qty);
            if (prDppEl) prDppEl.textContent = formatIdr(dpp);
            if (prPpnEl) prPpnEl.textContent = '+ ' + formatIdr(ppn);
            if (prPph23El && pph23Rate > 0) prPph23El.textContent = '− ' + formatIdr(pph23);
            if (prGrandTotalEl) prGrandTotalEl.textContent = formatIdr(grandTotal);

            proceedBtns.forEach(function (btn) {
                if (btn.getAttribute('data-supports-qty') === '1') {
                    const baseUrl = btn.getAttribute('data-base-url');
                    if (baseUrl) btn.setAttribute('href', baseUrl + '?qty=' + qty);
                }
            });
        }

        if (decBtn) decBtn.addEventListener('click', function () {
            qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1);
            recalc();
        });
        if (incBtn) incBtn.addEventListener('click', function () {
            qtyInput.value = Math.min(maxQty, (parseInt(qtyInput.value, 10) || 1) + 1);
            recalc();
        });
        if (qtyInput) qtyInput.addEventListener('input', recalc);

        // 2. Copy Product Link
        const copyBtn = document.getElementById('b2b-copy-link-btn');
        const copyLabel = document.getElementById('b2b-copy-link-label');
        let copyTimer = null;

        function markCopied() {
            if (!copyLabel) return;
            copyLabel.textContent = 'Tersalin!';
            if (copyBtn) {
                copyBtn.classList.add('border-[#00877A]', 'text-[#00877A]', 'bg-[#E6F4F2]/60');
            }
            if (copyTimer) clearTimeout(copyTimer);
            copyTimer = setTimeout(function () {
                copyLabel.textContent = 'Salin Link';
                if (copyBtn) {
                    copyBtn.classList.remove('border-[#00877A]', 'text-[#00877A]', 'bg-[#E6F4F2]/60');
                }
            }, 2200);
        }

        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                const url = window.location.href;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(markCopied).catch(markCopied);
                } else {
                    markCopied();
                }
            });
        }

        // 3. Interactive Lightbox (Poster & Gallery)
        const lbItems = @json($lightboxItems);
        const lbModal = document.getElementById('b2b-lightbox-modal');
        const lbImg = document.getElementById('b2b-lb-image');
        const lbTag = document.getElementById('b2b-lb-tag');
        const lbCounter = document.getElementById('b2b-lb-counter');
        const lbTitle = document.getElementById('b2b-lb-title');
        const lbCaption = document.getElementById('b2b-lb-caption');
        const lbPrev = document.getElementById('b2b-lb-prev');
        const lbNext = document.getElementById('b2b-lb-next');
        const lbClose = document.getElementById('b2b-lb-close');
        let lbIndex = 0;

        function renderLightbox(idx) {
            if (!lbItems.length || !lbModal) return;
            lbIndex = (idx + lbItems.length) % lbItems.length;
            const item = lbItems[lbIndex];
            if (lbImg) { lbImg.src = item.url; lbImg.alt = item.title || ''; }
            if (lbTag) lbTag.textContent = item.tag || 'DOKUMENTASI';
            if (lbCounter) lbCounter.textContent = (lbIndex + 1) + ' / ' + lbItems.length;
            if (lbTitle) lbTitle.textContent = item.title || '';
            if (lbCaption) lbCaption.textContent = item.caption || '';
            lbModal.classList.remove('hidden');
            lbModal.classList.add('flex');
        }

        function closeLightbox() {
            if (!lbModal) return;
            lbModal.classList.add('hidden');
            lbModal.classList.remove('flex');
        }

        document.querySelectorAll('[data-lightbox-open]').forEach(function (el) {
            el.addEventListener('click', function () {
                const idx = parseInt(el.getAttribute('data-lightbox-open') || '0', 10);
                renderLightbox(isNaN(idx) ? 0 : idx);
            });
        });

        if (lbPrev) lbPrev.addEventListener('click', function () { renderLightbox(lbIndex - 1); });
        if (lbNext) lbNext.addEventListener('click', function () { renderLightbox(lbIndex + 1); });
        if (lbClose) lbClose.addEventListener('click', closeLightbox);
        if (lbModal) lbModal.addEventListener('click', function (e) { if (e.target === lbModal) closeLightbox(); });

        // 4. Legal Document Verification Modal
        const docModal = document.getElementById('b2b-doc-modal');
        const docTitle = document.getElementById('b2b-doc-title');
        const docNumber = document.getElementById('b2b-doc-number');
        const docIssuer = document.getElementById('b2b-doc-issuer');
        const docStatus = document.getElementById('b2b-doc-status');
        const docSummary = document.getElementById('b2b-doc-summary');
        const docClose = document.getElementById('b2b-doc-close');
        const docDismiss = document.getElementById('b2b-doc-dismiss');
        const docPrint = document.getElementById('b2b-doc-print');

        function closeDocModal() {
            if (!docModal) return;
            docModal.classList.add('hidden');
            docModal.classList.remove('flex');
        }

        document.querySelectorAll('[data-doc-preview]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!docModal) return;
                if (docTitle) docTitle.textContent = btn.getAttribute('data-doc-title') || '';
                if (docNumber) docNumber.textContent = btn.getAttribute('data-doc-number') || '';
                if (docIssuer) docIssuer.textContent = btn.getAttribute('data-doc-issuer') || '';
                if (docStatus) docStatus.textContent = btn.getAttribute('data-doc-status') || '';
                if (docSummary) docSummary.textContent = btn.getAttribute('data-doc-summary') || '';
                docModal.classList.remove('hidden');
                docModal.classList.add('flex');
            });
        });

        if (docClose) docClose.addEventListener('click', closeDocModal);
        if (docDismiss) docDismiss.addEventListener('click', closeDocModal);
        if (docPrint) docPrint.addEventListener('click', function () { closeDocModal(); window.print(); });
        if (docModal) docModal.addEventListener('click', function (e) { if (e.target === docModal) closeDocModal(); });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeLightbox();
                closeDocModal();
            } else if (lbModal && !lbModal.classList.contains('hidden')) {
                if (e.key === 'ArrowLeft') renderLightbox(lbIndex - 1);
                if (e.key === 'ArrowRight') renderLightbox(lbIndex + 1);
            }
        });

        recalc();
    })();
</script>
@endpush
