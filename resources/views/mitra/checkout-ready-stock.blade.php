@extends('mitra.layouts.app')

@section('title', 'Checkout Ready Stock B2B — ' . $product->name)
@section('nav', 'katalog')
@section('search_placeholder', 'Cari produk atau layanan B2B lainnya...')

@php
    $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
    $picName = $mitra->name ?: 'Budi Santoso';
    $picPhone = $mitra->phone ?: '081298765432';
    $picEmail = $mitra->email ?: 'budi@inovasiteknologi.co.id';
    $companyAddress = $mitra->address ?: 'Kawasan Industri Jababeka, Cikarang';
    $npwp = $mitra->npwp ?: '0123456789012345';
    $maxStock = max(1, (int) $product->stock);
    $imageExists = $product->image_path && file_exists(public_path('storage/' . $product->image_path));

    $orderData = null;
    if ($activeOrder && $activeOrder->invoice) {
        $inv = $activeOrder->invoice;
        $firstOrdItem = $activeOrder->items->first();
        $orderData = [
            'id' => $activeOrder->id,
            'order_code' => $activeOrder->order_code,
            'status' => $activeOrder->status,
            'invoice_number' => $inv->invoice_number,
            'va_number' => $inv->va_number,
            'payment_method' => $inv->payment_method,
            'payment_status' => $inv->payment_status,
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
            'courier_label' => $activeMeta['courier_label'] ?? 'JNE Trucking (JTR)',
            'trx_ref' => 'TRX-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $activeOrder->id, 4, '0', STR_PAD_LEFT),
            'pay_url' => route('b2b.pesanan.bayar', $activeOrder->id),
            'detail_url' => route('b2b.pesanan.detail', $activeOrder->id),
        ];
    }
@endphp

