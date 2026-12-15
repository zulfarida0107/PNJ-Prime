@extends('mitra.layouts.app')

@section('title', 'Checkout Ready Stock B2B — ' . $product->name)
@section('nav', 'katalog')
@section('search_placeholder', 'Cari produk riset B2B lainnya...')

@php
    $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
    $picName = $mitra->name ?: 'Budi Santoso';
    $picPhone = $mitra->phone ?: '081298765432';
    $picEmail = $mitra->email ?: 'budi@inovasiteknologi.co.id';
    $companyAddress = $mitra->address ?: 'Kawasan Industri Jababeka, Cikarang';
    $npwp = $mitra->npwp ?: '0123456789012345';
    $maxStock = max(1, (int) $product->stock);
    $imageUrl = $product->resolved_image_url;
    $imageExists = $imageUrl !== null;

    $orderData = null;
    if ($activeOrder && $activeOrder->invoice) {
        $inv = $activeOrder->invoice;
        $firstOrdItem = $activeOrder->items->first();
        $normalizedMethod = $inv->payment_method === 'qris' ? 'qris' : 'va_mandiri_blu';
        $orderData = [
            'id' => $activeOrder->id,
            'order_code' => $activeOrder->order_code,
            'status' => $activeOrder->status,
            'invoice_number' => $inv->invoice_number,
            'va_number' => $inv->va_number,
            'payment_method' => $normalizedMethod,
            'payment_status' => $inv->payment_status,
            'qris_nmid' => 'ID1026008941201',
            'qris_ref' => 'QRIS-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $activeOrder->id, 4, '0', STR_PAD_LEFT),
            'quantity' => (int) ($firstOrdItem?->quantity ?? $initialQty),
            'dpp' => (float) ($activeFinancials['dpp'] ?? $inv->dpp),
            'shipping_cost' => (float) ($activeFinancials['shipping_cost'] ?? $inv->shipping_cost),
            'ppn_amount' => (float) ($activeFinancials['ppn_amount'] ?? $inv->ppn_amount),
            'pph23_amount' => (float) ($activeFinancials['pph23_amount'] ?? $inv->pph23_amount),
            'emeterai_amount' => (float) ($activeFinancials['emeterai_amount'] ?? $inv->emeterai_amount),
            'grand_total' => (float) ($activeFinancials['grand_total'] ?? $inv->grand_total),
            'due_at_label' => $inv->due_at?->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
            'paid_at_label' => $inv->paid_at ? $inv->paid_at->locale('id')->translatedFormat('d F Y, H:i') . ' WIB' : now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
            'created_at_label' => $activeOrder->created_at?->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
            'shipping_mode' => $activeMeta['shipping_mode'] ?? $initialMode,
            'courier_label' => $activeMeta['courier_label'] ?? 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan',
            'trx_ref' => 'TRX-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $activeOrder->id, 4, '0', STR_PAD_LEFT),
            'pay_url' => route('b2b.pesanan.bayar', $activeOrder->id),
            'detail_url' => route('b2b.pesanan.detail', $activeOrder->id),
        ];
    }

    $initialPaymentMethod = old('payment_method', $orderData['payment_method'] ?? 'va_mandiri_blu');
    $initialPaymentMethod = $initialPaymentMethod === 'qris' ? 'qris' : 'va_mandiri_blu';

    $negoStatus = $shippingNegotiation['approval_status'] ?? 'none';
    $isNegoApproved = $negoStatus === 'approved' && isset($shippingNegotiation['adjusted_shipping']) && $shippingNegotiation['adjusted_shipping'] !== null;
    $isNegoPending = $negoStatus === 'pending';
    $approvedShippingCost = $isNegoApproved ? (float) $shippingNegotiation['adjusted_shipping'] : (float) $defaultAutoShipping;
    $approvedCourierOption = $isNegoApproved ? ($shippingNegotiation['courier_option'] ?? 'kargo_rekanan') : 'kurir_standar';
    $approvedRefCode = $isNegoApproved ? ($shippingNegotiation['ref_code'] ?? '') : '';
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
        #rs-chat-drawer,
        .no-print,
        .print\:hidden {
            display: none !important;
        }

        main {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Isolasi ketat 1 halaman A4: Kuitansi Sah BLU */
        body.printing-receipt .rs-checkout-screen,
        body.printing-receipt #rs-modal-confirm,
        body.printing-receipt #rs-modal-proforma,
        body.printing-receipt #rs-modal-va,
        body.printing-receipt #rs-modal-qris,
        body.printing-receipt #rs-modal-sukses {
            display: none !important;
        }

        body.printing-receipt #rs-modal-kuitansi {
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

        body.printing-receipt #rs-modal-kuitansi .print-sheet {
            max-height: none !important;
            max-width: 100% !important;
            width: 100% !important;
            overflow: visible !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        body.printing-receipt #rs-modal-kuitansi .receipt-body {
            padding: 2mm 0 !important;
            font-size: 11px !important;
            line-height: 1.38 !important;
        }

        /* Isolasi ketat 1 halaman A4: Proforma Invoice */
        body.printing-proforma .rs-checkout-screen,
        body.printing-proforma #rs-modal-confirm,
        body.printing-proforma #rs-modal-va,
        body.printing-proforma #rs-modal-qris,
        body.printing-proforma #rs-modal-sukses,
        body.printing-proforma #rs-modal-kuitansi {
            display: none !important;
        }

        body.printing-proforma #rs-modal-proforma {
            display: block !important;
            position: static !important;
            inset: auto !important;
            background: transparent !important;
            padding: 0 !important;
            backdrop-filter: none !important;
            width: 100% !important;
        }

        body.printing-proforma #rs-modal-proforma .print-sheet {
            max-height: none !important;
            max-width: 100% !important;
            width: 100% !important;
            overflow: visible !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        /* Isolasi ketat 1 halaman A4: Panduan VA */
        body.printing-va .rs-checkout-screen,
        body.printing-va #rs-modal-confirm,
        body.printing-va #rs-modal-proforma,
        body.printing-va #rs-modal-qris,
        body.printing-va #rs-modal-sukses,
        body.printing-va #rs-modal-kuitansi {
            display: none !important;
        }

        body.printing-va #rs-modal-va {
            display: block !important;
            position: static !important;
            inset: auto !important;
            background: transparent !important;
            padding: 0 !important;
            backdrop-filter: none !important;
            width: 100% !important;
        }

        body.printing-va #rs-modal-va .print-sheet {
            max-height: none !important;
            max-width: 100% !important;
            width: 100% !important;
            overflow: visible !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        /* Isolasi ketat 1 halaman A4: QRIS */
        body.printing-qris .rs-checkout-screen,
        body.printing-qris #rs-modal-confirm,
        body.printing-qris #rs-modal-proforma,
        body.printing-qris #rs-modal-va,
        body.printing-qris #rs-modal-sukses,
        body.printing-qris #rs-modal-kuitansi {
            display: none !important;
        }

        body.printing-qris #rs-modal-qris {
            display: block !important;
            position: static !important;
            inset: auto !important;
            background: transparent !important;
            padding: 0 !important;
            backdrop-filter: none !important;
            width: 100% !important;
        }

        body.printing-qris #rs-modal-qris .print-sheet {
            max-height: none !important;
            max-width: 100% !important;
            width: 100% !important;
            overflow: visible !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        .print-avoid-break {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
    }
</style>
@endpush

