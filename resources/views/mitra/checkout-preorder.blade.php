@extends('mitra.layouts.app')

@section('title', ($submittedOrder ? 'Pengajuan Pre-Order Terkirim — ' : 'Checkout Pre-Order B2B — ') . $product->name)
@section('nav', 'katalog')
@section('search_placeholder', 'Cari produk atau layanan B2B lainnya...')

@php
    $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
    $picName = $mitra->name ?: 'Budi Santoso';
    $picPhone = $mitra->phone ?: '081298765432';
    $picEmail = $mitra->email ?: 'budi@inovasiteknologi.co.id';
    $companyAddress = $mitra->address ?: 'Kawasan Industri Jababeka, Cikarang';
    $nib = $mitra->nib ?: '1234567890123';
    $npwp = $mitra->npwp ?: '0123456789012345';
    $imageExists = $product->image_path && file_exists(public_path('storage/' . $product->image_path));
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
@if ($submittedOrder)
    {{-- ===================================================================== --}}
    {{-- STATE 06c: SUKSES PENGAJUAN PRE-ORDER B2B                             --}}
    {{-- ===================================================================== --}}
    @php
        $subItem = $submittedOrder->items->first();
        $subQty = (int) ($subItem?->quantity ?? 1);
    @endphp
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 no-print">
            <nav class="flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A]">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <a href="{{ route('b2b.katalog') }}" class="hover:text-[#00877A]">Katalog Riset</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="font-semibold text-[#00877A]">Status Pengajuan Sukses</span>
            </nav>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                BLU Resmi PNJ Terintegrasi
            </span>
        </div>

        {{-- Hero Banner Sukses --}}
        <section class="rounded-lg border border-slate-200/80 bg-white p-5 transition-all duration-300 hover:shadow-md">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#E6F4F2] text-[#00877A]">
                        <svg width="24" height="24" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 font-bold text-emerald-700">Pengajuan Berhasil Disimpan</span>
                            <span class="tabular-nums text-slate-400">{{ $submittedOrder->created_at?->locale('id')->translatedFormat('d F Y, H:i') }} WIB</span>
                        </div>
                        <h1 class="mt-1.5 text-xl font-extrabold tracking-tight text-slate-900">Pengajuan Pre-Order Berhasil Dikirim!</h1>
                        <p class="mt-1 max-w-2xl text-xs leading-relaxed text-slate-500">
                            Permohonan Pre-Order Make-to-Order produk riset inovasi Anda telah berhasil dicatat ke dalam antrean sistem RTPU (Riset Terapan &amp; Pelayanan Usaha) Politeknik Negeri Jakarta.
                        </p>
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-4 py-3 text-right">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Nomor Registrasi Sistem</p>
                    <div class="mt-1 flex items-center justify-end gap-2">
                        <span id="po-success-code" class="tabular-nums rounded-md border border-[#00877A]/30 bg-white px-2.5 py-1 text-sm font-extrabold text-[#00877A]">
                            {{ $submittedOrder->order_code }}
                        </span>
                        <button type="button" id="po-copy-code-btn"
                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-100 active:scale-95 no-print">
                            Salin
                        </button>
                    </div>
                    <p class="mt-1 text-[10px] text-slate-400">Tercatat otomatis di server RTPU PNJ</p>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-4 no-print">
                <a href="{{ route('b2b.pesanan.detail', $submittedOrder->id) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                    Lihat Status di Status Pesanan
                </a>
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-95">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Unduh Bukti Pengajuan (PDF)
                </button>
                <a href="{{ route('b2b.katalog') }}"
                   class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 transition hover:text-[#00877A] ml-auto">
                    &larr; Kembali ke Katalog Riset
                </a>
            </div>
        </section>

        {{-- Detail Langkah Alur & Ringkasan --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Kiri: 4 Tahap Pemenuhan --}}
            <section class="rounded-lg border border-slate-200/80 bg-white p-5 lg:col-span-7 space-y-4 transition-all duration-300 hover:shadow-md">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold text-slate-900">Langkah Alur Selanjutnya (What Happens Next)</h2>
                    <span class="rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">4 Tahap Pemenuhan</span>
                </div>

                <div class="space-y-3 text-xs">
                    {{-- Tahap 1 --}}
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00877A] text-white">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-teal-200/80 bg-[#E6F4F2]/40 p-3">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-slate-900">Tahap 1: Pengajuan Diterima</p>
                                <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Selesai</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-600">Formulir dan spesifikasi teknis Make-to-Order telah masuk sistem antrean server RTPU PNJ.</p>
                        </div>
                    </div>

                    {{-- Tahap 2 --}}
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-amber-400 bg-amber-50 text-amber-700">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border-2 border-amber-300 bg-amber-50/50 p-3">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-slate-900">Tahap 2: Verifikasi Kapasitas Manufaktur</p>
                                <span class="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Sedang Diproses</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-600">Peninjauan kelayakan produksi oleh Admin RTPU &amp; Kepala Bengkel Unit {{ $product->unit?->name }} Politeknik Negeri Jakarta.</p>
                            <p class="mt-2 rounded bg-white px-2.5 py-1 text-[10px] font-semibold text-amber-800 border border-amber-200">
                                Estimasi durasi peninjauan: Maks. 1×24 Jam Kerja
                            </p>
                        </div>
                    </div>

                    {{-- Tahap 3 --}}
                    <div class="flex items-start gap-3 opacity-75">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-slate-400">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-slate-700">Tahap 3: Penerbitan Invoice Resmi (100% Lunas)</p>
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Mendatang</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500">Dokumen invoice pelunasan penuh 100% beserta PPN 11%, e-Meterai, dan VA Mandiri BLU diterbitkan.</p>
                        </div>
                    </div>

                    {{-- Tahap 4 --}}
                    <div class="flex items-start gap-3 opacity-75">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-slate-400">
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                        </span>
                        <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-slate-700">Tahap 4: Konfirmasi Pembayaran &amp; Mulai Fabrikasi</p>
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Mendatang</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500">Setelah pelunasan diverifikasi, unit riset PNJ memulai perakitan, uji fungsi, dan penerbitan BAST.</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Kanan: Ringkasan Pesanan & Helpdesk --}}
            <div class="space-y-4 lg:col-span-5">
                <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3 text-xs transition-all duration-300 hover:shadow-md">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="text-sm font-bold text-slate-900">Ringkasan Pesanan Riset B2B</h2>
                        <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">Make-to-Order</span>
                    </div>

                    <div>
                        <p class="font-bold text-slate-900">{{ $product->name }}</p>
                        <p class="text-[11px] text-slate-500">{{ $product->unit?->name }} &bull; <span class="tabular-nums">{{ $product->code }}</span></p>
                    </div>

                    <div class="space-y-1.5 border-t border-slate-100 pt-2.5 text-[11px]">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Mitra Pemesan</span>
                            <span class="font-bold text-slate-800">{{ $companyName }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Kuantitas &amp; Skema</span>
                            <span class="tabular-nums font-bold text-slate-800">{{ $subQty }} Unit &bull; Pre-Order MTO</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Estimasi Pengerjaan</span>
                            <span class="tabular-nums font-semibold text-[#00877A]">{{ $submittedOrder->estimasi_hari ?? 7 }} Hari Kerja</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Metode Pembayaran</span>
                            <span class="font-semibold text-slate-800">Mandiri VA (BLU)</span>
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-3 space-y-1">
                        <div class="flex justify-between items-center">
                            <span class="font-semibold text-slate-600">Estimasi Nilai (incl. Pajak &amp; e-Meterai)</span>
                            <span class="tabular-nums text-base font-extrabold text-slate-900">
                                Rp {{ number_format($submittedFinancials['grand_total'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex justify-between text-[11px]">
                            <span class="text-slate-500">Skema Pembayaran:</span>
                            <span class="font-bold text-[#00877A]">Pelunasan Penuh (100%)</span>
                        </div>
                        <p class="text-[10px] text-slate-400">
                            *Tagihan final akan diterbitkan resmi setelah spesifikasi disetujui Admin RTPU PNJ.
                        </p>
                    </div>
                </section>

                <section class="rounded-lg border border-slate-200/80 bg-white p-4 space-y-2 text-xs">
                    <h3 class="font-bold text-slate-900">Bantuan &amp; Helpdesk Layanan Usaha PNJ</h3>
                    <p class="text-[11px] leading-relaxed text-slate-500">
                        Notifikasi validasi kapasitas manufaktur dan invoice resmi akan dikirimkan ke email PIC (<strong class="text-slate-700">{{ $picEmail }}</strong>).
                    </p>
                    <div class="space-y-1 border-t border-slate-100 pt-2 text-[11px] text-slate-600">
                        <p>Email Unit: <strong class="text-[#00877A]">rtpu@pnj.ac.id</strong></p>
                        <p>Layanan Mitra: <strong class="tabular-nums">+62 21 7270036 ext. 302</strong></p>
                    </div>
                </section>
            </div>
        </div>
    </div>
@else
    {{-- ===================================================================== --}}
    {{-- STATE 06a: FORM PENGAJUAN CHECKOUT PRE-ORDER B2B                      --}}
    {{-- ===================================================================== --}}
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                    <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A]">Beranda</a>
                    <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    <a href="{{ route('b2b.katalog') }}" class="hover:text-[#00877A]">Katalog Riset</a>
                    <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    <span class="font-semibold text-[#00877A]">Checkout Pre-Order B2B</span>
                </nav>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Checkout Pre-Order B2B</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Konfirmasi pengajuan Pre-Order produk riset inovasi. Produksi dimulai setelah Invoice resmi diterbitkan dan <strong class="text-slate-700">pelunasan penuh (100%)</strong> diverifikasi.
                </p>
            </div>

            <div class="rounded-lg border border-slate-200/80 bg-white px-3.5 py-2 text-right">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Nomor Registrasi Draft</p>
                <p class="tabular-nums text-xs font-extrabold text-[#00877A]">REQ-PNJ-{{ now()->format('Ymd') }}-PO</p>
            </div>
        </div>

        <form id="po-checkout-form" method="POST" action="{{ route('b2b.checkout.pre-order.store', $product->id) }}" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                {{-- KOLOM KIRI --}}
                <div class="space-y-4 lg:col-span-8">
                    {{-- Card 1: Rincian Produk Inovasi (Pre-Order) --}}
                    <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-4 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="text-sm font-bold text-slate-900">Rincian Produk Inovasi (Pre-Order)</h2>
                            <span class="rounded-full bg-[#E6F4F2] px-2.5 py-0.5 text-[10px] font-bold text-[#00877A]">Sistem Pre-Order</span>
                        </div>

                        <div class="flex flex-col gap-4 sm:flex-row">
                            <div class="relative h-28 w-full shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-900 sm:w-36">
                                @if ($imageExists)
                                    <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                                @else
                                    <div class="flex h-full w-full flex-col justify-between bg-gradient-to-br from-slate-800 to-[#005a50] p-3 text-white">
                                        <span class="tabular-nums text-[10px] font-bold text-teal-200">{{ $product->code }}</span>
                                        <span class="text-xs font-bold leading-tight">PRE-ORDER MTO</span>
                                    </div>
                                @endif
                                <span class="absolute top-1.5 left-1.5 rounded bg-slate-900/80 px-1.5 py-0.5 text-[9px] font-bold text-white">Unit Riset PNJ</span>
                            </div>

                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded bg-sky-50 border border-sky-200 px-2 py-0.5 text-[10px] font-bold text-sky-700">{{ $product->unit?->name }}</span>
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $product->category?->name }}</span>
                                </div>
                                <h3 class="text-base font-extrabold text-slate-900">{{ $product->name }}</h3>
                                <p class="text-xs leading-relaxed text-slate-600">{{ $product->description }}</p>
                            </div>
                        </div>

                        {{-- 4 Tiles Info + Stepper Qty --}}
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Estimasi Pengerjaan (Lead Time)</p>
                                <p id="po-leadtime-label" class="mt-0.5 font-bold text-slate-900">7–14 Hari Kerja</p>
                                <p class="text-[10px] text-slate-500">Dimulai pasca verifikasi pelunasan 100%</p>
                            </div>

                            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Kuantitas Pesanan</p>
                                    <p class="mt-0.5 text-[10px] text-slate-500">Maks. {{ $maxQuota }} Unit / Batch</p>
                                </div>
                                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white">
                                    <button type="button" id="po-qty-dec" class="h-8 w-8 text-sm font-bold text-slate-600 hover:bg-slate-50 active:scale-95">&minus;</button>
                                    <input type="number" id="po-qty-input" name="quantity" value="{{ old('quantity', $initialQty) }}" min="1" max="{{ $maxQuota }}"
                                           class="tabular-nums h-8 w-12 border-x border-slate-200 text-center text-xs font-bold text-slate-900 outline-none">
                                    <button type="button" id="po-qty-inc" class="h-8 w-8 text-sm font-bold text-slate-600 hover:bg-slate-50 active:scale-95">+</button>
                                </div>
                            </div>

                            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Skema Produksi</p>
                                <p class="mt-0.5 font-bold text-slate-900">Make-to-Order (MTO)</p>
                                <p class="text-[10px] text-slate-500">Fabrikasi &amp; Kalibrasi Standar Industri</p>
                            </div>

                            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Lokasi Pabrikasi / Asal</p>
                                <p class="mt-0.5 font-bold text-slate-900">Workshop {{ $product->unit?->name }}</p>
                                <p class="text-[10px] text-slate-500">Kampus PNJ UI Depok, Jawa Barat</p>
                            </div>
                        </div>

                        {{-- Spesifikasi Teknis & Lampiran TOR --}}
                        <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 text-xs">
                            <div>
                                <label for="po-technical-notes" class="mb-1 block text-[11px] font-semibold text-slate-700">Catatan Spesifikasi Teknis / Kustomisasi Pre-Order (Opsional)</label>
                                <textarea id="po-technical-notes" name="technical_notes" rows="2" maxlength="1000"
                                          placeholder="Contoh: Mohon kalibrasi sensor rentang industri, penyesuaian konektor output, atau jadwal pengiriman bertahap."
                                          class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 outline-none transition focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">{{ old('technical_notes') }}</textarea>
                            </div>
                            <div>
                                <label for="po-attachment" class="mb-1 block text-[11px] font-semibold text-slate-700">Lampirkan Dokumen TOR / Gambar Kerja Teknis (Opsional &bull; PDF/ZIP/JPG/PNG maks. 5MB)</label>
                                <input type="file" id="po-attachment" name="attachment" accept=".pdf,.zip,.doc,.docx,.png,.jpg,.jpeg"
                                       class="block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-[#E6F4F2] file:px-2.5 file:py-1 file:text-[11px] file:font-bold file:text-[#00877A]">
                            </div>
                        </div>
                    </section>

                    {{-- Card 2: Informasi Perusahaan Pemesan --}}
                    <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="text-sm font-bold text-slate-900">Informasi Perusahaan Pemesan (Mitra Industri)</h2>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Mitra Industri Terverifikasi
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 text-xs">
                            <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Nama Perusahaan</p>
                                <p class="mt-1 font-bold text-slate-900">{{ $companyName }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">NIB Terdaftar</p>
                                <p class="mt-1 tabular-nums font-bold text-[#00877A]">{{ $nib }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200/80 bg-slate-50 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">NPWP Perusahaan</p>
                                <p class="mt-1 tabular-nums font-bold text-slate-800">{{ $npwp }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs pt-1">
                            <div>
                                <label for="po-pic-name" class="mb-1 block text-[11px] font-semibold text-slate-600">Person in Charge (PIC Lapangan)</label>
                                <input type="text" id="po-pic-name" name="pic_name" value="{{ old('pic_name', $picName) }}" required
                                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                            </div>
                            <div>
                                <label for="po-pic-phone" class="mb-1 block text-[11px] font-semibold text-slate-600">No. Telepon / WhatsApp PIC</label>
                                <input type="text" id="po-pic-phone" name="pic_phone" value="{{ old('pic_phone', $picPhone) }}" required
                                       class="tabular-nums h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                            </div>
                            <div>
                                <label for="po-pic-email" class="mb-1 block text-[11px] font-semibold text-slate-600">Email Notifikasi Invoice &amp; Produksi</label>
                                <input type="email" id="po-pic-email" name="pic_email" value="{{ old('pic_email', $picEmail) }}" required
                                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                            </div>
                            <div>
                                <label for="po-shipping-address" class="mb-1 block text-[11px] font-semibold text-slate-600">Alamat Pengiriman / Instalasi</label>
                                <input type="text" id="po-shipping-address" name="shipping_address" value="{{ old('shipping_address', $companyAddress) }}" required
                                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-medium text-slate-800 outline-none focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                            </div>
                        </div>
                    </section>

                    {{-- Card 3: Metode Pembayaran Institusi --}}
                    <section class="rounded-lg border border-slate-200/80 bg-white p-5 space-y-3 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="text-sm font-bold text-slate-900">Metode Pembayaran Institusi</h2>
                            <span class="text-[11px] text-slate-400">Rekening BLU Resmi</span>
                        </div>

                        <div class="rounded-lg border-2 border-[#00877A] bg-[#E6F4F2]/50 p-3.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">Mandiri Virtual Account (BLU)</span>
                                <span class="rounded bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A]">Standard B2B &bull; 100% Lunas</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-600">
                                Nomor Virtual Account &amp; Faktur Pajak B2B resmi akan diterbitkan bersama Invoice setelah permohonan Pre-Order diverifikasi oleh Admin RTPU PNJ.
                            </p>
                        </div>

                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900">
                            <p class="font-bold">Pembayaran menunggu penerbitan Invoice resmi dari Admin PNJ Prime.</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-amber-800">
                                Tim Admin RTPU dan Tim Manufaktur PNJ akan memvalidasi kesiapan kapasitas produksi dalam 1&times;24 jam. Dokumen Invoice resmi beserta tagihan <strong>pelunasan penuh (100%) tanpa DP</strong> akan diterbitkan untuk memulai antrean pabrikasi.
                            </p>
                        </div>
                    </section>
                </div>

                {{-- KOLOM KANAN: RINGKASAN ESTIMASI BIAYA --}}
                <div class="space-y-4 lg:col-span-4">
                    <section class="sticky top-20 rounded-lg border border-slate-200/80 bg-white p-5 space-y-4 transition-all duration-300 hover:shadow-md">
                        <div class="border-b border-slate-100 pb-3">
                            <h2 class="text-sm font-bold text-slate-900">Ringkasan Estimasi Biaya</h2>
                            <p class="text-[11px] text-slate-500">Pratinjau sebelum penerbitan Invoice resmi</p>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal Produksi (<span id="po-sum-qty" class="tabular-nums font-semibold">{{ $initialQty }}</span> Unit)</span>
                                <span id="po-sum-dpp" class="tabular-nums font-bold text-slate-900">
                                    Rp {{ number_format($taxBreakdown['dpp'], 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>PPN 11% (Faktur Satker BLU)</span>
                                <span id="po-sum-ppn" class="tabular-nums font-semibold text-slate-800">
                                    + Rp {{ number_format($taxBreakdown['ppn_amount'], 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>PPh 23 ({{ $isServiceOrLab ? '2% Jasa/Lab' : 'Barang Fisik' }})</span>
                                <span id="po-sum-pph23" class="tabular-nums font-semibold {{ $isServiceOrLab ? 'text-sky-700' : 'text-slate-400' }}">
                                    {{ $isServiceOrLab ? '− Rp ' . number_format($taxBreakdown['pph23_amount'], 0, ',', '.') : 'Rp 0' }}
                                </span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>e-Meterai PERURI</span>
                                <span class="tabular-nums font-semibold text-slate-800">+ Rp 10.000</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                                <div>
                                    <p class="font-bold text-slate-900">Total Estimasi Pre-Order</p>
                                    <p class="text-[10px] font-semibold text-[#00877A]">Pelunasan Penuh (100%) pasca-Invoice terbit</p>
                                </div>
                                <span id="po-sum-grand-total" class="tabular-nums text-lg font-extrabold text-[#00877A]">
                                    Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-2 pt-1">
                            <button type="button" id="po-open-confirm-btn"
                                    class="flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                                Ajukan Pre-Order B2B &rarr;
                            </button>
                            <a href="{{ route('b2b.katalog') }}"
                               class="flex w-full items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 active:scale-95">
                                &larr; Kembali ke Katalog Riset
                            </a>
                        </div>

                        <div class="space-y-1 border-t border-slate-100 pt-3 text-[10px] text-slate-400">
                            <p>&bull; Tunduk pada Peraturan Tarif BLU PNJ &amp; kesiapan BAST resmi.</p>
                            <p>&bull; Skema pembayaran penuh 100% tanpa uang muka (DP).</p>
                        </div>
                    </section>

                    <section class="rounded-lg border border-slate-200/80 bg-white p-4 text-xs">
                        <p class="font-bold text-slate-900">Bantuan &amp; Koordinasi Teknis</p>
                        <p class="mt-0.5 text-[11px] text-[#00877A] font-semibold">Helpdesk Layanan Mitra RTPU</p>
                        <p class="text-[11px] text-slate-500">rtpu@pnj.ac.id &bull; Ext. 302</p>
                    </section>
                </div>
            </div>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL 06b: KONFIRMASI PENGAJUAN PRE-ORDER                             --}}
    {{-- ===================================================================== --}}
    <div id="po-modal-confirm" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true">
        <div class="w-full max-w-md rounded-lg border border-slate-200/80 bg-white p-5 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                        <svg width="18" height="18" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Konfirmasi Pengajuan Pre-Order</h3>
                        <p class="text-[11px] text-slate-500">Mohon periksa rincian pemesanan produk riset sebelum dikirim ke tim verifikasi RTPU PNJ.</p>
                    </div>
                </div>
                <button type="button" id="po-modal-close" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
            </div>

            <div class="mt-4 space-y-3 text-xs">
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-2">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Produk Riset &amp; Kuantitas</span>
                        <span id="po-mc-product" class="font-bold text-slate-900 text-right">{{ $product->name }} ({{ $initialQty }} Unit)</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Lead Time Produksi</span>
                        <span id="po-mc-leadtime" class="font-semibold text-slate-800">7–14 Hari Kerja (MTO)</span>
                    </div>
                    <div class="flex justify-between items-center border-t border-slate-200/80 pt-2">
                        <span class="font-semibold text-slate-700">Total Estimasi Nilai</span>
                        <span id="po-mc-total" class="tabular-nums text-base font-extrabold text-[#00877A]">
                            Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500">
                        Pelunasan Penuh 100% (<strong id="po-mc-total-inline" class="tabular-nums">Rp {{ number_format($taxBreakdown['grand_total'], 0, ',', '.') }}</strong>) ditagihkan setelah Invoice resmi diterbitkan.
                    </p>
                </div>

                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-900">
                    Pengajuan ini bersifat <strong>Pre-Order mengikat</strong>. Tim Verifikasi RTPU PNJ akan memvalidasi kapasitas produksi dan jadwal manufaktur dalam 1&times;24 jam sebelum menerbitkan Invoice resmi.
                </div>

                <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 bg-white p-2.5 text-[11px] text-slate-600">
                    <input type="checkbox" id="po-agree-checkbox" checked class="mt-0.5 h-3.5 w-3.5 accent-[#00877A]">
                    <span>Saya menyatakan bahwa spesifikasi dan data pemesan telah benar serta menyetujui ketentuan pemesanan Make-to-Order BLU PNJ.</span>
                </label>
            </div>

            <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-3.5">
                <button type="button" id="po-modal-cancel"
                        class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 active:scale-95">
                    Periksa Kembali
                </button>
                <button type="button" id="po-modal-submit"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-1.5 text-xs font-bold text-white transition hover:bg-[#007266] active:scale-95">
                    <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                    Ya, Ajukan Pre-Order Sekarang
                </button>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const copySuccessBtn = document.getElementById('po-copy-code-btn');
        if (copySuccessBtn) {
            copySuccessBtn.addEventListener('click', function () {
                const code = document.getElementById('po-success-code').textContent.trim();
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(code);
                    this.textContent = 'Tersalin!';
                    setTimeout(() => { this.textContent = 'Salin'; }, 1500);
                }
            });
            return;
        }

        const unitPrice = {{ (float) $product->price_b2b }};
        const maxQuota = {{ $maxQuota }};
        const isServiceOrLab = {{ $isServiceOrLab ? 'true' : 'false' }};
        const emeterai = 10000;
        const productName = @json($product->name);

        const qtyInput = document.getElementById('po-qty-input');
        const decBtn = document.getElementById('po-qty-dec');
        const incBtn = document.getElementById('po-qty-inc');
        const form = document.getElementById('po-checkout-form');
        const modal = document.getElementById('po-modal-confirm');

        function formatIdr(val) {
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }

        function recalc() {
            let qty = parseInt(qtyInput.value, 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            if (qty > maxQuota) qty = maxQuota;
            qtyInput.value = qty;

            const dpp = unitPrice * qty;
            const ppn = Math.round(dpp * 0.11);
            const pph23 = isServiceOrLab ? Math.round(dpp * 0.02) : 0;
            const grandTotal = dpp + ppn - pph23 + emeterai;
            const leadTime = qty >= 5 ? '14 Hari Kerja (Batch Industri)' : '7 Hari Kerja (Make-to-Order)';

            document.getElementById('po-sum-qty').textContent = String(qty);
            document.getElementById('po-sum-dpp').textContent = formatIdr(dpp);
            document.getElementById('po-sum-ppn').textContent = '+ ' + formatIdr(ppn);
            if (isServiceOrLab) {
                document.getElementById('po-sum-pph23').textContent = '− ' + formatIdr(pph23);
            }
            document.getElementById('po-sum-grand-total').textContent = formatIdr(grandTotal);
            document.getElementById('po-leadtime-label').textContent = leadTime;

            document.getElementById('po-mc-product').textContent = productName + ' (' + qty + ' Unit)';
            document.getElementById('po-mc-leadtime').textContent = leadTime;
            document.getElementById('po-mc-total').textContent = formatIdr(grandTotal);
            document.getElementById('po-mc-total-inline').textContent = formatIdr(grandTotal);
        }

        if (decBtn) decBtn.addEventListener('click', () => { qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1); recalc(); });
        if (incBtn) incBtn.addEventListener('click', () => { qtyInput.value = Math.min(maxQuota, (parseInt(qtyInput.value, 10) || 1) + 1); recalc(); });
        if (qtyInput) qtyInput.addEventListener('input', recalc);

        function openModal() {
            if (!form.reportValidity()) return;
            recalc();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('po-open-confirm-btn').addEventListener('click', openModal);
        document.getElementById('po-modal-close').addEventListener('click', closeModal);
        document.getElementById('po-modal-cancel').addEventListener('click', closeModal);
        modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

        document.getElementById('po-modal-submit').addEventListener('click', function () {
            if (!document.getElementById('po-agree-checkbox').checked) {
                alert('Silakan centang persetujuan ketentuan Make-to-Order BLU PNJ terlebih dahulu.');
                return;
            }
            this.disabled = true;
            this.textContent = 'Mengirim Pengajuan...';
            form.submit();
        });

        recalc();
    })();
</script>
@endpush