@push('styles')
<style>
    @media print {
        #b2b-sidebar, header, footer, .no-print { display: none !important; }
        body { background: #ffffff !important; }
    }
</style>
@endpush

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
                <a href="{{ route('b2b.katalog') }}" class="hover:text-[#00877A]">Katalog Riset</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="font-semibold text-[#00877A]">Checkout Ready Stock</span>
            </nav>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Checkout Pembelian Langsung (Ready Stock)</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Pengadaan instrumen siap kirim BLU Politeknik Negeri Jakarta dengan skema <strong class="text-slate-700">100% Lunas</strong> dan faktur pajak resmi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                Stok Terverifikasi Gudang RTPU PNJ
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                <svg width="14" height="14" class="h-3.5 w-3.5 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Pengiriman Prioritas Industri
            </span>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- JALUR PENGIRIMAN SWITCHER (OTOMATIS VS MANUAL / NEGO ONGKIR)          --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200/80 bg-white px-4 py-3">
        <div class="flex items-center gap-2 text-xs">
            <span class="font-bold text-slate-800">Jalur Pengiriman B2B:</span>
            <span class="text-slate-500 hidden sm:inline">Pilih tarif ekspedisi otomatis atau ajukan penyesuaian tarif kargo manual dengan Admin RTPU.</span>
        </div>

        <div class="inline-flex rounded-lg border border-slate-200/80 bg-slate-50 p-1 text-xs">
            <button type="button" id="tab-mode-otomatis"
                    data-mode="otomatis"
                    class="rs-mode-tab inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-semibold transition active:scale-95 {{ $initialMode === 'otomatis' ? 'bg-[#00877A] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                Jalur Otomatis (JTR)
            </button>
            <button type="button" id="tab-mode-manual"
                    data-mode="manual"
                    class="rs-mode-tab inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-semibold transition active:scale-95 {{ $initialMode === 'manual' ? 'bg-[#00877A] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                Jalur Manual / Nego Ongkir
            </button>
        </div>
    </div>

    {{-- Banner Penyesuaian Tarif Kargo (Ditampilkan saat Mode Manual / Nego diterapkan) --}}
    <div id="rs-manual-applied-banner" class="{{ $initialMode === 'manual' ? '' : 'hidden' }} flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs">
        <div class="flex items-center gap-2.5">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                <svg width="14" height="14" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/></svg>
            </span>
            <div>
                <p class="font-bold text-emerald-900">
                    Penyesuaian Tarif Kargo Diterapkan
                    <span id="rs-manual-savings-badge" class="ml-1.5 rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white">TARIF NEGO RTPU</span>
                </p>
                <p class="text-[11px] text-emerald-800">
                    Nota penyesuaian <strong id="rs-nego-ref-label" class="tabular-nums">#INV-ADJ-ONGKIR-{{ now()->format('Y') }}-092</strong> disinkronkan dengan rincian checkout B2B.
                </p>
            </div>
        </div>
        <button type="button" id="rs-open-chat-from-banner"
                class="rounded-md border border-emerald-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100 active:scale-95">
            Ubah Tarif via Chat Admin
        </button>
    </div>

    {{-- Banner Pesanan Aktif jika sudah tersimpan di DB --}}
    @if ($orderData)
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
                        Status Pembayaran: <strong>{{ $orderData['payment_status'] === 'paid' ? 'LUNAS 100%' : 'Menunggu Pelunasan VA Mandiri BLU' }}</strong>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.rsOpenModal('proforma')"
                        class="rounded-lg border border-[#00877A]/30 bg-white px-3 py-1.5 text-[11px] font-semibold text-[#00877A] transition hover:bg-teal-50 active:scale-95">
                    Pratinjau Proforma
                </button>
                @if ($orderData['payment_status'] !== 'paid')
                    <button type="button" onclick="window.rsOpenModal('va')"
                            class="rounded-lg bg-[#00877A] px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#007266] active:scale-95">
                        Bayar via VA Sekarang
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
        <input type="hidden" name="shipping_mode" id="rs-input-shipping-mode" value="{{ $initialMode }}">
        <input type="hidden" name="courier_option" id="rs-input-courier-option" value="{{ $initialMode === 'manual' ? 'kargo_rekanan' : 'jne_jtr' }}">
        <input type="hidden" name="shipping_cost" id="rs-input-shipping-cost" value="{{ $initialMode === 'manual' ? 450000 : (int) $defaultAutoShipping }}">
        <input type="hidden" name="nego_reference" id="rs-input-nego-reference" value="{{ $initialMode === 'manual' ? '#INV-ADJ-ONGKIR-' . now()->format('Y') . '-092' : '' }}">

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- KOLOM KIRI: PRODUK + PENGIRIMAN + KETENTUAN --}}
            <div class="space-y-4 lg:col-span-8">
                {{-- Card 1: Ringkasan Produk & Bulk Order Qty --}}
                <section class="rounded-lg border border-slate-200/80 bg-white p-5 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                                <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Ringkasan Produk Ready Stock</h2>
                                <p class="text-[11px] text-slate-500">Unit Produksi &amp; Riset {{ $product->unit?->name ?? 'Workshop BLU PNJ' }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-md border border-teal-200 bg-[#E6F4F2] px-2.5 py-1 text-[11px] font-bold text-[#007266]">
                            <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                            Siap Kirim (Dispatch 1–2 Hari)
                        </span>
                    </div>

                    <div class="mt-4 flex flex-col gap-4 sm:flex-row">
                        <div class="relative h-28 w-full shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-900 sm:w-32">
                            @if ($imageExists)
                                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full flex-col justify-between bg-gradient-to-br from-slate-800 to-[#005a50] p-2.5 text-white">
                                    <span class="tabular-nums text-[10px] font-bold text-teal-200">{{ $product->code }}</span>
                                    <span class="text-[11px] font-bold leading-tight">PNJ LAB READY</span>
                                </div>
                            @endif
                            <span class="absolute bottom-1.5 right-1.5 rounded bg-slate-900/80 px-1.5 py-0.5 text-[9px] font-bold text-white">PNJ - LAB</span>
                        </div>

                        <div class="min-w-0 flex-1 space-y-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $product->name }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                    <span class="tabular-nums rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">SKU: {{ $product->code }}</span>
                                    <span>Kategori: <strong class="text-slate-700">{{ $product->category?->name }}</strong></span>
                                </div>
                            </div>

                            <p class="text-xs leading-relaxed text-slate-600">{{ $product->description }}</p>

                            <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-[#00877A]">
                                <span class="inline-flex items-center gap-1">
                                    <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                    1 Tahun Garansi BLU PNJ
                                </span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="inline-flex items-center gap-1">
                                    <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    Sertifikat Kalibrasi &amp; BAST Resmi
                                </span>
                            </div>

                            {{-- Bulk Order Quantity Control --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <label for="rs-qty-input" class="text-xs font-bold text-slate-700">Jumlah Unit (Bulk Order):</label>
                                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white">
                                        <button type="button" id="rs-qty-dec" class="h-8 w-8 text-sm font-bold text-slate-600 transition hover:bg-slate-50 active:scale-95">&minus;</button>
                                        <input type="number" id="rs-qty-input" name="quantity" value="{{ old('quantity', $initialQty) }}" min="1" max="{{ $maxStock }}"
                                               class="tabular-nums h-8 w-14 border-x border-slate-200 text-center text-xs font-bold text-slate-900 outline-none">
                                        <button type="button" id="rs-qty-inc" class="h-8 w-8 text-sm font-bold text-slate-600 transition hover:bg-slate-50 active:scale-95">+</button>
                                    </div>
                                    <span class="tabular-nums rounded-md bg-emerald-50 border border-emerald-200/80 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                        Tersedia {{ $product->stock }} Unit di Gudang
                                    </span>
                                </div>

                                <div class="text-right">
                                    <p class="text-[10px] font-medium text-slate-400">Tarif Komersial B2B</p>
                                    <p class="tabular-nums text-sm font-extrabold text-slate-900">
                                        Rp {{ number_format($product->price_b2b, 0, ',', '.') }} <span class="text-[11px] font-normal text-slate-400">/ Unit</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="mb-1 flex items-center justify-between text-[11px]">
                            <label for="rs-notes" class="font-semibold text-slate-700">Catatan Khusus Pengiriman / Penomoran Aset Perusahaan (Opsional)</label>
                            <span class="text-slate-400">Maks. 250 karakter</span>
                        </div>
                        <textarea id="rs-notes" name="notes" rows="2" maxlength="250"
                                  placeholder="Contoh: Mohon sertakan label Tagging Aset PT ITN pada kemasan peti kayu dan hubungi PIC 1 jam sebelum tiba di gerbang barat."
                                  class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">{{ old('notes') }}</textarea>
                    </div>
                </section>

                {{-- Card 2: Informasi Pengiriman, Kontak Penerima, & Opsi Ekspedisi --}}
                <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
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
                            {{ $initialMode === 'manual' ? 'Tarif Disesuaikan via Chat RTPU' : 'Tarif Otomatis Terintegrasi' }}
                        </span>
                    </div>

                    {{-- Toggle Alamat Utama vs Fasilitas Lain --}}
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <button type="button" id="rs-addr-primary-btn"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-[#00877A] bg-[#E6F4F2] px-3 py-1.5 font-semibold text-[#007266] transition active:scale-95">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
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

                    {{-- Opsi Ekspedisi (Otomatis vs Manual/Nego) --}}
                    <div class="space-y-2.5 border-t border-slate-100 pt-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-slate-800">Opsi Ekspedisi &amp; Penanganan Khusus Presisi</p>
                            <button type="button" id="rs-open-nego-btn"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#00877A] hover:underline">
                                <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                Nego Ongkir Manual dengan Admin RTPU
                            </button>
                        </div>

                        {{-- Opsi 1: Jalur Manual Kargo Rekanan (tampil prominen saat mode manual) --}}
                        <label id="rs-opt-kargo-rekanan"
                               class="{{ $initialMode === 'manual' ? '' : 'hidden' }} flex cursor-pointer items-start justify-between gap-3 rounded-lg border-2 border-[#00877A] bg-[#E6F4F2]/60 p-3.5 transition">
                            <div class="flex items-start gap-2.5">
                                <input type="radio" name="courier_radio" value="kargo_rekanan" {{ $initialMode === 'manual' ? 'checked' : '' }}
                                       class="mt-1 h-4 w-4 accent-[#00877A]">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold text-slate-900">Kargo Rekanan / Ekspedisi Pihak Ketiga</span>
                                        <span class="rounded bg-[#00877A] px-1.5 py-0.5 text-[10px] font-bold text-white">Tarif Manual via Chat RTPU</span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-600">
                                        Pengiriman menggunakan vendor logistik rekanan berdasarkan kesepakatan negosiasi dengan Admin Logistik RTPU PNJ.
                                    </p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[10px] font-semibold text-[#007266]">
                                        <span class="rounded bg-white px-2 py-0.5 border border-teal-200">Estimasi: 1–2 Hari Kerja</span>
                                        <span class="rounded bg-white px-2 py-0.5 border border-teal-200">Termasuk Packing Kayu &amp; BAST</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span id="rs-kargo-old-price" class="tabular-nums block text-[11px] text-slate-400 line-through">Rp 250.000</span>
                                <span id="rs-kargo-nego-price" class="tabular-nums text-sm font-extrabold text-[#00877A]">Rp 450.000</span>
                                <span id="rs-kargo-savings-text" class="block text-[10px] font-bold text-emerald-700">Tarif Disesuaikan</span>
                            </div>
                        </label>

                        {{-- Opsi 2: JNE Trucking (JTR) Otomatis --}}
                        <label id="rs-opt-jne-jtr"
                               class="flex cursor-pointer items-start justify-between gap-3 rounded-lg border p-3.5 transition {{ $initialMode === 'otomatis' ? 'border-2 border-[#00877A] bg-[#E6F4F2]/60' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                            <div class="flex items-start gap-2.5">
                                <input type="radio" name="courier_radio" value="jne_jtr" {{ $initialMode === 'otomatis' ? 'checked' : '' }}
                                       class="mt-1 h-4 w-4 accent-[#00877A]">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold text-slate-900">JNE Trucking (JTR)</span>
                                        <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white">Rekomendasi Otomatis</span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] font-medium text-slate-600">Estimasi Tiba: 2–3 Hari Kerja</p>
                                    <p class="mt-0.5 text-[11px] text-[#007266]">
                                        Sudah termasuk asuransi perlindungan instrumen presisi dan kemasan kargo kayu terstandarisasi.
                                    </p>
                                </div>
                            </div>
                            <span id="rs-jne-price-label" class="tabular-nums text-sm font-extrabold text-slate-900 shrink-0">
                                Rp {{ number_format($defaultAutoShipping, 0, ',', '.') }}
                            </span>
                        </label>

                        {{-- Opsi 3: Ambil Mandiri --}}
                        <label id="rs-opt-ambil-mandiri"
                               class="flex cursor-pointer items-start justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3.5 transition hover:bg-slate-50">
                            <div class="flex items-start gap-2.5">
                                <input type="radio" name="courier_radio" value="ambil_mandiri" class="mt-1 h-4 w-4 accent-[#00877A]">
                                <div>
                                    <span class="text-xs font-bold text-slate-900">Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)</span>
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        Hari kerja 09:00–16:00 WIB &bull; Menunjukkan Surat Tugas Perusahaan &amp; QR Pass B2B
                                    </p>
                                </div>
                            </div>
                            <span class="tabular-nums text-sm font-extrabold text-emerald-700 shrink-0">Rp 0 (Gratis)</span>
                        </label>
                    </div>
                </section>

                {{-- Card 3: Ketentuan BAST & Pajak --}}
                <section class="rounded-lg border border-slate-200/80 bg-white p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                            <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900">Ketentuan Serah Terima Barang &amp; Kesiapan Dokumen Pajak B2B</h3>
                            <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
                                Sesuai tata kelola Kas BLU Politeknik Negeri Jakarta, seluruh pengadaan menggunakan skema <strong class="text-slate-700">100% Lunas</strong> dan diserahkan lengkap dengan <strong class="text-slate-700">Berita Acara Serah Terima (BAST)</strong>, Faktur Pajak PPN 11%, {{ $isServiceOrLab ? 'PPh 23 (2%), ' : '' }}<strong class="text-slate-700">e-Meterai Rp 10.000</strong>, serta Kartu Garansi Laboratorium.
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- KOLOM KANAN: RINGKASAN PEMBAYARAN STICKY --}}
            <div class="space-y-4 lg:col-span-4">
                <section class="sticky top-20 rounded-lg border border-slate-200/80 bg-white p-5 space-y-4 transition-all duration-300 hover:shadow-md">
                    <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Rincian Pembayaran</h2>
                            <p class="text-[11px] text-slate-500">Faktur Resmi Badan Layanan Umum (BLU)</p>
                        </div>
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">100% Lunas</span>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Harga Katalog (<span id="rs-sum-qty" class="tabular-nums font-semibold">{{ $initialQty }}</span> Unit)</span>
                            <span id="rs-sum-dpp" class="tabular-nums font-bold text-slate-900">
                                Rp {{ number_format($taxBreakdown['dpp'], 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600">
                            <span id="rs-sum-shipping-label">Ongkos Kirim (Otomatis)</span>
                            <span id="rs-sum-shipping" class="tabular-nums font-bold text-slate-900">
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
                                <p class="text-[10px] text-slate-400">Termasuk pajak &amp; dokumen BAST</p>
                            </div>
                            <span id="rs-sum-grand-total" class="tabular-nums text-xl font-extrabold text-[#00877A]">
                                Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Metode Pembayaran --}}
                    <div class="space-y-2 border-t border-slate-100 pt-3">
                        <p class="text-[11px] font-bold tracking-wide text-slate-700 uppercase">Skema &amp; Metode Pembayaran B2B</p>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border-2 border-[#00877A] bg-[#E6F4F2]/50 p-3 text-xs">
                            <input type="radio" name="payment_method" value="va_mandiri_blu" checked class="mt-0.5 h-4 w-4 accent-[#00877A]">
                            <div>
                                <p class="font-bold text-slate-900">Mandiri Virtual Account (BLU)</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Pembayaran 100% Lunas (Verifikasi Otomatis)</p>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-3 text-xs hover:bg-slate-50">
                            <input type="radio" name="payment_method" value="qris" class="mt-0.5 h-4 w-4 accent-[#00877A]">
                            <div>
                                <p class="font-bold text-slate-900">QRIS Kas BLU PNJ</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Pembayaran instan lintas bank &amp; e-wallet</p>
                            </div>
                        </label>
                    </div>

                    <button type="button" id="rs-btn-open-confirm"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#007266] active:scale-95">
                        <span id="rs-submit-btn-text">Buat Pesanan &rarr;</span>
                    </button>

                    <p class="text-center text-[10px] leading-relaxed text-slate-400">
                        Dengan menekan tombol di atas, perusahaan menyetujui penerbitan Invoice Resmi BLU PNJ (100% Lunas) dan penandatanganan BAST fisik/digital saat serah terima.
                    </p>

                    <div class="space-y-1.5 border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                        <div class="flex items-center gap-2">
                            <svg width="14" height="14" class="h-3.5 w-3.5 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span>Transaksi dilindungi Rekening Resmi BLU PNJ</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg width="14" height="14" class="h-3.5 w-3.5 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/></svg>
                            <span>Terintegrasi Sistem Kas PNBP Kemenkeu RI</span>
                        </div>
                    </div>
                </section>

                {{-- Card Penyesuaian Tarif Ongkos Kirim (05A-1 -> 05B-1) --}}
                <section class="rounded-lg border border-slate-200/80 bg-white p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-start gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[#00877A]">
                                <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold text-slate-900">Penyesuaian Tarif Ongkos Kirim?</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Diskusikan opsi kargo rekanan atau pengiriman manual dengan Admin RTPU.</p>
                            </div>
                        </div>
                        <button type="button" id="rs-open-chat-card-btn"
                                class="shrink-0 rounded-lg border border-[#00877A]/30 bg-[#E6F4F2] px-2.5 py-1.5 text-[11px] font-bold text-[#00877A] transition hover:bg-teal-100 active:scale-95">
                            Chat Admin
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </form>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 1 (05A-2): KONFIRMASI PEMESANAN LANGSUNG (READY STOCK)              --}}
{{-- ========================================================================= --}}
<div id="rs-modal-confirm" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl">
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
                        <p class="font-bold text-[#00877A]">Mandiri VA (Lunas 100%)</p>
                        <p id="mc-courier" class="text-slate-500">JNE Trucking (JTR)</p>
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
{{-- MODAL 2 (05A-3): PROFORMA INVOICE RESMI B2B                               --}}
{{-- ========================================================================= --}}
<div id="rs-modal-proforma" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white shadow-xl">
        <div class="flex items-center justify-between bg-[#00877A] px-5 py-3 text-white">
            <div class="flex items-center gap-2 text-xs">
                <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                <div>
                    <p class="font-bold tracking-wide uppercase">Dokumen Resmi Tata Kelola Keuangan BLU Politeknik Negeri Jakarta</p>
                    <p class="text-[10px] text-teal-100">Faktur Tagihan Proforma B2B &bull; Terdaftar pada SIM-Keuangan PNBP Kemenkeu RI</p>
                </div>
            </div>
            <button type="button" onclick="window.rsCloseAllModals()" class="rounded p-1 text-white/80 hover:bg-white/10 hover:text-white">&times;</button>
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
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[10px] font-bold text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span id="pf-status-text">MENUNGGU PEMBAYARAN</span>
                    </span>
                    <p class="mt-1 text-[10px] font-semibold text-slate-400 uppercase">Nomor Proforma Invoice</p>
                    <p id="pf-invoice-no" class="tabular-nums text-base font-extrabold text-slate-900">{{ $orderData['invoice_number'] ?? '-' }}</p>
                    <p class="text-[11px] text-rose-600 font-semibold">Jatuh Tempo: <span id="pf-due-at">{{ $orderData['due_at_label'] ?? '-' }}</span></p>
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
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Referensi Pengadaan &amp; Pengiriman</p>
                    <div class="flex justify-between text-[11px]">
                        <span class="text-slate-500">Kode Pesanan / PO:</span>
                        <span id="pf-order-code" class="tabular-nums font-bold text-slate-800">{{ $orderData['order_code'] ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between text-[11px]">
                        <span class="text-slate-500">Kategori Transaksi:</span>
                        <span class="font-semibold text-slate-800">Pengadaan Langsung Ready Stock</span>
                    </div>
                    <div class="flex justify-between text-[11px]">
                        <span class="text-slate-500">Skema Distribusi:</span>
                        <span id="pf-courier" class="font-semibold text-[#00877A]">{{ $orderData['courier_label'] ?? 'JNE Trucking (JTR)' }}</span>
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
                                <p id="pf-ship-name" class="font-bold text-slate-900">{{ $orderData['courier_label'] ?? 'JNE Trucking (JTR)' }}</p>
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
                    <p class="mt-1 leading-relaxed">
                        Faktur ini merupakan dokumen penagihan sah berbasis Tarif Komersial BLU PNJ (100% Lunas). Pembayaran wajib disetorkan melalui Virtual Account resmi instansi untuk penerbitan BAST elektronik &amp; faktur pajak.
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
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Unduh / Cetak Proforma (PDF)
                </button>
                <button type="button" onclick="window.rsOpenModal('va')"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                    Lanjut ke Pembayaran Virtual Account (VA) &rarr;
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 3 (05A-4 / 05B-3): PEMBAYARAN VIRTUAL ACCOUNT MANDIRI BLU           --}}
{{-- ========================================================================= --}}
<div id="rs-modal-va" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">ESCROW BLU PNJ</span>
                    <span class="text-[11px] font-medium text-slate-400">&bull; Protokol Keuangan Resmi</span>
                </div>
                <h3 class="mt-1 text-base font-extrabold text-slate-900">Selesaikan Pembayaran Anda</h3>
                <p class="text-[11px] text-slate-500">No. Tagihan: <strong id="va-invoice-no" class="tabular-nums text-slate-800">{{ $orderData['invoice_number'] ?? '-' }}</strong> &bull; Pelunasan 100% Ready Stock</p>
            </div>
            <button type="button" onclick="window.rsCloseAllModals()" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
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
                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Verifikasi Otomatis</span>
            </div>

            <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Nomor Virtual Account</p>
                    <p id="va-number-display" class="tabular-nums text-lg font-extrabold tracking-wide text-slate-900">{{ $orderData['va_number'] ?? '8941202600000001' }}</p>
                </div>
                <button type="button" id="rs-copy-va-btn"
                        class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 active:scale-95">
                    Salin
                </button>
            </div>

            <p class="text-[11px] text-emerald-700 flex items-center gap-1.5">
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

        {{-- Petunjuk Pembayaran Accordion --}}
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

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 pt-1">
            <button type="button" id="rs-btn-verify-payment"
                    class="flex items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                <span id="rs-verify-btn-label">Cek Status Pembayaran</span>
            </button>
            <button type="button" onclick="window.print()"
                    class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                Unduh Panduan (PDF)
            </button>
        </div>
        <div class="text-center">
            <a id="va-pay-later-link" href="{{ $orderData['detail_url'] ?? route('b2b.pesanan.index') }}" class="text-[11px] font-semibold text-slate-500 hover:text-[#00877A] hover:underline">
                Nanti Saja / Bayar Lewat Daftar Tagihan
            </a>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 4 (05A-5 / 05B-4): PEMBAYARAN BERHASIL DIVERIFIKASI                 --}}
{{-- ========================================================================= --}}
<div id="rs-modal-sukses" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="w-full max-w-md rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl space-y-4 text-center">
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
                    <p class="font-semibold text-slate-800">Mandiri VA BLU</p>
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
{{-- MODAL 5 (05A-6 / 05B-5): PRATINJAU KUITANSI SAH BLU PNJ                   --}}
{{-- ========================================================================= --}}
<div id="rs-modal-kuitansi" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
    <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-slate-200/80 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-3 no-print">
            <div class="flex items-center gap-2 text-xs">
                <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">SAH &amp; TERVERIFIKASI</span>
                <span class="font-bold text-slate-800">Pratinjau Kuitansi Sah BLU PNJ</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()"
                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 active:scale-95">
                    Cetak / Unduh PDF
                </button>
                <button type="button" onclick="window.rsCloseAllModals()" class="rounded p-1 text-slate-400 hover:bg-slate-200 hover:text-slate-700">&times;</button>
            </div>
        </div>

        <div class="p-6 space-y-4 text-xs">
            <div class="flex items-start justify-between border-b-2 border-[#00877A] pb-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-[#00877A] text-white">
                        <svg width="22" height="22" class="h-5.5 w-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/></svg>
                    </span>
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p>
                        <h4 class="text-base font-extrabold text-[#00877A]">POLITEKNIK NEGERI JAKARTA</h4>
                        <p class="text-[11px] font-semibold text-slate-700">Badan Layanan Umum (BLU) &mdash; Unit Layanan RTPU &amp; Inkubasi Bisnis</p>
                    </div>
                </div>
                <div class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-center">
                    <p class="text-[9px] font-bold text-slate-500">SIMKEU-BLU</p>
                    <p class="tabular-nums text-[10px] font-extrabold text-[#00877A]">QR VERIFIED</p>
                </div>
            </div>

            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold tracking-wider text-[#00877A] uppercase">Bukti Penerimaan Kas Negara (PNBP)</p>
                    <h5 class="text-lg font-extrabold text-slate-900">KUITANSI TANDA TERIMA PEMBAYARAN SAH</h5>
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

            <div class="space-y-2 rounded-lg border border-slate-200/80 bg-slate-50/50 p-3.5 text-xs">
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-slate-500">Telah Diterima Dari</span>
                    <span class="col-span-2 font-bold text-slate-900">{{ $companyName }} (PIC: {{ $picName }})</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-slate-500">Untuk Keperluan</span>
                    <span class="col-span-2 text-slate-700">Pelunasan 100% Pengadaan Langsung Ready Stock {{ $product->name }} (SKU: {{ $product->code }}) beserta layanan pengiriman &amp; dokumen BAST.</span>
                </div>
                <div class="grid grid-cols-3 gap-2 items-center">
                    <span class="text-slate-500">Uang Sejumlah</span>
                    <span id="kw-words" class="col-span-2 rounded bg-[#E6F4F2] px-2.5 py-1.5 font-bold italic text-[#007266]">
                        "{{ isset($orderData) ? 'Pelunasan Resmi BLU Politeknik Negeri Jakarta' : '-' }}"
                    </span>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200/80 p-3.5 space-y-2">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Rincian Item Finansial PNBP</p>
                <div class="flex justify-between">
                    <span>01. {{ $product->name }} (<span id="kw-qty" class="tabular-nums">{{ $orderData['quantity'] ?? $initialQty }}</span> Unit)</span>
                    <span id="kw-dpp" class="tabular-nums font-bold">Rp {{ number_format($orderData['dpp'] ?? $taxBreakdown['dpp'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span id="kw-courier">02. {{ $orderData['courier_label'] ?? 'Pengiriman Kargo' }}</span>
                    <span id="kw-ship" class="tabular-nums font-bold">Rp {{ number_format($orderData['shipping_cost'] ?? $taxBreakdown['shipping_cost'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-500">
                    <span>PPN 11% + e-Meterai PERURI {{ $isServiceOrLab ? '− PPh 23 (2%)' : '' }}</span>
                    <span id="kw-tax" class="tabular-nums font-semibold">
                        Rp {{ number_format(($orderData['ppn_amount'] ?? $taxBreakdown['ppn_amount']) + ($orderData['emeterai_amount'] ?? 10000) - ($orderData['pph23_amount'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex items-center justify-between border-t border-slate-200 pt-2.5">
                    <div>
                        <p class="font-bold text-slate-900">TOTAL DANA DITERIMA KAS BLU</p>
                        <p class="text-[10px] font-bold text-emerald-700">&bull; Status Pembayaran: Lunas 100% (Settled)</p>
                    </div>
                    <span id="kw-grand-total" class="tabular-nums text-lg font-extrabold text-[#00877A]">
                        Rp {{ number_format($orderData['grand_total'] ?? $taxBreakdown['grand_total'], 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- LIVE CHAT DRAWER (05B-1): NEGOSIASI TARIF ONGKIR MANUAL DENGAN ADMIN RTPU --}}
{{-- ========================================================================= --}}
<div id="rs-chat-drawer" class="fixed right-5 bottom-5 z-40 hidden w-full max-w-sm overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-[#00877A] px-4 py-3 text-white">
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-xs font-bold">BS</span>
            <div>
                <p class="text-xs font-bold">Bambang Sujarwo, S.T. <span class="ml-1 rounded bg-emerald-400/25 px-1.5 py-0.5 text-[9px] uppercase">Online</span></p>
                <p class="text-[10px] text-teal-100">Admin Logistik &amp; Ekspedisi RTPU PNJ</p>
            </div>
        </div>
        <button type="button" id="rs-close-chat-btn" class="rounded p-1 text-white/80 hover:bg-white/10 hover:text-white">&times;</button>
    </div>

    <div id="rs-chat-messages" class="max-h-60 space-y-2.5 overflow-y-auto bg-slate-50 p-3.5 text-[11px]">
        <div class="rounded-lg border border-teal-200/70 bg-white p-2.5">
            <p class="text-[10px] font-bold text-[#00877A] uppercase">Konteks Pesanan Tersemat</p>
            <p class="mt-0.5 font-semibold text-slate-800">{{ $product->name }} &bull; {{ $companyAddress }}</p>
        </div>
        <div class="rounded-lg bg-white border border-slate-200 p-2.5 text-slate-700 shadow-2xs">
            <p>Halo <strong>{{ $picName }}</strong>! Ada yang bisa kami bantu terkait opsi ekspedisi kargo rekanan atau penyesuaian tarif pengiriman manual?</p>
        </div>
    </div>

    <div class="border-t border-slate-200 bg-white p-3 space-y-2.5">
        <div>
            <p class="mb-1.5 text-[10px] font-bold text-slate-500 uppercase">Terapkan Kesepakatan Tarif Ongkir:</p>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" data-nego-cost="450000" data-nego-courier="kargo_rekanan"
                        class="rs-nego-chip rounded-full border border-[#00877A] bg-[#E6F4F2] px-2.5 py-1 text-[10px] font-bold text-[#007266] transition hover:bg-teal-100 active:scale-95">
                    Kargo Rekanan (Rp 450.000)
                </button>
                <button type="button" data-nego-cost="0" data-nego-courier="ambil_mandiri"
                        class="rs-nego-chip rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                    Pick-Up Mandiri (Rp 0)
                </button>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <input type="number" id="rs-custom-nego-input" min="0" step="10000" value="450000"
                   placeholder="Nominal ongkir manual (Rp)"
                   class="tabular-nums h-8 flex-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-semibold text-slate-800 outline-none focus:border-[#00877A] focus:bg-white">
            <button type="button" id="rs-apply-custom-nego"
                    class="h-8 rounded-lg bg-[#00877A] px-3 text-[11px] font-bold text-white transition hover:bg-[#007266] active:scale-95">
                Terapkan
            </button>
        </div>
    </div>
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

        const qtyInput = document.getElementById('rs-qty-input');
        const decBtn = document.getElementById('rs-qty-dec');
        const incBtn = document.getElementById('rs-qty-inc');
        const modeInput = document.getElementById('rs-input-shipping-mode');
        const courierInput = document.getElementById('rs-input-courier-option');
        const shipCostInput = document.getElementById('rs-input-shipping-cost');
        const negoRefInput = document.getElementById('rs-input-nego-reference');

        const tabOtomatis = document.getElementById('tab-mode-otomatis');
        const tabManual = document.getElementById('tab-mode-manual');
        const manualBanner = document.getElementById('rs-manual-applied-banner');
        const modePill = document.getElementById('rs-mode-status-pill');
        const optKargo = document.getElementById('rs-opt-kargo-rekanan');
        const optJne = document.getElementById('rs-opt-jne-jtr');
        const optMandiri = document.getElementById('rs-opt-ambil-mandiri');
        const chatDrawer = document.getElementById('rs-chat-drawer');

        function formatIdr(val) {
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }

        function getAutoJneRate(qty) {
            if (qty >= 10) return 450000;
            if (qty >= 5) return 350000;
            return 250000;
        }

        function recalcAll() {
            let qty = parseInt(qtyInput.value, 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            if (qty > maxStock) qty = maxStock;
            qtyInput.value = qty;

            const autoRate = getAutoJneRate(qty);
            document.getElementById('rs-jne-price-label').textContent = formatIdr(autoRate);
            document.getElementById('rs-kargo-old-price').textContent = formatIdr(autoRate);

            const mode = modeInput.value;
            const courier = courierInput.value;
            let shippingCost = 0;

            if (courier === 'ambil_mandiri') {
                shippingCost = 0;
            } else if (mode === 'manual') {
                shippingCost = Math.max(0, parseFloat(shipCostInput.value) || 0);
            } else {
                shippingCost = autoRate;
                shipCostInput.value = shippingCost;
            }

            const dpp = unitPrice * qty;
            const dppNet = dpp + shippingCost;
            const ppn = Math.round(dppNet * 0.11);
            const pph23 = isServiceOrLab ? Math.round(dppNet * 0.02) : 0;
            const grandTotal = dppNet + ppn - pph23 + emeterai;

            document.getElementById('rs-sum-qty').textContent = String(qty);
            document.getElementById('rs-sum-dpp').textContent = formatIdr(dpp);
            document.getElementById('rs-sum-shipping').textContent = formatIdr(shippingCost);
            document.getElementById('rs-sum-shipping-label').textContent = courier === 'ambil_mandiri'
                ? 'Ongkos Kirim (Ambil Mandiri)'
                : (mode === 'manual' ? 'Ongkos Kirim (Tarif Manual Nego)' : 'Ongkos Kirim (JNE JTR Otomatis)');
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
                ? 'Ambil Mandiri (Rp 0)'
                : (mode === 'manual' ? 'Kargo Rekanan (Tarif Nego ' + formatIdr(shippingCost) + ')' : 'JNE Trucking (JTR)');
        }

        function setMode(mode) {
            modeInput.value = mode;
            const isManual = mode === 'manual';

            tabOtomatis.classList.toggle('bg-[#00877A]', !isManual);
            tabOtomatis.classList.toggle('text-white', !isManual);
            tabOtomatis.classList.toggle('text-slate-600', isManual);

            tabManual.classList.toggle('bg-[#00877A]', isManual);
            tabManual.classList.toggle('text-white', isManual);
            tabManual.classList.toggle('text-slate-600', !isManual);

            manualBanner.classList.toggle('hidden', !isManual);
            optKargo.classList.toggle('hidden', !isManual);
            modePill.textContent = isManual ? 'Tarif Disesuaikan via Chat RTPU' : 'Tarif Otomatis Terintegrasi';

            if (isManual) {
                courierInput.value = 'kargo_rekanan';
                document.querySelector('input[name="courier_radio"][value="kargo_rekanan"]').checked = true;
                if (!shipCostInput.value || parseFloat(shipCostInput.value) === 250000) {
                    shipCostInput.value = document.getElementById('rs-custom-nego-input').value || 450000;
                }
                document.getElementById('rs-kargo-nego-price').textContent = formatIdr(parseFloat(shipCostInput.value) || 0);
                negoRefInput.value = '#INV-ADJ-ONGKIR-{{ now()->format('Y') }}-092';
                document.getElementById('rs-submit-btn-text').textContent = 'Buat Pesanan & Lanjut VA →';
            } else {
                courierInput.value = 'jne_jtr';
                document.querySelector('input[name="courier_radio"][value="jne_jtr"]').checked = true;
                negoRefInput.value = '';
                document.getElementById('rs-submit-btn-text').textContent = 'Buat Pesanan →';
            }

            recalcAll();
        }

        tabOtomatis.addEventListener('click', () => setMode('otomatis'));
        tabManual.addEventListener('click', () => setMode('manual'));

        document.querySelectorAll('input[name="courier_radio"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                courierInput.value = this.value;
                recalcAll();
            });
        });

        decBtn.addEventListener('click', () => { qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1); recalcAll(); });
        incBtn.addEventListener('click', () => { qtyInput.value = Math.min(maxStock, (parseInt(qtyInput.value, 10) || 1) + 1); recalcAll(); });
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

        // Live Chat Negotiation Drawer
        function openChat() { chatDrawer.classList.remove('hidden'); }
        function closeChat() { chatDrawer.classList.add('hidden'); }
        document.getElementById('rs-open-nego-btn').addEventListener('click', function () { setMode('manual'); openChat(); });
        document.getElementById('rs-open-chat-card-btn').addEventListener('click', function () { setMode('manual'); openChat(); });
        document.getElementById('rs-open-chat-from-banner').addEventListener('click', openChat);
        document.getElementById('rs-close-chat-btn').addEventListener('click', closeChat);

        function applyNegotiatedCost(cost, courier) {
            setMode('manual');
            courierInput.value = courier;
            shipCostInput.value = cost;
            document.getElementById('rs-custom-nego-input').value = cost;
            document.getElementById('rs-kargo-nego-price').textContent = formatIdr(cost);
            const targetRadio = document.querySelector('input[name="courier_radio"][value="' + courier + '"]');
            if (targetRadio) targetRadio.checked = true;

            const log = document.getElementById('rs-chat-messages');
            const msg = document.createElement('div');
            msg.className = 'rounded-lg bg-[#00877A] p-2.5 text-white ml-6';
            msg.textContent = 'Tarif disepakati: ' + formatIdr(cost) + ' telah disinkronkan ke rincian checkout B2B.';
            log.appendChild(msg);
            log.scrollTop = log.scrollHeight;
            recalcAll();
        }

        document.querySelectorAll('.rs-nego-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                applyNegotiatedCost(parseInt(this.dataset.negoCost, 10) || 0, this.dataset.negoCourier || 'kargo_rekanan');
            });
        });
        document.getElementById('rs-apply-custom-nego').addEventListener('click', function () {
            const val = Math.max(0, parseInt(document.getElementById('rs-custom-nego-input').value, 10) || 0);
            applyNegotiatedCost(val, val === 0 ? 'ambil_mandiri' : 'kargo_rekanan');
        });

        // Modals controller
        const modals = {
            confirm: document.getElementById('rs-modal-confirm'),
            proforma: document.getElementById('rs-modal-proforma'),
            va: document.getElementById('rs-modal-va'),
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
            target.classList.remove('hidden');
            target.classList.add('flex');
        };

        document.getElementById('rs-btn-open-confirm').addEventListener('click', function () {
            const form = document.getElementById('rs-checkout-form');
            if (!form.reportValidity()) return;
            recalcAll();
            window.rsOpenModal('confirm');
        });

        function populateOrderModals(data) {
            currentOrder = data;
            document.getElementById('pf-invoice-no').textContent = data.invoice_number;
            document.getElementById('pf-due-at').textContent = data.due_at_label;
            document.getElementById('pf-order-code').textContent = data.order_code;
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

            document.getElementById('va-invoice-no').textContent = data.invoice_number;
            document.getElementById('va-due-at').textContent = 'Jatuh tempo: ' + data.due_at_label;
            document.getElementById('va-number-display').textContent = data.va_number;
            document.getElementById('va-grand-total').textContent = formatIdr(data.grand_total);
            document.getElementById('va-pay-later-link').setAttribute('href', data.detail_url);

            document.getElementById('sk-grand-total').textContent = formatIdr(data.grand_total);
            document.getElementById('sk-invoice-no').textContent = data.invoice_number;
            document.getElementById('sk-track-link').setAttribute('href', data.detail_url);

            document.getElementById('kw-invoice-no').textContent = data.invoice_number;
            document.getElementById('kw-order-code').textContent = data.order_code;
            document.getElementById('kw-dpp').textContent = formatIdr(data.dpp);
            document.getElementById('kw-ship').textContent = formatIdr(data.shipping_cost);
            document.getElementById('kw-courier').textContent = '02. ' + data.courier_label;
            document.getElementById('kw-tax').textContent = formatIdr(data.ppn_amount + data.emeterai_amount - data.pph23_amount);
            document.getElementById('kw-grand-total').textContent = formatIdr(data.grand_total);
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
                window.rsOpenModal(payload.shipping_mode === 'manual' ? 'va' : 'proforma');
            } catch (err) {
                alert('Terjadi kendala jaringan saat menyimpan pesanan.');
            } finally {
                submitConfirmBtn.disabled = false;
                labelEl.textContent = 'Ya, Konfirmasi & Buat Pesanan';
            }
        });

        // Verify VA Payment via Fetch (Real DB Payment Verification)
        const verifyBtn = document.getElementById('rs-btn-verify-payment');
        verifyBtn.addEventListener('click', async function () {
            if (!currentOrder || !currentOrder.pay_url) return;
            const labelEl = document.getElementById('rs-verify-btn-label');
            verifyBtn.disabled = true;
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

                document.getElementById('sk-paid-at').textContent = payload.paid_at_label;
                document.getElementById('sk-trx-ref').textContent = payload.trx_ref;
                document.getElementById('kw-paid-at').textContent = payload.paid_at_label;
                document.getElementById('pf-status-text').textContent = 'LUNAS 100%';
                window.rsOpenModal('sukses');
            } catch (err) {
                alert('Gagal memverifikasi pembayaran VA.');
            } finally {
                verifyBtn.disabled = false;
                labelEl.textContent = 'Cek Status Pembayaran';
            }
        });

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

        recalcAll();
        if (initialModal && modals[initialModal] && currentOrder) {
            window.rsOpenModal(initialModal);
        }
    })();
</script>
@endpush