@section('content')
<div class="rs-checkout-screen space-y-4">
    {{-- ===================================================================== --}}
    {{-- BREADCRUMB & PAGE HEADER                                              --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A]">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <a href="{{ route('b2b.katalog') }}" class="hover:text-[#00877A]">Katalog Riset</a>
                <svg width="12" height="12" class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="font-semibold text-[#00877A]">Checkout Ready Stock</span>
            </nav>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Checkout Pembelian Langsung (Ready Stock)</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Selesaikan pengadaan instrumen siap kirim, perangkat praktikum terstandarisasi, dan modul riset terapan BLU Politeknik Negeri Jakarta dengan penagihan resmi B2B (<strong class="text-slate-700">100% Lunas</strong>).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                Stok Terverifikasi Gudang RTPU PNJ
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Pengiriman Prioritas Industri
            </span>
        </div>
    </div>

    {{-- Banner Penyesuaian Tarif Kargo (Hanya tampil jika Admin RTPU SUDAH ACC resmi) --}}
    <div id="rs-manual-applied-banner" class="{{ $isNegoApproved ? '' : 'hidden' }} flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs">
        <div class="flex items-center gap-2.5">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                <svg width="14" height="14" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/></svg>
            </span>
            <div>
                <p class="font-bold text-emerald-900">
                    <span id="rs-manual-banner-title">
                        {{ $approvedCourierOption === 'ambil_mandiri' ? 'Opsi Ambil Mandiri di Gedung RTPU PNJ (Rp 0) Disetujui Admin RTPU' : 'Penyesuaian Tarif Kargo Disetujui (ACC) Admin RTPU' }}
                    </span>
                    <span id="rs-manual-savings-badge" class="ml-1.5 rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                        {{ $approvedCourierOption === 'ambil_mandiri' ? 'GRATIS ONGKIR (READONLY)' : 'ACC ADMIN RTPU (READONLY)' }}
                    </span>
                </p>
                <p class="text-[11px] text-emerald-800">
                    Nota penyesuaian resmi <strong id="rs-nego-ref-label" class="tabular-nums">{{ $approvedRefCode ?: '#INV-ADJ-ONGKIR' }}</strong>
                    sebesar <strong id="rs-nego-approved-nominal-label" class="tabular-nums">Rp {{ number_format($approvedShippingCost, 0, ',', '.') }}</strong> telah diterapkan secara readonly ke total tagihan checkout B2B.
                </p>
            </div>
        </div>
        <button type="button" id="rs-open-chat-from-banner"
                class="rounded-md border border-emerald-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100 active:scale-95">
            Lihat Detail ACC
        </button>
    </div>

    {{-- Banner Status Menunggu ACC Admin RTPU (Ongkir checkout TIDAK berubah selama belum ACC) --}}
    <div id="rs-pending-nego-banner" class="{{ $isNegoPending ? '' : 'hidden' }} flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs">
        <div class="flex items-center gap-2.5">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-500 text-white">
                <svg width="14" height="14" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
            <div>
                <p class="font-bold text-amber-900">
                    Menunggu ACC Admin RTPU
                    <span class="ml-1.5 rounded bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white">PENDING</span>
                </p>
                <p id="rs-pending-banner-desc" class="text-[11px] text-amber-800">
                    Pengajuan penyesuaian tarif ongkir Anda telah dikirim ke Pusat Pesan Admin RTPU. Selama belum di-ACC, ongkir checkout tetap menggunakan tarif standar.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="rs-btn-check-acc rounded-md bg-amber-600 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-amber-700 disabled:opacity-60 active:scale-95">
                Cek Status ACC
            </button>
            <button type="button" id="rs-open-chat-from-pending"
                    class="rounded-md border border-amber-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-amber-800 transition hover:bg-amber-100 active:scale-95">
                Buka Widget
            </button>
        </div>
    </div>

    {{-- Banner Pesanan Aktif jika sudah tersimpan di DB --}}
    @if ($orderData)
        @php $isOrderQris = ($orderData['payment_method'] ?? 'va_mandiri_blu') === 'qris'; @endphp
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-teal-200 bg-[#E6F4F2] px-4 py-3 text-xs">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                    <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16l3-2 2 2 2-2 2 2 3-2V8z"/><path d="M14 2v6h6"/></svg>
                </span>
                <div>
                    <p class="font-bold text-[#005a50]">
                        Pesanan <span class="tabular-nums">{{ $orderData['order_code'] }}</span> ({{ $orderData['invoice_number'] }}) Tersimpan
                    </p>
                    <p class="text-[11px] text-[#007266]">
                        Status Pembayaran:
                        <strong>
                            {{ $orderData['payment_status'] === 'paid' ? 'LUNAS 100%' : ($isOrderQris ? 'Menunggu Pelunasan QRIS Kas BLU PNJ' : 'Menunggu Pelunasan VA Mandiri BLU') }}
                        </strong>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.rsOpenModal('proforma')"
                        class="rounded-lg border border-[#00877A]/30 bg-white px-3 py-1.5 text-[11px] font-semibold text-[#00877A] transition hover:bg-teal-50 active:scale-95">
                    Pratinjau Proforma
                </button>
                @if ($orderData['payment_status'] !== 'paid')
                    <button type="button" onclick="window.rsOpenModal('{{ $isOrderQris ? 'qris' : 'va' }}')"
                            class="rounded-lg bg-[#00877A] px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#007266] active:scale-95">
                        {{ $isOrderQris ? 'Bayar via QRIS Sekarang' : 'Bayar via VA Sekarang' }}
                    </button>
                @else
                    <button type="button" onclick="window.rsOpenModal('kuitansi')"
                            class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-emerald-700 active:scale-95">
                        Pratinjau Kuitansi Sah
                    </button>
                @endif
                <a href="{{ $orderData['detail_url'] }}"
                   class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                    Lacak Pesanan &rarr;
                </a>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- FORM CHECKOUT 2 KOLOM                                                 --}}
    {{-- ===================================================================== --}}
    <form id="rs-checkout-form" method="POST" action="{{ route('b2b.checkout.ready-stock.store', $product->id) }}">
        @csrf
        <input type="hidden" name="shipping_mode" id="rs-input-shipping-mode" value="{{ $isNegoApproved ? 'manual' : 'otomatis' }}">
        <input type="hidden" name="courier_option" id="rs-input-courier-option" value="{{ $approvedCourierOption }}">
        <input type="hidden" name="shipping_cost" id="rs-input-shipping-cost" value="{{ (int) $approvedShippingCost }}">
        <input type="hidden" name="nego_reference" id="rs-input-nego-reference" value="{{ $approvedRefCode }}">

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- KOLOM KIRI: PRODUK + PENGIRIMAN + 1 KARTU EKSPEDISI AKTIF + KETENTUAN --}}
            <div class="space-y-4 lg:col-span-8">
                {{-- Card 1: Ringkasan Produk Ready Stock --}}
                <section class="rounded-xl border border-slate-200/80 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                                <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Ringkasan Produk Ready Stock</h2>
                                <p class="text-[11px] text-slate-500">Batch Terkini Hasil Riset &amp; Produksi {{ $product->unit?->name ?? 'Unit Workshop BLU PNJ' }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-md border border-teal-200 bg-[#E6F4F2] px-2.5 py-1 text-[11px] font-bold text-[#007266]">
                            <svg width="12" height="12" class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                            Siap Kirim (Dispatch 1–2 Hari)
                        </span>
                    </div>

                    <div class="mt-4 flex flex-col gap-4 sm:flex-row">
                        <div class="relative h-32 w-full shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 sm:w-32">
                            @if ($imageExists)
                                <img src="{{ $imageUrl }}"
                                     alt="{{ $product->name }}"
                                     class="h-full w-full object-cover object-center">
                                <span class="absolute bottom-1.5 right-1.5 rounded bg-slate-900/80 px-1.5 py-0.5 text-[9px] font-bold tracking-wide text-white">
                                    PNJ - LAB
                                </span>
                            @else
                                <div class="flex h-full w-full flex-col items-center justify-center gap-1.5 bg-slate-100 p-3 text-center text-slate-500">
                                    <svg width="24" height="24" class="h-6 w-6 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                                        <circle cx="8.5" cy="8.5" r="1.5"/>
                                        <polyline points="21 15 16 10 5 21"/>
                                    </svg>
                                    <span class="tabular-nums text-[10px] font-bold text-slate-600">{{ $product->code }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1 space-y-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $product->name }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                    <span class="tabular-nums rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">SKU: {{ $product->code }}</span>
                                    <span>Kategori: <strong class="text-slate-700">{{ $product->category?->name }} &bull; {{ $product->subCategory?->name }}</strong></span>
                                </div>
                            </div>

                            <p class="text-xs leading-relaxed text-slate-600">{{ $product->description }}</p>

                            <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-[#00877A]">
                                <span class="inline-flex items-center gap-1">
                                    <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                    1 Tahun Garansi BLU PNJ
                                </span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="inline-flex items-center gap-1">
                                    <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    Modul Panduan &amp; BAST Resmi (PDF)
                                </span>
                            </div>

                            {{-- Quantity & Unit Price --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <label for="rs-qty-input" class="text-xs font-bold text-slate-700">Jumlah Unit:</label>
                                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white">
                                        <button type="button" id="rs-qty-dec" class="h-8 w-8 text-sm font-bold text-slate-600 transition hover:bg-slate-50 active:scale-95">&minus;</button>
                                        <input type="number" id="rs-qty-input" name="quantity" value="{{ old('quantity', $initialQty) }}" min="1" max="{{ $maxStock }}"
                                               class="tabular-nums h-8 w-14 border-x border-slate-200 text-center text-xs font-bold text-slate-900 outline-none">
                                        <button type="button" id="rs-qty-inc" class="h-8 w-8 text-sm font-bold text-slate-600 transition hover:bg-slate-50 active:scale-95">+</button>
                                    </div>
                                    <span class="tabular-nums rounded-md border border-emerald-200/80 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                        Tersedia {{ $product->stock }} Unit di Gudang
                                    </span>
                                </div>

                                <div class="text-right">
                                    <p class="text-[10px] font-medium text-slate-400">Harga Dasar Katalog</p>
                                    <p class="tabular-nums text-sm font-extrabold text-slate-900">
                                        Rp {{ number_format($product->price_b2b, 0, ',', '.') }} <span class="text-[11px] font-normal text-slate-400">/ Unit</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="mb-1 flex items-center justify-between text-[11px]">
                            <label for="rs-notes" class="font-semibold text-slate-700">Catatan Khusus Pengiriman / Penomoran Inventaris Produk (Opsional)</label>
                            <span class="text-slate-400">Maks. 250 karakter</span>
                        </div>
                        <textarea id="rs-notes" name="notes" rows="2" maxlength="250"
                                  placeholder="Contoh: Mohon sertakan label Tagging Inventaris PT ITN pada kemasan peti kayu dan hubungi PIC 1 jam sebelum tiba di gerbang barat."
                                  class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">{{ old('notes') }}</textarea>
                    </div>
                </section>

                {{-- Card 2: Informasi Pengiriman, Kontak Penerima, & 1 Kartu Ekspedisi Default --}}
                <section class="rounded-xl border border-slate-200/80 bg-white p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                                <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Informasi Pengiriman &amp; Kontak Penerima</h2>
                                <p class="text-[11px] text-slate-500">Data penerima sah untuk verifikasi Surat Jalan resmi &amp; Berita Acara Serah Terima (BAST)</p>
                            </div>
                        </div>
                        <span id="rs-mode-status-pill" class="rounded-full border border-teal-200 bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#007266]">
                            {{ $initialMode === 'manual' ? 'Tarif Kargo Manual RTPU' : 'Tarif Otomatis' }}
                        </span>
                    </div>

                    {{-- Toggle Alamat Utama vs Fasilitas Lain --}}
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <button type="button" id="rs-addr-primary-btn"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-[#00877A] bg-[#E6F4F2] px-3 py-1.5 font-semibold text-[#007266] transition active:scale-95">
                            <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                            Alamat Utama Terdaftar
                        </button>
                        <button type="button" id="rs-addr-other-btn"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-600 transition hover:bg-slate-50 active:scale-95">
                            + Gunakan Alamat Fasilitas Lain
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Nama Perusahaan / Entitas Pembeli</label>
                            <input type="text" value="{{ $companyName }}" readonly
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 font-bold text-slate-700 outline-none">
                        </div>
                        <div>
                            <label for="rs-pic-name" class="mb-1 block text-[11px] font-semibold text-slate-600">Nama PIC Penerima Lapangan</label>
                            <input type="text" id="rs-pic-name" name="pic_name" value="{{ old('pic_name', $picName) }}" required
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none transition focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">NPWP Perusahaan (Faktur Pajak)</label>
                            <input type="text" value="{{ $npwp }}" readonly
                                   class="tabular-nums h-9 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 font-medium text-slate-700 outline-none">
                        </div>

                        <div>
                            <label for="rs-pic-phone" class="mb-1 block text-[11px] font-semibold text-slate-600">Nomor Telepon / WhatsApp PIC</label>
                            <input type="text" id="rs-pic-phone" name="pic_phone" value="{{ old('pic_phone', $picPhone) }}" required
                                   class="tabular-nums h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none transition focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                        </div>
                        <div>
                            <label for="rs-pic-email" class="mb-1 block text-[11px] font-semibold text-slate-600">Email Notifikasi Pengiriman &amp; BAST</label>
                            <input type="email" id="rs-pic-email" name="pic_email" value="{{ old('pic_email', $picEmail) }}" required
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none transition focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="rs-shipping-address" class="mb-1 block text-[11px] font-semibold text-slate-600">Alamat Lengkap Pengiriman Pabrik / Plant</label>
                            <textarea id="rs-shipping-address" name="shipping_address" rows="2" required
                                      class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 outline-none transition focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">{{ old('shipping_address', $companyAddress) }}</textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="rs-drop-point" class="mb-1 block text-[11px] font-semibold text-slate-600">Titik Drop Point / Area Bongkar Muat</label>
                            <input type="text" id="rs-drop-point" name="drop_point" value="{{ old('drop_point', 'Gudang Logistik & Workshop R&D Lantai 1 (Loading Dock 03)') }}"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none transition focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                        </div>
                    </div>

                    {{-- ================================================================= --}}
                    {{-- OPSI EKSPEDISI & PENANGANAN KHUSUS PRESISI (1 KARTU AKTIF DEFAULT) --}}
                    {{-- ================================================================= --}}
                    <div class="space-y-2.5 border-t border-slate-100 pt-4">
                        <p class="text-xs font-bold text-slate-900">Opsi Ekspedisi &amp; Penanganan Khusus Presisi</p>

                        <label id="rs-active-shipping-card"
                               class="flex items-start justify-between gap-3 rounded-xl border-2 border-[#00877A] bg-[#E6F4F2]/45 p-3.5 shadow-2xs transition-all">
                            <div class="flex items-start gap-2.5">
                                <input type="radio" name="active_shipping_display" checked readonly
                                       class="mt-1 h-4 w-4 accent-[#00877A]">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span id="rs-ship-card-title" class="text-xs font-bold text-slate-900">Simulasi Tarif Kurir Standar / Ekspedisi Rekanan</span>
                                        <span id="rs-ship-card-badge" class="rounded bg-[#00877A] px-1.5 py-0.5 text-[10px] font-bold text-white">Rekomendasi</span>
                                    </div>
                                    <p id="rs-ship-card-eta" class="mt-0.5 text-[11px] font-medium text-slate-600">
                                        Estimasi Tiba: <strong>2 &ndash; 3 Hari Kerja</strong>
                                    </p>
                                    <p class="mt-1 inline-flex items-start gap-1.5 text-[11px] text-[#007266]">
                                        <svg width="13" height="13" class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                        <span id="rs-ship-card-desc">Sudah termasuk asuransi perlindungan instrumen presisi dan kemasan kargo kayu terstandarisasi.</span>
                                    </p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span id="rs-ship-card-old-price" class="hidden tabular-nums block text-[10px] text-slate-400 line-through"></span>
                                <span id="rs-ship-card-price" class="tabular-nums text-sm font-extrabold text-[#00877A]">
                                    Rp {{ number_format($defaultAutoShipping, 0, ',', '.') }}
                                </span>
                                <span id="rs-ship-card-mode-label" class="block text-[10px] font-semibold text-slate-500">Tarif Otomatis</span>
                            </div>
                        </label>
                    </div>
                </section>

                {{-- Card 3: Ketentuan BAST & Pajak --}}
                <section class="rounded-xl border border-slate-200/80 bg-slate-50/80 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                            <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900">Ketentuan Serah Terima Barang &amp; Penerbitan Dokumen Resmi</h3>
                            <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                                Sesuai Keputusan Direktur PNJ tentang Pengelolaan Kas BLU, seluruh pengadaan menggunakan skema <strong class="text-slate-800">100% Lunas</strong> dan diserahkan lengkap dengan <strong class="text-slate-800">Berita Acara Serah Terima (BAST)</strong>, Surat Jalan Bernomor Seri, Faktur Pajak PPN 11%, {{ $isServiceOrLab ? 'PPh 23 (2%), ' : '' }}<strong class="text-slate-800">e-Meterai Rp 10.000</strong>, serta Kartu Garansi Laboratorium.
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- KOLOM KANAN: STICKY RINGKASAN PEMBAYARAN + PEMICU CHAT ADMIN DI BAWAH BADGE MANDIRI --}}
            <div class="lg:col-span-4">
                <div class="sticky top-20 space-y-3">
                    <section class="rounded-xl border border-slate-200/80 bg-white p-5 space-y-4">
                        <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                                    <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">Rincian Pembayaran</h2>
                                    <p class="text-[11px] text-slate-500">Faktur Resmi Badan Layanan Umum (BLU)</p>
                                </div>
                            </div>
                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 shrink-0">100% Lunas</span>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between text-slate-600">
                                <span>Harga Dasar Katalog (<span id="rs-sum-qty" class="tabular-nums font-semibold">{{ $initialQty }}</span> Unit)</span>
                                <span id="rs-sum-dpp" class="tabular-nums font-bold text-slate-900">
                                    Rp {{ number_format($taxBreakdown['dpp'], 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-2 text-slate-600">
                                <span id="rs-sum-shipping-label" class="leading-snug">Ongkos Kirim (Kurir Standar)</span>
                                <span id="rs-sum-shipping" class="tabular-nums font-bold text-slate-900 shrink-0">
                                    Rp {{ number_format($taxBreakdown['shipping_cost'], 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-slate-600">
                                <span>PPN 11% (Faktur Pajak BLU)</span>
                                <span id="rs-sum-ppn" class="tabular-nums font-semibold text-slate-800">
                                    + Rp {{ number_format($taxBreakdown['ppn_amount'], 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-slate-600">
                                <span>PPh 23 ({{ $isServiceOrLab ? '2% Jasa/Lab' : 'Barang Fisik' }})</span>
                                <span id="rs-sum-pph23" class="tabular-nums font-semibold {{ $isServiceOrLab ? 'text-sky-700' : 'text-slate-400' }}">
                                    {{ $isServiceOrLab ? '− Rp ' . number_format($taxBreakdown['pph23_amount'], 0, ',', '.') : 'Rp 0' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-slate-600">
                                <span>e-Meterai Resmi PERURI</span>
                                <span class="tabular-nums font-semibold text-slate-800">+ Rp 10.000</span>
                            </div>

                            <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                                <div>
                                    <p class="text-[11px] font-bold tracking-wide text-slate-800 uppercase">Total Keseluruhan</p>
                                    <p class="text-[10px] text-slate-400">Termasuk seluruh pajak &amp; dokumen</p>
                                </div>
                                <span id="rs-sum-grand-total" class="tabular-nums text-xl font-extrabold text-[#00877A]">
                                    Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        {{-- Skema & Metode Pembayaran B2B (Dinamis Border & Latar Aktif) --}}
                        <div class="space-y-2 border-t border-slate-100 pt-3">
                            <p class="text-[11px] font-bold tracking-wide text-slate-700 uppercase">Skema &amp; Metode Pembayaran B2B</p>
                            <label data-payment-card="va_mandiri_blu"
                                   class="rs-pay-card flex cursor-pointer items-start gap-2.5 rounded-lg p-3 text-xs transition-all {{ $initialPaymentMethod === 'va_mandiri_blu' ? 'border-2 border-[#00877A] bg-[#E6F4F2]/50 shadow-2xs' : 'border border-slate-200 bg-white hover:bg-slate-50' }}">
                                <input type="radio" name="payment_method" value="va_mandiri_blu" {{ $initialPaymentMethod === 'va_mandiri_blu' ? 'checked' : '' }} class="mt-0.5 h-4 w-4 accent-[#00877A]">
                                <div>
                                    <p class="font-bold text-slate-900">Mandiri Virtual Account (BLU)</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">Pembayaran 100% Lunas (Konfirmasi Otomatis)</p>
                                </div>
                            </label>
                            <label data-payment-card="qris"
                                   class="rs-pay-card flex cursor-pointer items-start gap-2.5 rounded-lg p-3 text-xs transition-all {{ $initialPaymentMethod === 'qris' ? 'border-2 border-[#00877A] bg-[#E6F4F2]/50 shadow-2xs' : 'border border-slate-200 bg-white hover:bg-slate-50' }}">
                                <input type="radio" name="payment_method" value="qris" {{ $initialPaymentMethod === 'qris' ? 'checked' : '' }} class="mt-0.5 h-4 w-4 accent-[#00877A]">
                                <div>
                                    <p class="font-bold text-slate-900">QRIS Kas BLU PNJ</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">Pembayaran instan lintas bank &amp; e-wallet</p>
                                </div>
                            </label>
                        </div>

                        <button type="button" id="rs-btn-open-confirm"
                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#007266] active:scale-[0.98]">
                            <span id="rs-submit-btn-text">Buat Pesanan &rarr;</span>
                        </button>

                        <p class="text-center text-[10px] leading-relaxed text-slate-400">
                            Dengan menekan tombol di atas, perusahaan menyetujui penerbitan Invoice Resmi BLU PNJ (100% Lunas) dan penandatanganan BAST fisik/digital saat serah terima.
                        </p>

                        {{-- Trust Badges + Badge MANDIRI & QRIS --}}
                        <div class="space-y-2 border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                            <div class="flex items-center gap-2">
                                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                <span>Transaksi dilindungi Rekening Resmi BLU PNJ</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/></svg>
                                <span>Terintegrasi Sistem Kas Kementerian Keuangan RI</span>
                            </div>
                            <div class="flex items-center justify-center gap-2 pt-1.5">
                                <span class="rounded border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[10px] font-extrabold tracking-wider text-slate-700">MANDIRI</span>
                                <span class="rounded border border-teal-200 bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-extrabold tracking-wider text-[#007266]">QRIS BLU</span>
                            </div>
                        </div>
                    </section>

                    {{-- Kartu Pemicu Chat Admin Penyesuaian Ongkir (Tepat di Bawah Badge MANDIRI) --}}
                    <section class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                                    <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
                                </span>
                                <div>
                                    <p class="text-xs font-bold text-slate-900">Butuh penyesuaian tarif kargo / ambil mandiri?</p>
                                    <p class="mt-0.5 text-[11px] leading-snug text-slate-500">Ajukan usulan ke Admin RTPU; ongkir berubah setelah mendapat ACC resmi.</p>
                                </div>
                            </div>
                            <button type="button" id="rs-open-chat-card-btn"
                                    class="shrink-0 rounded-lg border border-[#00877A]/30 bg-[#E6F4F2] px-3 py-1.5 text-[11px] font-bold text-[#00877A] transition hover:bg-[#00877A] hover:text-white active:scale-95">
                                Chat Admin
                            </button>
                        </div>

                        {{-- Status ACC Ringkas di Kartu Checkout --}}
                        <div id="rs-card-status-pending" class="{{ $isNegoPending ? '' : 'hidden' }} flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px]">
                            <span class="font-bold text-amber-800">Menunggu ACC Admin RTPU</span>
                            <button type="button" class="rs-btn-check-acc rounded bg-amber-600 px-2.5 py-1 text-[10.5px] font-bold text-white hover:bg-amber-700 disabled:opacity-60 active:scale-95">
                                Cek Status ACC
                            </button>
                        </div>

                        <div id="rs-card-status-approved" class="{{ $isNegoApproved ? '' : 'hidden' }} flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px]">
                            <span class="font-bold text-emerald-800 tabular-nums">
                                ACC Admin: <span id="rs-card-approved-amount">Rp {{ number_format($approvedShippingCost, 0, ',', '.') }}</span> (Readonly)
                            </span>
                            <button type="button" class="rs-btn-check-acc rounded border border-emerald-300 bg-white px-2 py-0.5 text-[10px] font-bold text-emerald-700 hover:bg-emerald-100 disabled:opacity-60">
                                Cek Ulang
                            </button>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 1: KONFIRMASI PEMESANAN LANGSUNG (READY STOCK)                      --}}
{{-- ========================================================================= --}}
<div id="rs-modal-confirm" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px] no-print" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-xl border border-slate-200/80 bg-white p-5 shadow-xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                    <svg width="18" height="18" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Konfirmasi Pemesanan Langsung (Ready Stock)</h3>
                    <p class="text-[11px] text-slate-500">Periksa rincian pemesanan B2B sebelum diteruskan ke sistem gudang BLU PNJ.</p>
                </div>
            </div>
            <button type="button" onclick="window.rsCloseAllModals()" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>

        <div class="mt-4 space-y-3 text-xs">
            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="tabular-nums rounded bg-[#E6F4F2] px-1.5 py-0.5 text-[10px] font-bold text-[#00877A]">SKU: {{ $product->code }}</span>
                        <p class="mt-1 font-bold text-slate-900">{{ $product->name }}</p>
                        <p class="text-[11px] text-slate-500">Kuantitas: <strong id="mc-qty" class="tabular-nums text-slate-800">{{ $initialQty }} Unit</strong> (Ready Stock Gudang RTPU)</p>
                    </div>
                    <span id="mc-dpp" class="tabular-nums font-bold text-slate-900">Rp {{ number_format($taxBreakdown['dpp'], 0, ',', '.') }}</span>
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-slate-200/80 pt-2.5 text-[11px]">
                    <div>
                        <p class="text-slate-400">Entitas Pembeli:</p>
                        <p class="font-bold text-slate-800">{{ $companyName }}</p>
                        <p class="text-slate-500">PIC: <span id="mc-pic">{{ $picName }}</span></p>
                    </div>
                    <div>
                        <p class="text-slate-400">Metode &amp; Pengiriman:</p>
                        <p id="mc-payment-method" class="font-bold text-[#00877A]">
                            {{ $initialPaymentMethod === 'qris' ? 'QRIS Kas BLU PNJ (100% Lunas)' : 'Mandiri Virtual Account (100% Lunas)' }}
                        </p>
                        <p id="mc-courier" class="text-slate-500">Simulasi Tarif Kurir Standar / Ekspedisi Rekanan</p>
                    </div>
                </div>

                <div class="border-t border-slate-200/80 pt-2 text-[11px]">
                    <p class="text-slate-400">Alamat Tujuan &amp; Drop Point:</p>
                    <p id="mc-address" class="font-medium text-slate-700">{{ $companyAddress }}</p>
                </div>
            </div>

            <div class="flex items-center justify-between rounded-lg border border-teal-200 bg-[#E6F4F2] px-3.5 py-2.5">
                <div>
                    <p class="font-bold text-slate-900">Total Nilai Tagihan Resmi</p>
                    <p class="text-[10px] text-[#007266]">Termasuk PPN 11%, e-Meterai &amp; ongkos kirim</p>
                </div>
                <span id="mc-grand-total" class="tabular-nums text-base font-extrabold text-[#00877A]">
                    Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}
                </span>
            </div>

            <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 bg-white p-2.5 text-[11px] text-slate-600">
                <input type="checkbox" id="rs-confirm-checkbox" checked class="mt-0.5 h-3.5 w-3.5 accent-[#00877A]">
                <span>Saya mengonfirmasi bahwa data pemesanan, penerima BAST, dan Purchase Order (PO) institusi telah sesuai dengan tata kelola BLU Politeknik Negeri Jakarta.</span>
            </label>
        </div>

        <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-3.5">
            <button type="button" onclick="window.rsCloseAllModals()"
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 active:scale-95">
                Periksa Kembali
            </button>
            <button type="button" id="rs-btn-submit-order"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-1.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                <span id="rs-submit-confirm-label">Ya, Konfirmasi &amp; Buat Pesanan</span>
            </button>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 2: PROFORMA INVOICE RESMI B2B                                       --}}
{{-- ========================================================================= --}}
<div id="rs-modal-proforma" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="print-sheet max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200/80 bg-white shadow-xl">
        <div class="flex items-center justify-between bg-[#00877A] px-5 py-3 text-white">
            <div class="flex items-center gap-2 text-xs">
                <svg width="16" height="16" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                <div>
                    <p class="font-bold tracking-wide uppercase">Dokumen Resmi Tata Kelola Keuangan BLU Politeknik Negeri Jakarta</p>
                    <p class="text-[10px] text-teal-100">Faktur Tagihan Proforma B2B &bull; Terdaftar pada SIM-Keuangan PNBP Kemenkeu RI</p>
                </div>
            </div>
            <button type="button" onclick="window.rsCloseAllModals()" class="no-print rounded p-1 text-white/80 hover:bg-white/10 hover:text-white">&times;</button>
        </div>

        <div class="p-5 space-y-4 text-xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-teal-200 bg-[#E6F4F2] text-[#00877A]">
                        <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/></svg>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-extrabold text-slate-900">POLITEKNIK NEGERI JAKARTA</h4>
                            <span class="rounded bg-teal-50 px-1.5 py-0.5 text-[10px] font-bold text-[#00877A]">SATKER BLU</span>
                        </div>
                        <p class="font-semibold text-[#00877A]">Unit Pelaksana Teknis Layanan RTPU &amp; Inkubasi Bisnis</p>
                        <p class="text-[11px] text-slate-500">Jl. Prof. Dr. G.A. Siwabessy, Kampus UI Depok 16425 &bull; NPWP BLU: 00.123.456.7-412.000</p>
                    </div>
                </div>

                <div class="text-right">
                    <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span id="pf-status-text">MENUNGGU PEMBAYARAN</span>
                    </span>
                    <p class="mt-1 text-[10px] font-semibold text-slate-400 uppercase">Nomor Proforma Invoice</p>
                    <p id="pf-invoice-no" class="tabular-nums text-base font-extrabold text-slate-900">{{ $orderData['invoice_number'] ?? '-' }}</p>
                    <p class="text-[11px] font-semibold text-rose-600">Jatuh Tempo: <span id="pf-due-at">{{ $orderData['due_at_label'] ?? '-' }}</span></p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Ditagihkan Kepada (Billed To)</p>
                    <p class="mt-1 font-bold text-slate-900">{{ $companyName }}</p>
                    <p class="text-[11px] text-slate-600">PIC: <span id="pf-pic">{{ $picName }}</span></p>
                    <p id="pf-address" class="mt-0.5 text-[11px] text-slate-500">{{ $companyAddress }}</p>
                </div>
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 space-y-1">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Referensi Pengadaan &amp; Pembayaran</p>
                    <div class="flex justify-between text-[11px]">
                        <span class="text-slate-500">Kode Pesanan / PO:</span>
                        <span id="pf-order-code" class="tabular-nums font-bold text-slate-800">{{ $orderData['order_code'] ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between text-[11px]">
                        <span class="text-slate-500">Kanal Pembayaran:</span>
                        <span id="pf-payment-method" class="font-bold text-[#00877A]">
                            {{ ($orderData['payment_method'] ?? $initialPaymentMethod) === 'qris' ? 'QRIS Kas BLU PNJ' : 'Mandiri Virtual Account (BLU)' }}
                        </span>
                    </div>
                    <div class="flex justify-between text-[11px] gap-2">
                        <span class="text-slate-500 shrink-0">Skema Distribusi:</span>
                        <span id="pf-courier" class="font-semibold text-slate-800 text-right">{{ $orderData['courier_label'] ?? 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan' }}</span>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-slate-200/80">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-3 py-2 text-left">No</th>
                            <th class="px-3 py-2 text-left">Deskripsi Barang &amp; Layanan</th>
                            <th class="px-3 py-2 text-center">Qty</th>
                            <th class="px-3 py-2 text-right">Harga Satuan</th>
                            <th class="px-3 py-2 text-right">Total Biaya</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="tabular-nums px-3 py-2.5 text-slate-500">01</td>
                            <td class="px-3 py-2.5">
                                <p class="font-bold text-slate-900">{{ $product->name }}</p>
                                <p class="text-[10px] text-slate-500">SKU: {{ $product->code }} &bull; Garansi BLU PNJ &amp; BAST</p>
                            </td>
                            <td id="pf-item-qty" class="tabular-nums px-3 py-2.5 text-center font-semibold">{{ $orderData['quantity'] ?? $initialQty }} Unit</td>
                            <td class="tabular-nums px-3 py-2.5 text-right">Rp {{ number_format($product->price_b2b, 0, ',', '.') }}</td>
                            <td id="pf-item-dpp" class="tabular-nums px-3 py-2.5 text-right font-bold text-slate-900">
                                Rp {{ number_format($orderData['dpp'] ?? $taxBreakdown['dpp'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="tabular-nums px-3 py-2.5 text-slate-500">02</td>
                            <td class="px-3 py-2.5">
                                <p id="pf-ship-name" class="font-bold text-slate-900">{{ $orderData['courier_label'] ?? 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan' }}</p>
                                <p class="text-[10px] text-slate-500">Pengemasan Kargo Presisi &amp; Asuransi Pengiriman</p>
                            </td>
                            <td class="px-3 py-2.5 text-center font-semibold">1 Paket</td>
                            <td id="pf-ship-unit" class="tabular-nums px-3 py-2.5 text-right">
                                Rp {{ number_format($orderData['shipping_cost'] ?? $taxBreakdown['shipping_cost'], 0, ',', '.') }}
                            </td>
                            <td id="pf-ship-total" class="tabular-nums px-3 py-2.5 text-right font-bold text-slate-900">
                                Rp {{ number_format($orderData['shipping_cost'] ?? $taxBreakdown['shipping_cost'], 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-lg border border-teal-200/70 bg-[#E6F4F2]/60 p-3 text-[11px] text-[#005a50]">
                    <p class="font-bold">Ketentuan Dokumen Penagihan Sah BLU PNJ</p>
                    <p id="pf-payment-note" class="mt-1 leading-relaxed">
                        Faktur ini merupakan dokumen penagihan sah berbasis Tarif Komersial BLU PNJ (100% Lunas). Pembayaran disetorkan melalui kanal resmi instansi (Virtual Account Mandiri BLU / QRIS Kas BLU PNJ) untuk penerbitan BAST elektronik &amp; faktur pajak.
                    </p>
                </div>

                <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-3 space-y-1.5 text-[11px]">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Dasar Pengenaan Pajak (DPP + Ongkir)</span>
                        <span id="pf-dpp-net" class="tabular-nums font-bold text-slate-800">
                            Rp {{ number_format(($orderData['dpp'] ?? $taxBreakdown['dpp']) + ($orderData['shipping_cost'] ?? $taxBreakdown['shipping_cost']), 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">PPN 11% (Faktur Satker BLU)</span>
                        <span id="pf-ppn" class="tabular-nums font-semibold">
                            Rp {{ number_format($orderData['ppn_amount'] ?? $taxBreakdown['ppn_amount'], 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">PPh 23</span>
                        <span id="pf-pph23" class="tabular-nums font-semibold">
                            Rp {{ number_format($orderData['pph23_amount'] ?? $taxBreakdown['pph23_amount'], 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">e-Meterai PERURI</span>
                        <span class="tabular-nums font-semibold">Rp 10.000</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 pt-2">
                        <span class="font-bold text-slate-900">TOTAL TAGIHAN RESMI</span>
                        <span id="pf-grand-total" class="tabular-nums text-base font-extrabold text-[#00877A]">
                            Rp {{ number_format($orderData['grand_total'] ?? $taxBreakdown['grand_total'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 no-print">
                <button type="button" onclick="window.rsPrintDocument('proforma')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Unduh / Cetak Proforma (PDF)
                </button>
                <button type="button" id="pf-proceed-pay-btn"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                    <span id="pf-proceed-pay-label">
                        {{ ($orderData['payment_method'] ?? $initialPaymentMethod) === 'qris' ? 'Lanjut ke Pembayaran QRIS →' : 'Lanjut ke Pembayaran Virtual Account (VA) →' }}
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 3A: PEMBAYARAN VIRTUAL ACCOUNT MANDIRI BLU                          --}}
{{-- ========================================================================= --}}
<div id="rs-modal-va" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="print-sheet max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-xl border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">ESCROW BLU PNJ</span>
                    <span class="text-[11px] font-medium text-slate-400">&bull; Protokol Keuangan Resmi</span>
                </div>
                <h3 class="mt-1 text-base font-extrabold text-slate-900">Selesaikan Pembayaran Anda</h3>
                <p class="text-[11px] text-slate-500">No. Tagihan: <strong id="va-invoice-no" class="tabular-nums text-slate-800">{{ $orderData['invoice_number'] ?? '-' }}</strong> &bull; Pelunasan 100% Ready Stock</p>
            </div>
            <button type="button" onclick="window.rsCloseAllModals()" class="no-print rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>

        <div class="flex items-center justify-between rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs">
            <div>
                <p class="font-bold text-amber-900">Selesaikan pembayaran sebelum</p>
                <p id="va-due-at" class="text-[11px] text-amber-700">Jatuh tempo: {{ $orderData['due_at_label'] ?? '-' }}</p>
            </div>
            <span id="rs-va-countdown" class="tabular-nums rounded-md border border-amber-300 bg-white px-2.5 py-1 text-xs font-extrabold text-amber-700">23:59:45</span>
        </div>

        <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-4 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-12 items-center justify-center rounded bg-[#003d79] text-[10px] font-extrabold text-white">mandiri</span>
                    <div>
                        <p class="text-xs font-bold text-slate-900">Bank Mandiri</p>
                        <p class="text-[10px] text-slate-500">Mandiri Virtual Account (Escrow BLU PNJ)</p>
                    </div>
                </div>
                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Verifikasi Otomatis</span>
            </div>

            <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Nomor Virtual Account</p>
                    <p id="va-number-display" class="tabular-nums text-lg font-extrabold tracking-wide text-slate-900">{{ $orderData['va_number'] ?? '8941202600000001' }}</p>
                </div>
                <button type="button" id="rs-copy-va-btn"
                        class="no-print inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 active:scale-95">
                    Salin
                </button>
            </div>

            <p class="flex items-center gap-1.5 text-[11px] text-emerald-700">
                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                Sistem mendeteksi transaksi secara real-time. Tidak perlu mengunggah bukti transfer manual.
            </p>
        </div>

        <div class="flex items-center justify-between rounded-lg border border-teal-200 bg-[#E6F4F2] px-4 py-3">
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase">Total Tagihan</p>
                <p class="text-[11px] font-semibold text-[#007266]">Pelunasan 100% Pengadaan Siap Kirim</p>
            </div>
            <span id="va-grand-total" class="tabular-nums text-lg font-extrabold text-[#00877A]">
                Rp {{ number_format($orderData['grand_total'] ?? $taxBreakdown['grand_total'], 0, ',', '.') }}
            </span>
        </div>

        <div class="space-y-1.5 text-xs">
            <p class="font-bold text-slate-800">Petunjuk &amp; Instruksi Pembayaran</p>
            <details open class="rounded-lg border border-slate-200 bg-white p-3">
                <summary class="cursor-pointer font-bold text-slate-800">Livin' by Mandiri (m-Banking) <span class="ml-1 rounded bg-[#E6F4F2] px-1.5 py-0.5 text-[10px] text-[#00877A]">Direkomendasikan</span></summary>
                <ol class="mt-2 list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                    <li>Buka aplikasi <strong>Livin' by Mandiri</strong> dan pilih menu <strong>Bayar &rarr; Multipayment</strong>.</li>
                    <li>Cari penyedia jasa <strong>PNJ BLU (Kode 89412)</strong> dan masukkan nomor VA di atas.</li>
                    <li>Pastikan penerima atas nama <strong>BLU POLITEKNIK NEGERI JAKARTA</strong> sesuai nominal total tagihan, lalu konfirmasi PIN.</li>
                </ol>
            </details>
            <details class="rounded-lg border border-slate-200 bg-white p-3">
                <summary class="cursor-pointer font-semibold text-slate-700">Mandiri ATM / Kopra Corporate Banking</summary>
                <p class="mt-1.5 text-[11px] text-slate-600">Pilih menu Transfer / Pembayaran Virtual Account BLU Kemenkeu dan masukkan nomor VA serta nominal 100% Lunas.</p>
            </details>
        </div>

        <div class="no-print grid grid-cols-1 gap-2 sm:grid-cols-2 pt-1">
            <button type="button" id="rs-btn-verify-payment"
                    class="flex items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                <span id="rs-verify-btn-label">Cek Status Pembayaran</span>
            </button>
            <button type="button" onclick="window.rsPrintDocument('va')"
                    class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                Unduh Panduan (PDF)
            </button>
        </div>
        <div class="no-print text-center">
            <a id="va-pay-later-link" href="{{ $orderData['detail_url'] ?? route('b2b.pesanan.index') }}" class="text-[11px] font-semibold text-slate-500 hover:text-[#00877A] hover:underline">
                Nanti Saja / Bayar Lewat Daftar Tagihan
            </a>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 3B: PEMBAYARAN QRIS KAS BLU PNJ (SVG BARCODE + UNDUH PNG + VERIFY)  --}}
{{-- ========================================================================= --}}
<div id="rs-modal-qris" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true" aria-labelledby="rs-qris-modal-title">
    <div class="print-sheet max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-xl border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">QRIS KAS BLU PNJ</span>
                    <span class="text-[11px] font-medium text-slate-400">&bull; Standar Pembayaran Nasional</span>
                </div>
                <h3 id="rs-qris-modal-title" class="mt-1 text-base font-extrabold text-slate-900">Pembayaran QRIS Kas BLU PNJ</h3>
                <p class="text-[11px] text-slate-500">No. Tagihan: <strong id="qris-invoice-no" class="tabular-nums text-slate-800">{{ $orderData['invoice_number'] ?? '-' }}</strong> &bull; Pelunasan 100% Ready Stock</p>
            </div>
            <button type="button" onclick="window.rsCloseAllModals()" class="no-print rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>

        {{-- Timer Batas Waktu --}}
        <div class="flex items-center justify-between rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs">
            <div>
                <p class="font-bold text-amber-900">Selesaikan pemindaian QRIS sebelum</p>
                <p id="qris-due-at" class="text-[11px] text-amber-700">Jatuh tempo: {{ $orderData['due_at_label'] ?? '-' }}</p>
            </div>
            <span id="rs-qris-countdown" class="tabular-nums rounded-md border border-amber-300 bg-white px-2.5 py-1 text-xs font-extrabold text-amber-700">23:59:45</span>
        </div>

        {{-- Kartu Barcode QRIS Resmi --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded bg-slate-900 px-2 py-1 text-[11px] font-extrabold tracking-widest text-white">QRIS</span>
                    <div class="leading-tight">
                        <p class="text-xs font-extrabold text-slate-900">QRIS &mdash; Kas BLU Politeknik Negeri Jakarta</p>
                        <p class="tabular-nums text-[10px] font-semibold text-slate-500">NMID: <span id="qris-nmid-display">{{ $orderData['qris_nmid'] ?? 'ID1026008941201' }}</span></p>
                    </div>
                </div>
                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Instan</span>
            </div>

            {{-- SVG QR Code Tajam & Jelas --}}
            <div class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                <svg id="rs-qris-svg"
                     width="220"
                     height="220"
                     viewBox="0 0 220 220"
                     xmlns="http://www.w3.org/2000/svg"
                     class="h-[220px] w-[220px] rounded-md border border-slate-100 bg-white"
                     role="img"
                     aria-label="Kode QRIS Resmi Kas BLU Politeknik Negeri Jakarta">
                    <rect width="220" height="220" fill="#ffffff"/>
                </svg>

                <div class="mt-3 w-full space-y-1 border-t border-slate-100 pt-2.5 text-center">
                    <p class="text-[11px] font-extrabold tracking-wide text-slate-900">BLU POLITEKNIK NEGERI JAKARTA</p>
                    <p class="tabular-nums text-[10.5px] font-semibold text-slate-500">
                        Ref. Transaksi: <span id="qris-ref-display" class="text-[#00877A]">{{ $orderData['qris_ref'] ?? 'QRIS-PNJ-' . now()->format('Ymd') . '-0001' }}</span>
                    </p>
                </div>
            </div>

            <p class="flex items-center justify-center gap-1.5 text-[11px] font-medium text-emerald-700">
                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                Nominal tagihan otomatis terkunci pada QRIS Dinamis BLU PNJ.
            </p>
        </div>

        {{-- Total Tagihan Rupiah --}}
        <div class="flex items-center justify-between rounded-lg border border-teal-200 bg-[#E6F4F2] px-4 py-3">
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase">Total Tagihan QRIS</p>
                <p class="text-[11px] font-semibold text-[#007266]">Pelunasan 100% Pengadaan Ready Stock</p>
            </div>
            <span id="qris-grand-total" class="tabular-nums text-lg font-extrabold text-[#00877A]">
                Rp {{ number_format($orderData['grand_total'] ?? $taxBreakdown['grand_total'], 0, ',', '.') }}
            </span>
        </div>

        {{-- Panduan Scan via m-Banking / e-Wallet --}}
        <div class="space-y-1.5 text-xs">
            <p class="font-bold text-slate-800">Panduan Pemindaian via m-Banking / e-Wallet</p>
            <details open class="rounded-lg border border-slate-200 bg-white p-3">
                <summary class="cursor-pointer font-bold text-slate-800">
                    Scan dari Aplikasi Bank &amp; Dompet Digital
                    <span class="ml-1 rounded bg-[#E6F4F2] px-1.5 py-0.5 text-[10px] text-[#00877A]">Semua Bank &amp; e-Wallet</span>
                </summary>
                <ol class="mt-2 list-decimal pl-4 space-y-1 text-[11px] text-slate-600">
                    <li>Buka aplikasi <strong>m-Banking</strong> (Livin' by Mandiri, BCA Mobile, BRImo, BNI Mobile) atau <strong>e-Wallet</strong> (GoPay, OVO, Dana, ShopeePay, LinkAja).</li>
                    <li>Pilih menu <strong>Scan QR / QRIS</strong>, lalu arahkan kamera ke kode QR di atas atau unggah gambar hasil tombol <strong>Unduh QRIS (.PNG)</strong>.</li>
                    <li>Pastikan nama merchant <strong>BLU POLITEKNIK NEGERI JAKARTA</strong> dan nominal <strong>100% Lunas</strong> sesuai, lalu konfirmasi PIN pembayaran.</li>
                </ol>
            </details>
        </div>

        {{-- Tombol Aksi QRIS --}}
        <div class="no-print grid grid-cols-1 gap-2 sm:grid-cols-2 pt-1">
            <button type="button" id="rs-btn-download-qris"
                    class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-[#00877A] hover:text-[#00877A] active:scale-95">
                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span id="rs-download-qris-label">Unduh QRIS (.PNG)</span>
            </button>
            <button type="button" id="rs-btn-verify-qris"
                    class="flex items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                <svg width="14" height="14" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                <span id="rs-verify-qris-label">Cek Status Pembayaran</span>
            </button>
        </div>
        <div class="no-print text-center">
            <a id="qris-pay-later-link" href="{{ $orderData['detail_url'] ?? route('b2b.pesanan.index') }}" class="text-[11px] font-semibold text-slate-500 hover:text-[#00877A] hover:underline">
                Nanti Saja / Bayar Lewat Daftar Tagihan
            </a>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 4: PEMBAYARAN BERHASIL DIVERIFIKASI                                 --}}
{{-- ========================================================================= --}}
<div id="rs-modal-sukses" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px] no-print" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-xl border border-slate-200/80 bg-white p-5 shadow-xl space-y-4 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#00877A] text-white shadow-sm">
            <svg width="24" height="24" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
        </div>

        <div>
            <span class="inline-flex items-center gap-1 rounded-full border border-teal-200 bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#007266]">
                ESCROW BLU PNJ &bull; TRANSAKSI TERVERIFIKASI REAL-TIME
            </span>
            <h3 class="mt-2 text-lg font-extrabold text-slate-900">Pembayaran Berhasil Diverifikasi!</h3>
            <p class="mt-1 text-xs text-slate-500">
                Dana pelunasan 100% telah resmi diterima dan tercatat pada Rekening Kas Penerimaan BLU Politeknik Negeri Jakarta.
            </p>
        </div>

        <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3.5 text-left">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-500 uppercase">Total Dana Terbayar</p>
                    <p id="sk-grand-total" class="tabular-nums text-xl font-extrabold text-slate-900">
                        Rp {{ number_format($orderData['grand_total'] ?? $taxBreakdown['grand_total'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="text-right">
                    <span class="rounded bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white">LUNAS (100%)</span>
                    <p class="mt-1 text-[10px] text-slate-500">Termasuk PPN 11% &amp; e-Meterai</p>
                </div>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-2 border-t border-emerald-200/70 pt-2.5 text-[11px]">
                <div>
                    <p class="text-slate-400">No. Invoice</p>
                    <p id="sk-invoice-no" class="tabular-nums font-bold text-[#00877A]">{{ $orderData['invoice_number'] ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Waktu Pembayaran</p>
                    <p id="sk-paid-at" class="tabular-nums font-semibold text-slate-800">{{ $orderData['paid_at_label'] ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400">ID Transaksi Bank</p>
                    <p id="sk-trx-ref" class="tabular-nums font-semibold text-slate-800">{{ $orderData['trx_ref'] ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Metode</p>
                    <p id="sk-payment-method" class="font-semibold text-slate-800">
                        {{ ($orderData['payment_method'] ?? $initialPaymentMethod) === 'qris' ? 'QRIS Kas BLU PNJ' : 'Mandiri VA BLU' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-teal-200/70 bg-[#E6F4F2]/60 p-3 text-left text-[11px] text-[#005a50]">
            <p class="font-bold">Tahap Berikutnya: Penyiapan &amp; Kalibrasi Gudang RTPU</p>
            <p class="mt-0.5 leading-relaxed">
                Unit Anda dijadwalkan untuk Quality Control &amp; pengemasan kargo sebelum diserahkan beserta dokumen BAST resmi.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <button type="button" onclick="window.rsOpenModal('kuitansi')"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                Pratinjau Kuitansi Sah (PDF)
            </button>
            <a id="sk-track-link" href="{{ $orderData['detail_url'] ?? route('b2b.pesanan.index') }}"
               class="rounded-lg bg-[#00877A] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                Lacak Pengiriman Pesanan &rarr;
            </a>
        </div>
        <div>
            <a href="{{ route('b2b.dashboard') }}" class="text-[11px] font-semibold text-slate-500 hover:text-[#00877A]">
                Kembali ke Dashboard Utama
            </a>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 5: PRATINJAU KUITANSI SAH BLU PNJ (1-PAGE A4 PRINT)                 --}}
{{-- ========================================================================= --}}
<div id="rs-modal-kuitansi" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="print-sheet max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200/80 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-3 no-print">
            <div class="flex items-center gap-2 text-xs">
                <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">SAH &amp; TERVERIFIKASI</span>
                <span class="font-bold text-slate-800">Pratinjau Kuitansi Sah BLU PNJ (1 Halaman A4)</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.rsPrintDocument('receipt')"
                        class="inline-flex items-center gap-1.5 rounded-md bg-[#00877A] px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#007266] active:scale-95">
                    <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Cetak / Unduh PDF
                </button>
                <button type="button" onclick="window.rsCloseAllModals()" class="rounded p-1 text-slate-400 hover:bg-slate-200 hover:text-slate-700">&times;</button>
            </div>
        </div>

        <div class="receipt-body p-6 space-y-4 text-xs">
            {{-- Kop Resmi BLU PNJ --}}
            <div class="flex items-start justify-between border-b-2 border-[#00877A] pb-3.5 print-avoid-break">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                        <svg width="22" height="22" class="h-5.5 w-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/></svg>
                    </span>
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p>
                        <h4 class="text-base font-extrabold text-[#00877A]">POLITEKNIK NEGERI JAKARTA</h4>
                        <p class="text-[11px] font-semibold text-slate-700">Badan Layanan Umum (BLU) &mdash; Unit Layanan RTPU &amp; Inkubasi Bisnis</p>
                        <p class="text-[10px] text-slate-500">Jl. Prof. Dr. G.A. Siwabessy, Kampus Baru UI, Depok 16425 &bull; NPWP BLU: 00.123.456.7-412.000</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-lg border border-teal-200 bg-[#E6F4F2] px-3 py-1.5 text-center">
                    <p class="text-[9px] font-bold text-slate-500">SIMKEU-BLU</p>
                    <p class="tabular-nums text-[10px] font-extrabold text-[#00877A]">LUNAS 100%</p>
                </div>
            </div>

            {{-- Judul & Nomor Dokumen --}}
            <div class="flex flex-wrap items-start justify-between gap-3 print-avoid-break">
                <div>
                    <p class="text-[10px] font-bold tracking-wider text-[#00877A] uppercase">Bukti Penerimaan Kas Negara (PNBP)</p>
                    <h5 class="text-base font-extrabold text-slate-900">KUITANSI TANDA TERIMA PEMBAYARAN SAH</h5>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        Invoice: <strong id="kw-invoice-no" class="tabular-nums text-slate-800">{{ $orderData['invoice_number'] ?? '-' }}</strong> &bull;
                        PO: <strong id="kw-order-code" class="tabular-nums text-slate-800">{{ $orderData['order_code'] ?? '-' }}</strong>
                    </p>
                </div>
                <div class="rounded-lg border border-teal-200 bg-[#E6F4F2]/60 px-3 py-2 text-right">
                    <p class="text-[10px] font-semibold text-slate-500">Nomor Dokumen Kuitansi</p>
                    <p id="kw-kuitansi-no" class="tabular-nums text-xs font-extrabold text-[#00877A]">
                        KWT/PNJ-RTPU/{{ now()->format('Y') }}/{{ str_pad((string) ($orderData['id'] ?? 1), 4, '0', STR_PAD_LEFT) }}
                    </p>
                    <p id="kw-paid-at" class="tabular-nums text-[10px] text-slate-500">{{ $orderData['paid_at_label'] ?? '-' }}</p>
                </div>
            </div>

            {{-- Identitas Pembayar & Terbilang --}}
            <div class="space-y-2 rounded-lg border border-slate-200/80 bg-slate-50/70 p-3.5 text-xs print-avoid-break">
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-slate-500">Telah Diterima Dari</span>
                    <span class="col-span-2 font-bold text-slate-900">{{ $companyName }} (PIC: {{ $picName }} &bull; NPWP: <span class="tabular-nums">{{ $npwp }}</span>)</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-slate-500">Untuk Keperluan</span>
                    <span class="col-span-2 text-slate-700">Pelunasan 100% Pengadaan Langsung Ready Stock {{ $product->name }} (SKU: {{ $product->code }}) beserta layanan pengiriman &amp; dokumen BAST.</span>
                </div>
                <div class="grid grid-cols-3 gap-2 items-center">
                    <span class="text-slate-500">Uang Sejumlah</span>
                    <span id="kw-words" class="col-span-2 rounded border border-teal-200 bg-[#E6F4F2] px-2.5 py-1.5 font-bold italic text-[#007266]">
                        "{{ isset($orderData) ? 'Pelunasan Resmi BLU Politeknik Negeri Jakarta' : '-' }}"
                    </span>
                </div>
            </div>

            {{-- Rincian Finansial --}}
            <div class="rounded-lg border border-slate-200/80 p-3.5 space-y-2 print-avoid-break">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Rincian Item Finansial PNBP</p>
                <div class="flex justify-between">
                    <span>01. {{ $product->name }} (<span id="kw-qty" class="tabular-nums">{{ $orderData['quantity'] ?? $initialQty }}</span> Unit)</span>
                    <span id="kw-dpp" class="tabular-nums font-bold">Rp {{ number_format($orderData['dpp'] ?? $taxBreakdown['dpp'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span id="kw-courier">02. {{ $orderData['courier_label'] ?? 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan' }}</span>
                    <span id="kw-ship" class="tabular-nums font-bold">Rp {{ number_format($orderData['shipping_cost'] ?? $taxBreakdown['shipping_cost'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>PPN 11% + e-Meterai PERURI {{ $isServiceOrLab ? '− PPh 23 (2%)' : '' }}</span>
                    <span id="kw-tax" class="tabular-nums font-semibold">
                        Rp {{ number_format(($orderData['ppn_amount'] ?? $taxBreakdown['ppn_amount']) + ($orderData['emeterai_amount'] ?? 10000) - ($orderData['pph23_amount'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex items-center justify-between border-t border-slate-200 pt-2.5">
                    <div>
                        <p class="font-bold text-slate-900">TOTAL DANA DITERIMA KAS BLU</p>
                        <p id="kw-payment-method-status" class="text-[10px] font-bold text-emerald-700">
                            &bull; Status Pembayaran: Lunas 100% (Settled via {{ ($orderData['payment_method'] ?? $initialPaymentMethod) === 'qris' ? 'QRIS Kas BLU PNJ' : 'Mandiri VA BLU' }})
                        </p>
                    </div>
                    <span id="kw-grand-total" class="tabular-nums text-lg font-extrabold text-[#00877A]">
                        Rp {{ number_format($orderData['grand_total'] ?? $taxBreakdown['grand_total'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

            {{-- Footer Pengesahan Elektronik BLU --}}
            <div class="grid grid-cols-2 gap-4 border-t border-slate-200 pt-3.5 text-[10.5px] print-avoid-break">
                <div class="space-y-1 text-slate-600">
                    <p class="font-bold text-slate-800">Keterangan Pengesahan Elektronik</p>
                    <p class="leading-relaxed">
                        Kuitansi ini diterbitkan otomatis oleh Sistem Informasi Keuangan BLU Politeknik Negeri Jakarta dan sah digunakan sebagai bukti transaksi serta arsip audit perpajakan korporat sesuai UU ITE.
                    </p>
                    <p id="kw-trx-ref" class="tabular-nums font-semibold text-[#00877A]">
                        Ref. Pembayaran: {{ $orderData['trx_ref'] ?? 'SIMKEU-BLU-PNJ' }}
                    </p>
                </div>
                <div class="text-right space-y-1">
                    <p class="text-slate-500">Depok, {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                    <p class="font-bold text-slate-800">Bendahara Penerimaan BLU PNJ</p>
                    <div class="my-2 inline-flex items-center gap-1.5 rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700">
                        <svg width="12" height="12" class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                        TERVERIFIKASI DIGITAL &bull; e-METERAI Rp 10.000
                    </div>
                    <p class="font-bold text-slate-900">UPA-RTPU Politeknik Negeri Jakarta</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- WIDGET PENGAJUAN PENYESUAIAN TARIF ONGKIR KE ADMIN RTPU (SINKRON JSON)    --}}
{{-- ========================================================================= --}}
<div id="rs-chat-drawer" class="no-print fixed right-5 bottom-5 z-40 hidden w-full max-w-sm overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-[#00877A] px-4 py-3 text-white">
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-xs font-bold">RTPU</span>
            <div>
                <p class="text-xs font-bold">Admin Logistik RTPU PNJ <span class="ml-1 rounded bg-emerald-400/25 px-1.5 py-0.5 text-[9px] uppercase">Sinkron</span></p>
                <p class="text-[10px] text-teal-100">Pengajuan Penyesuaian Tarif Ongkir B2B</p>
            </div>
        </div>
        <button type="button" id="rs-close-chat-btn" class="rounded p-1 text-white/80 hover:bg-white/10 hover:text-white" aria-label="Tutup Widget Chat Admin">&times;</button>
    </div>

    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3.5 py-1.5 text-[10px]">
        <span class="font-bold text-[#007266]">Terhubung ke Pusat Pesan Admin RTPU</span>
        <a id="rs-drawer-inbox-link" href="{{ $shippingNegotiation['inbox_url'] ?? route('b2b.inbox.index') }}" class="font-semibold text-[#00877A] hover:underline">Buka Inbox &rarr;</a>
    </div>

    {{-- Status ACC di dalam Widget --}}
    <div id="rs-drawer-status-box" class="border-b border-slate-200 px-3.5 py-2.5 text-[11px] {{ $isNegoApproved ? 'bg-emerald-50' : ($isNegoPending ? 'bg-amber-50' : 'bg-slate-50/70') }}">
        <div class="flex items-center justify-between gap-2">
            <span id="rs-drawer-status-badge" class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isNegoApproved ? 'bg-emerald-600 text-white' : ($isNegoPending ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-700') }}">
                {{ $isNegoApproved ? 'Disetujui Admin RTPU' : ($isNegoPending ? 'Menunggu ACC Admin RTPU' : 'Belum Ada Pengajuan') }}
            </span>
            <button type="button" class="rs-btn-check-acc {{ $isNegoPending || $isNegoApproved ? '' : 'hidden' }} rounded-md border border-[#00877A]/30 bg-white px-2.5 py-1 text-[10.5px] font-bold text-[#007266] transition hover:bg-[#E6F4F2] disabled:opacity-60 active:scale-95">
                Cek Status ACC
            </button>
        </div>
        <p id="rs-drawer-status-text" class="mt-1 text-[10.5px] leading-snug {{ $isNegoApproved ? 'text-emerald-800' : ($isNegoPending ? 'text-amber-800' : 'text-slate-600') }}">
            @if ($isNegoApproved)
                Tarif resmi <strong>Rp {{ number_format($approvedShippingCost, 0, ',', '.') }}</strong> ({{ $shippingNegotiation['expedition_label'] ?? '' }}) telah di-ACC Admin RTPU dan diterapkan secara readonly ke total checkout.
            @elseif ($isNegoPending)
                Pengajuan Anda sedang ditinjau Admin RTPU. Ongkir checkout tidak berubah hingga disetujui (ACC).
            @else
                Ajukan usulan Kargo Rekanan Manual atau Ambil Mandiri Rp 0. Ongkir checkout baru diperbarui setelah Admin RTPU menerbitkan persetujuan (ACC).
            @endif
        </p>

        {{-- Nominal Resmi Readonly jika sudah ACC --}}
        <div id="rs-drawer-approved-readonly-box" class="{{ $isNegoApproved ? '' : 'hidden' }} mt-2 flex items-center gap-2 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5">
            <span class="text-[10px] font-bold text-slate-500 shrink-0">Tarif Resmi ACC:</span>
            <input type="text" id="rs-drawer-approved-readonly-input" readonly
                   value="Rp {{ number_format($approvedShippingCost, 0, ',', '.') }}"
                   class="tabular-nums w-full bg-transparent text-xs font-extrabold text-[#00877A] outline-none cursor-not-allowed">
            <svg width="13" height="13" class="h-3.5 w-3.5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
    </div>

    {{-- Riwayat Pesan Sinkron --}}
    <div id="rs-chat-messages" class="max-h-44 space-y-2 overflow-y-auto bg-slate-50 p-3 text-[11px]">
        <div class="rounded-lg border border-teal-200/70 bg-white p-2.5">
            <p class="text-[10px] font-bold text-[#00877A] uppercase">Konteks Produk Checkout</p>
            <p class="mt-0.5 font-semibold text-slate-800">{{ $product->name }} ({{ $product->code }})</p>
        </div>
    </div>

    {{-- Form Pengajuan Penyesuaian Tarif ke Admin RTPU (POST/AJAX) --}}
    <form id="rs-nego-request-form" class="border-t border-slate-200 bg-white p-3 space-y-2.5 text-[11px]">
        <input type="hidden" id="rs-nego-client-msg-id" name="client_msg_id" value="">

        <div>
            <p class="mb-1 text-[10px] font-bold text-slate-600 uppercase">Pilih Opsi Pengiriman Diajukan:</p>
            <div class="grid grid-cols-2 gap-1.5">
                <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-semibold text-slate-700 has-[:checked]:border-[#00877A] has-[:checked]:bg-[#E6F4F2] has-[:checked]:text-[#007266]">
                    <input type="radio" name="nego_courier_option" value="kargo_rekanan" checked class="sr-only rs-nego-option-radio">
                    <span class="truncate">Kargo Rekanan Manual</span>
                </label>
                <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-semibold text-slate-700 has-[:checked]:border-[#00877A] has-[:checked]:bg-[#E6F4F2] has-[:checked]:text-[#007266]">
                    <input type="radio" name="nego_courier_option" value="ambil_mandiri" class="sr-only rs-nego-option-radio">
                    <span class="truncate">Ambil Mandiri (Rp 0)</span>
                </label>
            </div>
        </div>

        <div>
            <label for="rs-nego-proposed-cost" class="mb-1 block text-[10px] font-bold text-slate-600 uppercase">Usulan Nominal Ongkir (Rp)</label>
            <div class="flex items-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 focus-within:border-[#00877A] focus-within:bg-white">
                <span class="border-r border-slate-200 px-2.5 py-1.5 text-[11px] font-bold text-slate-400">Rp</span>
                <input type="number" id="rs-nego-proposed-cost" name="proposed_cost" min="0" step="1000" required
                       value="{{ ($shippingNegotiation['proposed_shipping'] ?? null) !== null ? (int) $shippingNegotiation['proposed_shipping'] : 150000 }}"
                       placeholder="Masukkan usulan nominal (Rp)"
                       class="tabular-nums h-8 w-full bg-transparent px-2.5 text-xs font-bold text-slate-800 outline-none">
            </div>
            <p id="rs-nego-selfpickup-hint" class="hidden mt-1 text-[10px] text-[#007266]">
                Otomatis Rp 0 — Ambil Mandiri di Gedung RTPU PNJ Depok (menunggu ACC Admin RTPU).
            </p>
        </div>

        <div>
            <label for="rs-nego-notes" class="mb-1 block text-[10px] font-bold text-slate-600 uppercase">Catatan / Ekspedisi Rekanan</label>
            <textarea id="rs-nego-notes" name="notes" rows="2" maxlength="500"
                      placeholder="Contoh: Mohon gunakan Indah Cargo / Dakota Cargo dengan packing kayu, atau jadwal ambil mandiri."
                      class="w-full resize-none rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] text-slate-800 outline-none focus:border-[#00877A] focus:bg-white"></textarea>
        </div>

        <p id="rs-nego-feedback" class="hidden rounded-lg px-2.5 py-1.5 text-[10.5px] font-semibold"></p>

        <button type="submit" id="rs-nego-submit-btn"
                class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-3 py-2 text-[11.5px] font-bold text-white transition hover:bg-[#007266] disabled:opacity-60 disabled:cursor-not-allowed active:scale-[0.98]">
            <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
            <span id="rs-nego-submit-label">Ajukan Penyesuaian Tarif ke Admin RTPU</span>
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const unitPrice = {{ (float) $product->price_b2b }};
        const maxStock = {{ $maxStock }};
        const isServiceOrLab = {{ $isServiceOrLab ? 'true' : 'false' }};
        const emeterai = 10000;
        const primaryAddress = @json($companyAddress);
        const initialModal = @json($initialModal);
        let currentOrder = @json($orderData);
        let currentNegotiation = @json($shippingNegotiation);
        const negoSubmitUrl = @json(route('b2b.checkout.ready-stock.nego.submit', $product->id));
        const negoStatusUrl = @json(route('b2b.checkout.ready-stock.nego.status', $product->id));
        const productTitleLabel = @json($product->name . ' (' . $product->code . ')');

        const qtyInput = document.getElementById('rs-qty-input');
        const decBtn = document.getElementById('rs-qty-dec');
        const incBtn = document.getElementById('rs-qty-inc');
        const modeInput = document.getElementById('rs-input-shipping-mode');
        const courierInput = document.getElementById('rs-input-courier-option');
        const shipCostInput = document.getElementById('rs-input-shipping-cost');
        const negoRefInput = document.getElementById('rs-input-nego-reference');

        const manualBanner = document.getElementById('rs-manual-applied-banner');
        const pendingBanner = document.getElementById('rs-pending-nego-banner');
        const manualBannerTitle = document.getElementById('rs-manual-banner-title');
        const manualSavingsBadge = document.getElementById('rs-manual-savings-badge');
        const negoRefLabel = document.getElementById('rs-nego-ref-label');
        const negoApprovedNominalLabel = document.getElementById('rs-nego-approved-nominal-label');
        const modePill = document.getElementById('rs-mode-status-pill');
        const chatDrawer = document.getElementById('rs-chat-drawer');
        const payCards = document.querySelectorAll('.rs-pay-card');

        const cardStatusPending = document.getElementById('rs-card-status-pending');
        const cardStatusApproved = document.getElementById('rs-card-status-approved');
        const cardApprovedAmount = document.getElementById('rs-card-approved-amount');
        const drawerStatusBox = document.getElementById('rs-drawer-status-box');
        const drawerStatusBadge = document.getElementById('rs-drawer-status-badge');
        const drawerStatusText = document.getElementById('rs-drawer-status-text');
        const drawerApprovedBox = document.getElementById('rs-drawer-approved-readonly-box');
        const drawerApprovedInput = document.getElementById('rs-drawer-approved-readonly-input');
        const drawerInboxLink = document.getElementById('rs-drawer-inbox-link');
        const negoFeedbackEl = document.getElementById('rs-nego-feedback');

        function generateClientMsgId(prefix) {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                return prefix + '-' + window.crypto.randomUUID();
            }
            return prefix + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
        }

        function hasApprovedNegotiation() {
            return Boolean(
                currentNegotiation
                && currentNegotiation.approval_status === 'approved'
                && currentNegotiation.adjusted_shipping !== null
                && currentNegotiation.adjusted_shipping !== undefined
            );
        }

        function hasPendingNegotiation() {
            return Boolean(
                currentNegotiation
                && currentNegotiation.approval_status === 'pending'
            );
        }

        // Single shipping card dynamic elements
        const shipTitleEl = document.getElementById('rs-ship-card-title');
        const shipBadgeEl = document.getElementById('rs-ship-card-badge');
        const shipEtaEl = document.getElementById('rs-ship-card-eta');
        const shipDescEl = document.getElementById('rs-ship-card-desc');
        const shipOldPriceEl = document.getElementById('rs-ship-card-old-price');
        const shipPriceEl = document.getElementById('rs-ship-card-price');
        const shipModeLabelEl = document.getElementById('rs-ship-card-mode-label');

        function formatIdr(val) {
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }

        function getAutoShippingRate(qty) {
            if (qty >= 10) return 450000;
            if (qty >= 5) return 350000;
            return 250000;
        }

        function getSelectedPaymentMethod() {
            const checked = document.querySelector('input[name="payment_method"]:checked');
            return checked && checked.value === 'qris' ? 'qris' : 'va_mandiri_blu';
        }

        function getOrderPaymentMethod() {
            if (currentOrder && currentOrder.payment_method) {
                return currentOrder.payment_method === 'qris' ? 'qris' : 'va_mandiri_blu';
            }
            return getSelectedPaymentMethod();
        }

        function syncPaymentCardStyles() {
            const activeMethod = getSelectedPaymentMethod();
            payCards.forEach(function (card) {
                const isActive = card.getAttribute('data-payment-card') === activeMethod;
                card.classList.toggle('border-2', isActive);
                card.classList.toggle('border-[#00877A]', isActive);
                card.classList.toggle('bg-[#E6F4F2]/50', isActive);
                card.classList.toggle('shadow-2xs', isActive);

                card.classList.toggle('border', !isActive);
                card.classList.toggle('border-slate-200', !isActive);
                card.classList.toggle('bg-white', !isActive);
                card.classList.toggle('hover:bg-slate-50', !isActive);
            });

            const mcPayEl = document.getElementById('mc-payment-method');
            if (mcPayEl) {
                mcPayEl.textContent = activeMethod === 'qris'
                    ? 'QRIS Kas BLU PNJ (100% Lunas)'
                    : 'Mandiri Virtual Account (100% Lunas)';
            }

            const isManualMode = courierInput.value === 'kargo_rekanan' || courierInput.value === 'ambil_mandiri';
            const submitTextEl = document.getElementById('rs-submit-btn-text');
            if (submitTextEl) {
                if (isManualMode) {
                    submitTextEl.textContent = activeMethod === 'qris'
                        ? 'Buat Pesanan & Lanjut QRIS →'
                        : 'Buat Pesanan & Lanjut VA →';
                } else {
                    submitTextEl.textContent = 'Buat Pesanan →';
                }
            }
        }

        function updateSingleShippingCard(courier, shippingCost, autoRate, refCode) {
            if (courier === 'ambil_mandiri') {
                shipTitleEl.textContent = 'Ambil Mandiri di Gedung RTPU PNJ Depok (Self Pick-Up)';
                shipBadgeEl.textContent = 'ACC Admin RTPU (Readonly)';
                shipBadgeEl.className = 'rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white';
                shipEtaEl.innerHTML = 'Jadwal Pengambilan: <strong>Hari Kerja 09:00 &ndash; 16:00 WIB</strong>' + (refCode ? ' &bull; Nota ' + refCode : '');
                shipDescEl.textContent = 'Tarif Rp 0 telah disetujui resmi oleh Admin RTPU. Tunjukkan Surat Tugas Perusahaan & Kode Pesanan B2B saat serah terima di Gudang RTPU PNJ Depok.';
                shipOldPriceEl.textContent = formatIdr(autoRate);
                shipOldPriceEl.classList.remove('hidden');
                shipPriceEl.textContent = 'Rp 0';
                shipModeLabelEl.textContent = 'ACC Readonly';
            } else if (courier === 'kargo_rekanan') {
                shipTitleEl.textContent = 'Kargo Rekanan Manual (ACC Resmi Admin RTPU)';
                shipBadgeEl.textContent = 'ACC Admin RTPU (Readonly)';
                shipBadgeEl.className = 'rounded bg-[#00877A] px-1.5 py-0.5 text-[10px] font-bold text-white';
                shipEtaEl.innerHTML = 'Estimasi Tiba: <strong>1 &ndash; 2 Hari Kerja</strong>' + (refCode ? ' &bull; Nota ' + refCode : '');
                shipDescEl.textContent = 'Tarif kargo rekanan telah disetujui resmi oleh Admin RTPU PNJ dan dikunci secara readonly untuk checkout B2B.';
                if (shippingCost !== autoRate) {
                    shipOldPriceEl.textContent = formatIdr(autoRate);
                    shipOldPriceEl.classList.remove('hidden');
                } else {
                    shipOldPriceEl.classList.add('hidden');
                }
                shipPriceEl.textContent = formatIdr(shippingCost);
                shipModeLabelEl.textContent = 'ACC Readonly';
            } else {
                shipTitleEl.textContent = 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan';
                shipBadgeEl.textContent = hasPendingNegotiation() ? 'Menunggu ACC Admin RTPU' : 'Rekomendasi';
                shipBadgeEl.className = hasPendingNegotiation()
                    ? 'rounded bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white'
                    : 'rounded bg-[#00877A] px-1.5 py-0.5 text-[10px] font-bold text-white';
                shipEtaEl.innerHTML = 'Estimasi Tiba: <strong>2 &ndash; 3 Hari Kerja</strong>';
                shipDescEl.textContent = hasPendingNegotiation()
                    ? 'Pengajuan nego ongkir sedang ditinjau Admin RTPU. Ongkir checkout tetap menggunakan tarif standar hingga di-ACC.'
                    : 'Sudah termasuk asuransi perlindungan instrumen presisi dan kemasan kargo kayu terstandarisasi.';
                shipOldPriceEl.classList.add('hidden');
                shipPriceEl.textContent = formatIdr(autoRate);
                shipModeLabelEl.textContent = 'Tarif Otomatis';
            }
        }

        function renderNegotiationMessages() {
            const log = document.getElementById('rs-chat-messages');
            if (!log) return;
            log.innerHTML = '';

            const ctx = document.createElement('div');
            ctx.className = 'rounded-lg border border-teal-200/70 bg-white p-2.5';
            ctx.innerHTML = '<p class="text-[10px] font-bold text-[#00877A] uppercase">Konteks Produk Checkout</p>';
            const ctxTitle = document.createElement('p');
            ctxTitle.className = 'mt-0.5 font-semibold text-slate-800';
            ctxTitle.textContent = productTitleLabel;
            ctx.appendChild(ctxTitle);
            log.appendChild(ctx);

            const messages = (currentNegotiation && Array.isArray(currentNegotiation.messages))
                ? currentNegotiation.messages
                : [];

            if (!messages.length) {
                const intro = document.createElement('div');
                intro.className = 'rounded-lg border border-slate-200 bg-white p-2.5 text-slate-700 shadow-2xs';
                intro.textContent = 'Belum ada pengajuan penyesuaian ongkir untuk produk ini. Isi formulir di bawah untuk mengajukan Kargo Rekanan Manual atau Ambil Mandiri Rp 0 ke Admin RTPU.';
                log.appendChild(intro);
                return;
            }

            messages.forEach(function (m) {
                const bubble = document.createElement('div');
                if (m.type === 'shipping_adjustment') {
                    bubble.className = 'rounded-lg border border-emerald-200 bg-emerald-50 p-2.5 text-emerald-900';
                    const title = document.createElement('p');
                    title.className = 'font-bold text-emerald-800';
                    title.textContent = 'ACC Resmi Admin RTPU: ' + formatIdr(Number(m.new_cost || 0));
                    const meta = document.createElement('p');
                    meta.className = 'mt-0.5 text-[10px] text-emerald-700';
                    meta.textContent = (m.ref_code || '') + (m.expedition ? ' • ' + m.expedition : '');
                    bubble.appendChild(title);
                    bubble.appendChild(meta);
                    if (m.note) {
                        const noteEl = document.createElement('p');
                        noteEl.className = 'mt-1 text-[10.5px] text-emerald-800';
                        noteEl.textContent = m.note;
                        bubble.appendChild(noteEl);
                    }
                } else if (m.type === 'mitra') {
                    bubble.className = 'ml-5 rounded-lg border border-[#00877A]/20 bg-[#E6F4F2] p-2.5 text-slate-800';
                    const meta = document.createElement('p');
                    meta.className = 'text-[9.5px] font-bold text-[#007266] mb-0.5';
                    meta.textContent = 'Anda • ' + (m.time || '');
                    const body = document.createElement('p');
                    body.textContent = m.body || '';
                    bubble.appendChild(meta);
                    bubble.appendChild(body);
                } else {
                    bubble.className = 'mr-5 rounded-lg border border-slate-200 bg-white p-2.5 text-slate-700';
                    const meta = document.createElement('p');
                    meta.className = 'text-[9.5px] font-bold text-slate-500 mb-0.5';
                    meta.textContent = (m.sender || 'Admin RTPU') + ' • ' + (m.time || '');
                    const body = document.createElement('p');
                    body.textContent = m.body || '';
                    bubble.appendChild(meta);
                    bubble.appendChild(body);
                }
                log.appendChild(bubble);
            });

            log.scrollTop = log.scrollHeight;
        }

        function syncNegotiationUi() {
            const approved = hasApprovedNegotiation();
            const pending = hasPendingNegotiation();
            const checkBtns = document.querySelectorAll('.rs-btn-check-acc');

            if (cardStatusPending) cardStatusPending.classList.toggle('hidden', !pending);
            if (cardStatusApproved) cardStatusApproved.classList.toggle('hidden', !approved);
            if (pendingBanner) pendingBanner.classList.toggle('hidden', !pending);

            if (drawerInboxLink && currentNegotiation && currentNegotiation.inbox_url) {
                drawerInboxLink.setAttribute('href', currentNegotiation.inbox_url);
            }

            checkBtns.forEach(function (btn) {
                if (btn.closest('#rs-drawer-status-box')) {
                    btn.classList.toggle('hidden', !pending && !approved);
                }
            });

            if (approved) {
                const officialCost = Number(currentNegotiation.adjusted_shipping || 0);
                if (cardApprovedAmount) cardApprovedAmount.textContent = formatIdr(officialCost);
                if (drawerStatusBox) drawerStatusBox.className = 'border-b border-slate-200 px-3.5 py-2.5 text-[11px] bg-emerald-50';
                if (drawerStatusBadge) {
                    drawerStatusBadge.className = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold bg-emerald-600 text-white';
                    drawerStatusBadge.textContent = 'Disetujui Admin RTPU';
                }
                if (drawerStatusText) {
                    drawerStatusText.className = 'mt-1 text-[10.5px] leading-snug text-emerald-800';
                    drawerStatusText.textContent = 'Tarif resmi ' + formatIdr(officialCost) + ' (' + (currentNegotiation.expedition_label || 'Kargo Rekanan') + ') telah di-ACC Admin RTPU dan diterapkan secara readonly ke total tagihan checkout.';
                }
                if (drawerApprovedBox) drawerApprovedBox.classList.remove('hidden');
                if (drawerApprovedInput) drawerApprovedInput.value = formatIdr(officialCost);
            } else if (pending) {
                if (drawerStatusBox) drawerStatusBox.className = 'border-b border-slate-200 px-3.5 py-2.5 text-[11px] bg-amber-50';
                if (drawerStatusBadge) {
                    drawerStatusBadge.className = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold bg-amber-500 text-white';
                    drawerStatusBadge.textContent = 'Menunggu ACC Admin RTPU';
                }
                if (drawerStatusText) {
                    drawerStatusText.className = 'mt-1 text-[10.5px] leading-snug text-amber-800';
                    drawerStatusText.textContent = 'Pengajuan Anda sudah tersimpan di Pusat Pesan Admin RTPU. Ongkir checkout tidak berubah hingga Admin RTPU melakukan ACC.';
                }
                if (drawerApprovedBox) drawerApprovedBox.classList.add('hidden');
            } else {
                if (drawerStatusBox) drawerStatusBox.className = 'border-b border-slate-200 px-3.5 py-2.5 text-[11px] bg-slate-50/70';
                if (drawerStatusBadge) {
                    drawerStatusBadge.className = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold bg-slate-200 text-slate-700';
                    drawerStatusBadge.textContent = 'Belum Ada Pengajuan';
                }
                if (drawerStatusText) {
                    drawerStatusText.className = 'mt-1 text-[10.5px] leading-snug text-slate-600';
                    drawerStatusText.textContent = 'Ajukan usulan Kargo Rekanan Manual atau Ambil Mandiri Rp 0. Ongkir checkout baru berubah setelah Admin RTPU menerbitkan ACC resmi.';
                }
                if (drawerApprovedBox) drawerApprovedBox.classList.add('hidden');
            }

            renderNegotiationMessages();
        }

        function recalcAll() {
            let qty = parseInt(qtyInput.value, 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            if (qty > maxStock) qty = maxStock;
            qtyInput.value = qty;

            const autoRate = getAutoShippingRate(qty);
            const approved = hasApprovedNegotiation();
            let courier = 'kurir_standar';
            let shippingCost = autoRate;
            let refCode = '';

            if (approved) {
                courier = currentNegotiation.courier_option === 'ambil_mandiri' ? 'ambil_mandiri' : 'kargo_rekanan';
                shippingCost = Math.max(0, Number(currentNegotiation.adjusted_shipping || 0));
                refCode = currentNegotiation.ref_code || '';
                modeInput.value = 'manual';
                courierInput.value = courier;
                shipCostInput.value = shippingCost;
                negoRefInput.value = refCode;
            } else {
                // Selama belum ACC Admin RTPU, ongkir checkout TIDAK berubah (selalu tarif standar otomatis)
                modeInput.value = 'otomatis';
                courierInput.value = 'kurir_standar';
                shipCostInput.value = autoRate;
                negoRefInput.value = '';
            }

            const isManualMode = approved;
            updateSingleShippingCard(courier, shippingCost, autoRate, refCode);

            manualBanner.classList.toggle('hidden', !isManualMode);
            if (isManualMode) {
                if (courier === 'ambil_mandiri') {
                    manualBannerTitle.textContent = 'Opsi Ambil Mandiri di Gedung RTPU PNJ (Rp 0) Disetujui Admin RTPU';
                    manualSavingsBadge.textContent = 'GRATIS ONGKIR (READONLY)';
                } else {
                    manualBannerTitle.textContent = 'Penyesuaian Tarif Kargo Disetujui (ACC) Admin RTPU';
                    manualSavingsBadge.textContent = 'ACC ADMIN RTPU (READONLY)';
                }
                if (negoRefLabel) negoRefLabel.textContent = refCode || '#INV-ADJ-ONGKIR';
                if (negoApprovedNominalLabel) negoApprovedNominalLabel.textContent = formatIdr(shippingCost);
            }

            modePill.textContent = courier === 'ambil_mandiri'
                ? 'Ambil Mandiri PNJ — ACC Admin (Rp 0)'
                : (courier === 'kargo_rekanan'
                    ? 'Tarif Kargo Manual — ACC Admin'
                    : (hasPendingNegotiation() ? 'Tarif Otomatis (Menunggu ACC)' : 'Tarif Otomatis'));

            const dpp = unitPrice * qty;
            const dppNet = dpp + shippingCost;
            const ppn = Math.round(dppNet * 0.11);
            const pph23 = isServiceOrLab ? Math.round(dppNet * 0.02) : 0;
            const grandTotal = dppNet + ppn - pph23 + emeterai;

            document.getElementById('rs-sum-qty').textContent = String(qty);
            document.getElementById('rs-sum-dpp').textContent = formatIdr(dpp);
            document.getElementById('rs-sum-shipping').textContent = formatIdr(shippingCost);
            document.getElementById('rs-sum-shipping-label').textContent = courier === 'ambil_mandiri'
                ? 'Ongkos Kirim (Ambil Mandiri — ACC RTPU)'
                : (courier === 'kargo_rekanan' ? 'Ongkos Kirim (Kargo Manual — ACC RTPU)' : 'Ongkos Kirim (Kurir Standar)');
            document.getElementById('rs-sum-ppn').textContent = '+ ' + formatIdr(ppn);
            if (isServiceOrLab) {
                document.getElementById('rs-sum-pph23').textContent = '− ' + formatIdr(pph23);
            }
            document.getElementById('rs-sum-grand-total').textContent = formatIdr(grandTotal);

            // Sync confirm modal
            document.getElementById('mc-qty').textContent = qty + ' Unit';
            document.getElementById('mc-dpp').textContent = formatIdr(dpp);
            document.getElementById('mc-grand-total').textContent = formatIdr(grandTotal);
            document.getElementById('mc-pic').textContent = document.getElementById('rs-pic-name').value;
            document.getElementById('mc-address').textContent = document.getElementById('rs-shipping-address').value;
            document.getElementById('mc-courier').textContent = courier === 'ambil_mandiri'
                ? 'Ambil Mandiri di PNJ (Rp 0 — ACC Admin RTPU)'
                : (courier === 'kargo_rekanan'
                    ? 'Kargo Rekanan Manual (' + formatIdr(shippingCost) + ' — ACC Admin RTPU)'
                    : 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan');

            syncPaymentCardStyles();
        }

        document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                syncPaymentCardStyles();
            });
        });

        decBtn.addEventListener('click', function () {
            qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1);
            recalcAll();
        });
        incBtn.addEventListener('click', function () {
            qtyInput.value = Math.min(maxStock, (parseInt(qtyInput.value, 10) || 1) + 1);
            recalcAll();
        });
        qtyInput.addEventListener('input', recalcAll);

        // Address switcher
        document.getElementById('rs-addr-primary-btn').addEventListener('click', function () {
            document.getElementById('rs-shipping-address').value = primaryAddress;
            recalcAll();
        });
        document.getElementById('rs-addr-other-btn').addEventListener('click', function () {
            const addrEl = document.getElementById('rs-shipping-address');
            addrEl.value = '';
            addrEl.focus();
        });

        // Widget Pengajuan Penyesuaian Tarif ke Admin RTPU (POST/AJAX & Cek Status ACC)
        function openChat() { chatDrawer.classList.remove('hidden'); }
        function closeChat() { chatDrawer.classList.add('hidden'); }

        function showNegoFeedback(text, tone) {
            if (!negoFeedbackEl) return;
            negoFeedbackEl.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-200', 'bg-amber-50', 'text-amber-800', 'border-amber-200', 'bg-rose-50', 'text-rose-700', 'border-rose-200', 'border');
            negoFeedbackEl.classList.add('border');
            if (tone === 'success') {
                negoFeedbackEl.classList.add('bg-emerald-50', 'text-emerald-800', 'border-emerald-200');
            } else if (tone === 'error') {
                negoFeedbackEl.classList.add('bg-rose-50', 'text-rose-700', 'border-rose-200');
            } else {
                negoFeedbackEl.classList.add('bg-amber-50', 'text-amber-800', 'border-amber-200');
            }
            negoFeedbackEl.textContent = text;
        }

        const openChatCardBtn = document.getElementById('rs-open-chat-card-btn');
        if (openChatCardBtn) openChatCardBtn.addEventListener('click', openChat);

        const openChatFromBanner = document.getElementById('rs-open-chat-from-banner');
        if (openChatFromBanner) openChatFromBanner.addEventListener('click', openChat);

        const openChatFromPending = document.getElementById('rs-open-chat-from-pending');
        if (openChatFromPending) openChatFromPending.addEventListener('click', openChat);

        const closeChatBtn = document.getElementById('rs-close-chat-btn');
        if (closeChatBtn) closeChatBtn.addEventListener('click', closeChat);

        // Toggle input nominal pada widget: Ambil Mandiri otomatis Rp 0 (readonly)
        const negoOptionRadios = document.querySelectorAll('.rs-nego-option-radio');
        const negoCostInput = document.getElementById('rs-nego-proposed-cost');
        const negoSelfPickupHint = document.getElementById('rs-nego-selfpickup-hint');
        let lastProposedKargoCost = Number(negoCostInput ? negoCostInput.value : 150000) || 150000;

        function syncNegoFormOption() {
            const checked = document.querySelector('.rs-nego-option-radio:checked');
            const isMandiri = checked && checked.value === 'ambil_mandiri';
            if (negoCostInput) {
                if (isMandiri) {
                    const cur = Number(negoCostInput.value || 0);
                    if (cur > 0) lastProposedKargoCost = cur;
                    negoCostInput.value = 0;
                    negoCostInput.readOnly = true;
                    negoCostInput.classList.add('cursor-not-allowed', 'text-slate-500');
                } else {
                    negoCostInput.readOnly = false;
                    if (Number(negoCostInput.value || 0) === 0 && lastProposedKargoCost > 0) {
                        negoCostInput.value = lastProposedKargoCost;
                    }
                    negoCostInput.classList.remove('cursor-not-allowed', 'text-slate-500');
                }
            }
            if (negoSelfPickupHint) {
                negoSelfPickupHint.classList.toggle('hidden', !isMandiri);
            }
        }

        negoOptionRadios.forEach(function (r) {
            r.addEventListener('change', syncNegoFormOption);
        });
        syncNegoFormOption();

        // Form Submit AJAX: Ajukan Penyesuaian Tarif ke Admin RTPU (dengan isSubmitting guard + client_msg_id)
        const negoForm = document.getElementById('rs-nego-request-form');
        const negoSubmitBtn = document.getElementById('rs-nego-submit-btn');
        const negoSubmitLabel = document.getElementById('rs-nego-submit-label');
        const negoClientIdInput = document.getElementById('rs-nego-client-msg-id');
        let isSubmittingNego = false;

        if (negoClientIdInput) {
            negoClientIdInput.value = generateClientMsgId('rs-nego');
        }

        if (negoForm) {
            negoForm.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && isSubmittingNego) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
            });

            negoForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (isSubmittingNego) return;

                const checked = document.querySelector('.rs-nego-option-radio:checked');
                const courierOption = checked ? checked.value : 'kargo_rekanan';
                const proposedCost = courierOption === 'ambil_mandiri'
                    ? 0
                    : Math.max(0, Number(negoCostInput ? negoCostInput.value : 0));
                const notes = (document.getElementById('rs-nego-notes')?.value || '').trim();
                const destination = (document.getElementById('rs-shipping-address')?.value || '').trim();
                const qty = parseInt(qtyInput.value, 10) || 1;
                const clientMsgId = (negoClientIdInput && negoClientIdInput.value) || generateClientMsgId('rs-nego');

                isSubmittingNego = true;
                if (negoSubmitBtn) negoSubmitBtn.disabled = true;
                if (negoSubmitLabel) negoSubmitLabel.textContent = 'Mengirim...';

                try {
                    const res = await fetch(negoSubmitUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            courier_option: courierOption,
                            proposed_cost: proposedCost,
                            notes: notes,
                            quantity: qty,
                            destination: destination,
                            client_msg_id: clientMsgId,
                        }),
                    });

                    const payload = await res.json();
                    if (!res.ok) {
                        showNegoFeedback(payload.message || 'Gagal mengirim pengajuan penyesuaian ongkir.', 'error');
                        return;
                    }

                    currentNegotiation = payload.negotiation || null;
                    if (document.getElementById('rs-nego-notes')) {
                        document.getElementById('rs-nego-notes').value = '';
                    }
                    syncNegotiationUi();
                    recalcAll();
                    showNegoFeedback(payload.message || 'Pengajuan berhasil dikirim ke Admin RTPU (Menunggu ACC).', 'warning');
                } catch (err) {
                    showNegoFeedback('Terjadi kendala jaringan saat mengirim pengajuan ke Admin RTPU.', 'error');
                } finally {
                    isSubmittingNego = false;
                    if (negoSubmitBtn) negoSubmitBtn.disabled = false;
                    if (negoSubmitLabel) negoSubmitLabel.textContent = 'Ajukan Penyesuaian Tarif ke Admin RTPU';
                    if (negoClientIdInput) negoClientIdInput.value = generateClientMsgId('rs-nego');
                }
            });
        }

        // Cek Status ACC dari Admin RTPU (AJAX GET)
        let isCheckingAcc = false;
        async function checkApprovalStatus(triggerBtn) {
            if (isCheckingAcc) return;
            isCheckingAcc = true;
            const prevText = triggerBtn ? triggerBtn.textContent : '';
            document.querySelectorAll('.rs-btn-check-acc').forEach(function (b) {
                b.disabled = true;
            });
            if (triggerBtn) triggerBtn.textContent = 'Mengecek...';

            try {
                const res = await fetch(negoStatusUrl, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                const payload = await res.json();
                if (!res.ok) {
                    showNegoFeedback(payload.message || 'Gagal memeriksa status ACC Admin RTPU.', 'error');
                    return;
                }

                currentNegotiation = payload.negotiation || null;
                syncNegotiationUi();
                recalcAll();

                if (payload.approval_status === 'approved') {
                    showNegoFeedback(payload.message || 'Tarif resmi telah disetujui (ACC) oleh Admin RTPU dan diterapkan ke total tagihan.', 'success');
                } else {
                    showNegoFeedback(payload.message || 'Masih Menunggu ACC Admin RTPU. Ongkir checkout belum berubah.', 'warning');
                    openChat();
                }
            } catch (err) {
                showNegoFeedback('Gagal terhubung ke server saat mengecek status ACC.', 'error');
            } finally {
                isCheckingAcc = false;
                document.querySelectorAll('.rs-btn-check-acc').forEach(function (b) {
                    b.disabled = false;
                });
                if (triggerBtn && prevText) triggerBtn.textContent = prevText;
            }
        }

        document.querySelectorAll('.rs-btn-check-acc').forEach(function (btn) {
            btn.addEventListener('click', function () {
                checkApprovalStatus(this);
            });
        });

        syncNegotiationUi();

        // Deterministic Crisp SVG QRIS Generator (29x29 modules + Finder, Timing, Alignment & PNJ center mark)
        function renderQrisSvg(seedText) {
            const svg = document.getElementById('rs-qris-svg');
            if (!svg) return;
            const N = 29;
            const quiet = 2;
            const size = 220;
            const cell = size / (N + quiet * 2);

            let hash = 2166136261;
            const str = String(seedText || 'QRIS-BLU-PNJ-PRIME');
            for (let i = 0; i < str.length; i++) {
                hash ^= str.charCodeAt(i);
                hash = Math.imul(hash, 16777619);
            }
            function nextRand() {
                hash ^= hash << 13;
                hash ^= hash >>> 17;
                hash ^= hash << 5;
                return (hash >>> 0) / 4294967296;
            }

            const grid = Array.from({ length: N }, () => Array(N).fill(0));
            const reserved = Array.from({ length: N }, () => Array(N).fill(false));

            function placeFinder(r0, c0) {
                for (let r = -1; r <= 7; r++) {
                    for (let c = -1; c <= 7; c++) {
                        const rr = r0 + r;
                        const cc = c0 + c;
                        if (rr < 0 || rr >= N || cc < 0 || cc >= N) continue;
                        reserved[rr][cc] = true;
                        const inOuter = r >= 0 && r <= 6 && c >= 0 && c <= 6;
                        const onBorder = r === 0 || r === 6 || c === 0 || c === 6;
                        const inCenter = r >= 2 && r <= 4 && c >= 2 && c <= 4;
                        grid[rr][cc] = (inOuter && (onBorder || inCenter)) ? 1 : 0;
                    }
                }
            }

            function placeAlignment(cr, cc) {
                for (let r = -2; r <= 2; r++) {
                    for (let c = -2; c <= 2; c++) {
                        const rr = cr + r;
                        const cc2 = cc + c;
                        reserved[rr][cc2] = true;
                        const dist = Math.max(Math.abs(r), Math.abs(c));
                        grid[rr][cc2] = (dist === 2 || dist === 0) ? 1 : 0;
                    }
                }
            }

            placeFinder(0, 0);
            placeFinder(0, N - 7);
            placeFinder(N - 7, 0);
            placeAlignment(N - 7, N - 7);

            // Timing patterns
            for (let i = 8; i < N - 8; i++) {
                reserved[6][i] = true;
                grid[6][i] = i % 2 === 0 ? 1 : 0;
                reserved[i][6] = true;
                grid[i][6] = i % 2 === 0 ? 1 : 0;
            }

            // Reserve center badge area (5x5)
            const mid = Math.floor(N / 2);
            for (let r = mid - 3; r <= mid + 3; r++) {
                for (let c = mid - 3; c <= mid + 3; c++) {
                    reserved[r][c] = true;
                    grid[r][c] = 0;
                }
            }

            // Fill data modules deterministically
            for (let r = 0; r < N; r++) {
                for (let c = 0; c < N; c++) {
                    if (!reserved[r][c]) {
                        grid[r][c] = nextRand() > 0.48 ? 1 : 0;
                    }
                }
            }

            let rects = '<rect width="220" height="220" fill="#ffffff"/>';
            for (let r = 0; r < N; r++) {
                for (let c = 0; c < N; c++) {
                    if (grid[r][c] === 1) {
                        const x = ((c + quiet) * cell).toFixed(2);
                        const y = ((r + quiet) * cell).toFixed(2);
                        const w = (cell + 0.15).toFixed(2);
                        rects += '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + w + '" fill="#0F172A"/>';
                    }
                }
            }

            // Center PNJ Teal Emblem
            rects += '<rect x="89" y="89" width="42" height="42" rx="8" fill="#ffffff" stroke="#00877A" stroke-width="2"/>';
            rects += '<rect x="94" y="94" width="32" height="32" rx="5" fill="#00877A"/>';
            rects += '<text x="110" y="114" text-anchor="middle" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="11" font-weight="800" fill="#ffffff">PNJ</text>';

            svg.innerHTML = rects;
        }

        // Download QRIS as Crisp PNG Card via Canvas
        const downloadQrisBtn = document.getElementById('rs-btn-download-qris');
        if (downloadQrisBtn) {
            downloadQrisBtn.addEventListener('click', function () {
                const svgEl = document.getElementById('rs-qris-svg');
                if (!svgEl) return;

                const invNo = (document.getElementById('qris-invoice-no')?.textContent || 'INV-BLU-PNJ').trim();
                const refNo = (document.getElementById('qris-ref-display')?.textContent || 'QRIS-PNJ').trim();
                const nmid = (document.getElementById('qris-nmid-display')?.textContent || 'ID1026008941201').trim();
                const totalTxt = (document.getElementById('qris-grand-total')?.textContent || '').trim();

                const canvas = document.createElement('canvas');
                canvas.width = 680;
                canvas.height = 840;
                const ctx = canvas.getContext('2d');

                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                // Top Brand Banner
                ctx.fillStyle = '#00877A';
                ctx.fillRect(0, 0, canvas.width, 118);

                ctx.fillStyle = '#FFFFFF';
                ctx.font = '800 26px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('QRIS — KAS BLU POLITEKNIK NEGERI JAKARTA', canvas.width / 2, 54);
                ctx.font = '600 15px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.fillStyle = '#CCFBF1';
                ctx.fillText('PNJ Prime B2B • Pembayaran Resmi 100% Lunas • NMID: ' + nmid, canvas.width / 2, 86);

                // Card Frame
                ctx.strokeStyle = '#CBD5E1';
                ctx.lineWidth = 2;
                ctx.strokeRect(40, 145, 600, 650);

                // Serialize SVG and draw
                const svgData = new XMLSerializer().serializeToString(svgEl);
                const svgBlob = new Blob([svgData], { type: 'image/svg+xml;charset=utf-8' });
                const url = URL.createObjectURL(svgBlob);
                const img = new Image();
                img.onload = function () {
                    ctx.drawImage(img, 140, 175, 400, 400);
                    URL.revokeObjectURL(url);

                    ctx.fillStyle = '#0F172A';
                    ctx.font = '800 20px "Plus Jakarta Sans", Arial, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText('BLU POLITEKNIK NEGERI JAKARTA', canvas.width / 2, 616);

                    ctx.fillStyle = '#475569';
                    ctx.font = '600 15px "Plus Jakarta Sans", Arial, sans-serif';
                    ctx.fillText('No. Invoice: ' + invNo + '   •   Ref: ' + refNo, canvas.width / 2, 648);

                    // Total Box
                    ctx.fillStyle = '#E6F4F2';
                    ctx.fillRect(90, 676, 500, 74);
                    ctx.strokeStyle = '#99F6E4';
                    ctx.strokeRect(90, 676, 500, 74);

                    ctx.fillStyle = '#006E63';
                    ctx.font = '700 13px "Plus Jakarta Sans", Arial, sans-serif';
                    ctx.fillText('TOTAL TAGIHAN RESMI (100% LUNAS)', canvas.width / 2, 702);

                    ctx.fillStyle = '#00877A';
                    ctx.font = '800 28px "Plus Jakarta Sans", Arial, sans-serif';
                    ctx.fillText(totalTxt, canvas.width / 2, 736);

                    ctx.fillStyle = '#64748B';
                    ctx.font = '500 13px "Plus Jakarta Sans", Arial, sans-serif';
                    ctx.fillText('Pindai menggunakan m-Banking atau e-Wallet berlogo QRIS', canvas.width / 2, 778);

                    const link = document.createElement('a');
                    link.download = 'QRIS-Kas-BLU-PNJ-' + invNo.replace(/[^A-Za-z0-9_-]/g, '') + '.png';
                    link.href = canvas.toDataURL('image/png');
                    link.click();

                    const lbl = document.getElementById('rs-download-qris-label');
                    if (lbl) {
                        lbl.textContent = 'QRIS (.PNG) Terunduh!';
                        setTimeout(function () { lbl.textContent = 'Unduh QRIS (.PNG)'; }, 2200);
                    }
                };
                img.src = url;
            });
        }

        // Countdown timer for both VA & QRIS
        let countdownSeconds = 23 * 3600 + 59 * 60 + 45;
        setInterval(function () {
            if (countdownSeconds <= 0) return;
            countdownSeconds--;
            const h = String(Math.floor(countdownSeconds / 3600)).padStart(2, '0');
            const m = String(Math.floor((countdownSeconds % 3600) / 60)).padStart(2, '0');
            const s = String(countdownSeconds % 60).padStart(2, '0');
            const txt = h + ':' + m + ':' + s;
            const vaCd = document.getElementById('rs-va-countdown');
            const qrCd = document.getElementById('rs-qris-countdown');
            if (vaCd) vaCd.textContent = txt;
            if (qrCd) qrCd.textContent = txt;
        }, 1000);

        // Modals controller
        const modals = {
            confirm: document.getElementById('rs-modal-confirm'),
            proforma: document.getElementById('rs-modal-proforma'),
            va: document.getElementById('rs-modal-va'),
            qris: document.getElementById('rs-modal-qris'),
            sukses: document.getElementById('rs-modal-sukses'),
            kuitansi: document.getElementById('rs-modal-kuitansi'),
        };

        window.rsCloseAllModals = function () {
            Object.values(modals).forEach(function (m) {
                if (!m) return;
                m.classList.add('hidden');
                m.classList.remove('flex');
            });
        };

        window.rsOpenModal = function (name) {
            window.rsCloseAllModals();
            const target = modals[name];
            if (!target) return;
            if (name === 'qris') {
                const seed = (currentOrder && (currentOrder.qris_ref || currentOrder.invoice_number)) || 'QRIS-PNJ-BLU';
                renderQrisSvg(seed + '-' + ((currentOrder && currentOrder.grand_total) || '0'));
            }
            target.classList.remove('hidden');
            target.classList.add('flex');
        };

        // Strict Isolated 1-Page A4 Print Controller
        function clearPrintModes() {
            document.body.classList.remove('printing-receipt', 'printing-proforma', 'printing-va', 'printing-qris');
        }

        window.rsPrintDocument = function (docType) {
            clearPrintModes();
            const modeClass = docType === 'proforma'
                ? 'printing-proforma'
                : (docType === 'va' ? 'printing-va' : (docType === 'qris' ? 'printing-qris' : 'printing-receipt'));
            document.body.classList.add(modeClass);

            const cleanup = function () {
                clearPrintModes();
            };
            window.addEventListener('afterprint', cleanup, { once: true });
            window.print();
            setTimeout(cleanup, 1500);
        };

        window.addEventListener('beforeprint', function () {
            if (document.body.classList.contains('printing-receipt')
                || document.body.classList.contains('printing-proforma')
                || document.body.classList.contains('printing-va')
                || document.body.classList.contains('printing-qris')) {
                return;
            }
            if (modals.kuitansi && !modals.kuitansi.classList.contains('hidden')) {
                document.body.classList.add('printing-receipt');
            } else if (modals.proforma && !modals.proforma.classList.contains('hidden')) {
                document.body.classList.add('printing-proforma');
            } else if (modals.va && !modals.va.classList.contains('hidden')) {
                document.body.classList.add('printing-va');
            } else if (modals.qris && !modals.qris.classList.contains('hidden')) {
                document.body.classList.add('printing-qris');
            }
        });
        window.addEventListener('afterprint', clearPrintModes);

        // Open Confirm Modal
        document.getElementById('rs-btn-open-confirm').addEventListener('click', function () {
            const form = document.getElementById('rs-checkout-form');
            if (!form.reportValidity()) return;
            recalcAll();
            window.rsOpenModal('confirm');
        });

        // Proforma -> Proceed to VA or QRIS based on selected/saved payment method
        document.getElementById('pf-proceed-pay-btn').addEventListener('click', function () {
            const method = getOrderPaymentMethod();
            window.rsOpenModal(method === 'qris' ? 'qris' : 'va');
        });

        function populateOrderModals(data) {
            currentOrder = data;
            const isQris = (data.payment_method || getSelectedPaymentMethod()) === 'qris';
            const payMethodLabel = isQris ? 'QRIS Kas BLU PNJ' : 'Mandiri Virtual Account (BLU)';
            const payMethodShort = isQris ? 'QRIS Kas BLU PNJ' : 'Mandiri VA BLU';

            // Proforma Modal
            document.getElementById('pf-invoice-no').textContent = data.invoice_number;
            document.getElementById('pf-due-at').textContent = data.due_at_label;
            document.getElementById('pf-order-code').textContent = data.order_code;
            document.getElementById('pf-payment-method').textContent = payMethodLabel;
            document.getElementById('pf-courier').textContent = data.courier_label;
            document.getElementById('pf-ship-name').textContent = data.courier_label;
            document.getElementById('pf-item-qty').textContent = (data.quantity || qtyInput.value) + ' Unit';
            document.getElementById('pf-item-dpp').textContent = formatIdr(data.dpp);
            document.getElementById('pf-ship-unit').textContent = formatIdr(data.shipping_cost);
            document.getElementById('pf-ship-total').textContent = formatIdr(data.shipping_cost);
            document.getElementById('pf-dpp-net').textContent = formatIdr(data.dpp + data.shipping_cost);
            document.getElementById('pf-ppn').textContent = formatIdr(data.ppn_amount);
            document.getElementById('pf-pph23').textContent = formatIdr(data.pph23_amount);
            document.getElementById('pf-grand-total').textContent = formatIdr(data.grand_total);
            document.getElementById('pf-pic').textContent = document.getElementById('rs-pic-name').value;
            document.getElementById('pf-address').textContent = document.getElementById('rs-shipping-address').value;
            document.getElementById('pf-proceed-pay-label').textContent = isQris
                ? 'Lanjut ke Pembayaran QRIS →'
                : 'Lanjut ke Pembayaran Virtual Account (VA) →';

            // VA Modal
            document.getElementById('va-invoice-no').textContent = data.invoice_number;
            document.getElementById('va-due-at').textContent = 'Jatuh tempo: ' + data.due_at_label;
            document.getElementById('va-number-display').textContent = data.va_number;
            document.getElementById('va-grand-total').textContent = formatIdr(data.grand_total);
            document.getElementById('va-pay-later-link').setAttribute('href', data.detail_url);

            // QRIS Modal
            document.getElementById('qris-invoice-no').textContent = data.invoice_number;
            document.getElementById('qris-due-at').textContent = 'Jatuh tempo: ' + data.due_at_label;
            document.getElementById('qris-nmid-display').textContent = data.qris_nmid || 'ID1026008941201';
            document.getElementById('qris-ref-display').textContent = data.qris_ref || ('QRIS-' + data.invoice_number);
            document.getElementById('qris-grand-total').textContent = formatIdr(data.grand_total);
            document.getElementById('qris-pay-later-link').setAttribute('href', data.detail_url);
            renderQrisSvg((data.qris_ref || data.invoice_number) + '-' + data.grand_total);

            // Success Modal
            document.getElementById('sk-grand-total').textContent = formatIdr(data.grand_total);
            document.getElementById('sk-invoice-no').textContent = data.invoice_number;
            document.getElementById('sk-payment-method').textContent = payMethodShort;
            document.getElementById('sk-track-link').setAttribute('href', data.detail_url);

            // Receipt Modal
            document.getElementById('kw-invoice-no').textContent = data.invoice_number;
            document.getElementById('kw-order-code').textContent = data.order_code;
            document.getElementById('kw-qty').textContent = String(data.quantity || qtyInput.value);
            document.getElementById('kw-dpp').textContent = formatIdr(data.dpp);
            document.getElementById('kw-ship').textContent = formatIdr(data.shipping_cost);
            document.getElementById('kw-courier').textContent = '02. ' + data.courier_label;
            document.getElementById('kw-tax').textContent = formatIdr(data.ppn_amount + data.emeterai_amount - data.pph23_amount);
            document.getElementById('kw-grand-total').textContent = formatIdr(data.grand_total);
            document.getElementById('kw-payment-method-status').textContent = '• Status Pembayaran: Lunas 100% (Settled via ' + payMethodShort + ')';
            if (data.trx_ref) {
                document.getElementById('kw-trx-ref').textContent = 'Ref. Pembayaran: ' + data.trx_ref;
            }
            if (data.grand_total_words) {
                document.getElementById('kw-words').textContent = '"' + data.grand_total_words + '"';
            }
        }

        // Submit Order via Fetch (Real DB Save)
        const submitConfirmBtn = document.getElementById('rs-btn-submit-order');
        submitConfirmBtn.addEventListener('click', async function () {
            const cb = document.getElementById('rs-confirm-checkbox');
            if (!cb.checked) {
                alert('Silakan centang pernyataan persetujuan tata kelola BLU PNJ terlebih dahulu.');
                return;
            }

            const labelEl = document.getElementById('rs-submit-confirm-label');
            submitConfirmBtn.disabled = true;
            labelEl.textContent = 'Memproses Pesanan...';

            try {
                const form = document.getElementById('rs-checkout-form');
                const formData = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: formData,
                });

                const payload = await res.json();
                if (!res.ok) {
                    alert(payload.message || 'Gagal memproses pesanan. Periksa kembali isian formulir.');
                    return;
                }

                populateOrderModals(payload);
                const nextModal = payload.modal_target
                    || (payload.shipping_mode === 'manual'
                        ? (payload.payment_method === 'qris' ? 'qris' : 'va')
                        : 'proforma');
                window.rsOpenModal(nextModal);
            } catch (err) {
                alert('Terjadi kendala jaringan saat menyimpan pesanan.');
            } finally {
                submitConfirmBtn.disabled = false;
                labelEl.textContent = 'Ya, Konfirmasi & Buat Pesanan';
            }
        });

        // Shared Payment Verification Handler (VA & QRIS -> Real DB Settlement)
        async function executePaymentVerification(btnEl, labelEl) {
            if (!currentOrder || !currentOrder.pay_url) return;
            const originalLabel = labelEl.textContent;
            btnEl.disabled = true;
            labelEl.textContent = 'Memverifikasi Kas BLU...';

            try {
                const res = await fetch(currentOrder.pay_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({}),
                });
                const payload = await res.json();
                if (!res.ok) {
                    alert(payload.message || 'Verifikasi pembayaran gagal.');
                    return;
                }

                const isQris = (payload.payment_method || getOrderPaymentMethod()) === 'qris';
                const methodText = isQris ? 'QRIS Kas BLU PNJ' : 'Mandiri VA BLU';

                document.getElementById('sk-paid-at').textContent = payload.paid_at_label;
                document.getElementById('sk-trx-ref').textContent = payload.trx_ref;
                document.getElementById('sk-payment-method').textContent = methodText;
                document.getElementById('kw-paid-at').textContent = payload.paid_at_label;
                document.getElementById('kw-trx-ref').textContent = 'Ref. Pembayaran: ' + payload.trx_ref;
                document.getElementById('kw-payment-method-status').textContent = '• Status Pembayaran: Lunas 100% (Settled via ' + methodText + ')';
                document.getElementById('pf-status-text').textContent = 'LUNAS 100%';
                window.rsOpenModal('sukses');
            } catch (err) {
                alert('Gagal memverifikasi pembayaran Kas BLU.');
            } finally {
                btnEl.disabled = false;
                labelEl.textContent = originalLabel;
            }
        }

        const verifyVaBtn = document.getElementById('rs-btn-verify-payment');
        const verifyVaLabel = document.getElementById('rs-verify-btn-label');
        if (verifyVaBtn && verifyVaLabel) {
            verifyVaBtn.addEventListener('click', function () {
                executePaymentVerification(verifyVaBtn, verifyVaLabel);
            });
        }

        const verifyQrisBtn = document.getElementById('rs-btn-verify-qris');
        const verifyQrisLabel = document.getElementById('rs-verify-qris-label');
        if (verifyQrisBtn && verifyQrisLabel) {
            verifyQrisBtn.addEventListener('click', function () {
                executePaymentVerification(verifyQrisBtn, verifyQrisLabel);
            });
        }

        // Copy VA button
        document.getElementById('rs-copy-va-btn').addEventListener('click', function () {
            const va = document.getElementById('va-number-display').textContent.trim();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(va);
                this.textContent = 'Tersalin!';
                setTimeout(() => { this.textContent = 'Salin'; }, 1500);
            }
        });

        // Close on backdrop or ESC
        Object.values(modals).forEach(function (m) {
            if (!m) return;
            m.addEventListener('click', function (e) {
                if (e.target === m) window.rsCloseAllModals();
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') window.rsCloseAllModals();
        });

        // Initial render
        renderQrisSvg((currentOrder && currentOrder.qris_ref) || 'QRIS-BLU-PNJ-READY');
        recalcAll();
        if (initialModal && modals[initialModal] && currentOrder) {
            window.rsOpenModal(initialModal);
        }
    })();
</script>
@endpush
