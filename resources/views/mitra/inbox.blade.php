@extends('mitra.layouts.app')

@section('title', 'Inbox Pesan & Diskusi B2B — PNJ Prime')
@section('nav', 'inbox')
@section('search_placeholder', 'Cari percakapan, nomor pesanan, atau topik diskusi...')

@section('content')
<div class="space-y-4">
    {{-- ===================================================================== --}}
    {{-- HEADER HALAMAN                                                        --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A] transition-colors">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="font-semibold text-[#00877A]">Inbox / Pesan</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Inbox &amp; Pesan Kemitraan</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-200 bg-[#E6F4F2] px-2.5 py-0.5 text-[10.5px] font-semibold text-[#007266]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#00877A]"></span>
                    Sinkron Admin RTPU
                </span>
            </div>
            <p class="mt-0.5 text-xs text-slate-500">
                Saluran koordinasi teknis Pre-Order, penjadwalan laboratorium, serta negosiasi Kargo Rekanan (ongkir manual) dan Ambil Mandiri (Rp 0) langsung bersama Admin UPA-RTPU PNJ.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button"
                    id="inbox-open-new-modal"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    <path d="M12 8v4M10 10h4"/>
                </svg>
                <span>Mulai Diskusi Baru</span>
            </button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- WORKSPACE CHAT 2-PANE COMPACT (1366x768)                              --}}
    {{-- ===================================================================== --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 items-stretch">
        {{-- KOLOM KIRI: DAFTAR PERCAKAPAN PER PESANAN --}}
        <section class="lg:col-span-4 flex flex-col overflow-hidden rounded-lg border border-slate-200/80 bg-white lg:h-[590px]">
            <div class="border-b border-slate-100 p-3 space-y-2.5 shrink-0">
                <form method="GET" action="{{ route('b2b.inbox.index') }}" class="relative">
                    @if ($activeCategory !== 'semua')
                        <input type="hidden" name="kategori" value="{{ $activeCategory }}">
                    @endif
                    <svg width="14" height="14" class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="text"
                           name="q"
                           value="{{ $searchQuery }}"
                           placeholder="Cari percakapan atau no. pesanan..."
                           class="h-8 w-full rounded-lg border border-slate-200 bg-slate-50 pr-3 pl-8 text-xs text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">
                </form>

                {{-- Filter Pills Kategori (termasuk tab Selesai yang tersinkron dengan Admin RTPU) --}}
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    @php
                        $catTabs = [
                            'semua' => ['Aktif', $counts['semua'] ?? 0],
                            'nego_ongkir' => ['Nego Ongkir', $counts['nego_ongkir'] ?? 0],
                            'pesanan' => ['Produk & MTO', $counts['pesanan'] ?? 0],
                            'lab' => ['Lab', $counts['lab'] ?? 0],
                            'selesai' => ['Selesai', $counts['selesai'] ?? 0],
                        ];
                    @endphp
                    @foreach ($catTabs as $catKey => [$catLabel, $catCount])
                        <a href="{{ route('b2b.inbox.index', array_filter(['kategori' => $catKey !== 'semua' ? $catKey : null, 'q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                           class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 font-semibold transition-colors {{ $activeCategory === $catKey ? 'border-[#00877A] bg-[#00877A] text-white' : 'border-slate-200/80 bg-slate-50 text-slate-600 hover:border-slate-300 hover:bg-white' }}">
                            <span>{{ $catLabel }}</span>
                            <span class="tabular-nums text-[10px] opacity-90">({{ $catCount }})</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- List Thread --}}
            <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                @forelse ($threads as $tid => $t)
                    @php
                        $isActive = ($activeThread['id'] ?? '') === $tid;
                        $isResolvedItem = (bool) ($t['is_resolved'] ?? (($t['status'] ?? '') === 'selesai'));
                        $catBadge = match ($t['mitra_category'] ?? 'pesanan') {
                            'nego_ongkir' => ['Nego Ongkir', 'border-amber-200 bg-amber-50 text-amber-800'],
                            'lab' => ['Reservasi Lab', 'border-teal-200 bg-[#E6F4F2] text-[#007266]'],
                            default => ['Pre-Order & Produk', 'border-sky-200 bg-sky-50 text-sky-700'],
                        };
                        $searchBlob = strtolower(implode(' ', [$t['product_summary'] ?? '', $t['order_code'] ?? '', $t['last_message'] ?? '', $catBadge[0], $isResolvedItem ? 'selesai' : 'aktif']));
                    @endphp
                    <a href="{{ route('b2b.inbox.index', array_filter(['thread' => $tid, 'kategori' => $activeCategory !== 'semua' ? $activeCategory : null, 'q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                       data-search-item
                       data-search-text="{{ $searchBlob }}"
                       class="block border-l-[3px] px-3.5 py-3 transition-colors {{ $isActive ? 'border-l-[#00877A] bg-[#F0FDFA]/70' : 'border-l-transparent hover:bg-slate-50' }}">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-xs font-bold text-slate-900 line-clamp-1">{{ $t['product_summary'] }}</p>
                            <span class="tabular-nums shrink-0 text-[10px] font-medium {{ $isActive ? 'text-[#00877A]' : 'text-slate-400' }}">
                                {{ $t['time_label'] }}
                            </span>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            @if ($isResolvedItem)
                                <span class="rounded border border-slate-300 bg-slate-100 px-1.5 py-0.5 text-[9.5px] font-bold text-slate-700">Selesai</span>
                            @else
                                <span class="rounded border px-1.5 py-0.5 text-[9.5px] font-semibold {{ $catBadge[1] }}">{{ $catBadge[0] }}</span>
                            @endif
                            @if (($t['approval_status'] ?? '') === 'pending' && ! $isResolvedItem)
                                <span class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold text-amber-800">Menunggu ACC</span>
                            @elseif (($t['approval_status'] ?? '') === 'approved')
                                <span class="rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[9px] font-bold text-emerald-700">ACC RTPU</span>
                            @endif
                            <span class="tabular-nums font-mono text-[10px] text-slate-400">{{ $t['order_code'] }}</span>
                        </div>
                        <p class="mt-1.5 text-[11px] text-slate-500 line-clamp-1">{{ $t['last_message'] }}</p>
                    </a>
                @empty
                    <div class="px-5 py-10 text-center text-xs text-slate-500">
                        @if ($activeCategory === 'selesai')
                            <p class="font-semibold text-slate-700">Belum ada diskusi yang ditandai selesai.</p>
                            <p class="mt-1 text-[11px]">Diskusi yang sudah diselesaikan Admin RTPU akan muncul otomatis di tab ini.</p>
                        @else
                            <p class="font-semibold text-slate-700">Belum ada percakapan pada kategori ini.</p>
                            <p class="mt-1 text-[11px]">Klik tombol <strong>Mulai Diskusi Baru</strong> untuk menghubungi Admin UPA-RTPU PNJ.</p>
                        @endif
                    </div>
                @endforelse
            </div>

            <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-3.5 py-2 text-[10.5px] text-slate-500 shrink-0">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Terhubung ke Pusat Pesan Admin RTPU
                </span>
                <a href="{{ route('b2b.bantuan.index') }}" class="font-semibold text-[#00877A] hover:underline">Bantuan</a>
            </div>
        </section>

        {{-- KOLOM KANAN: RUANG CHAT AKTIF & USULAN NEGOSIASI PENGIRIMAN --}}
        <section class="lg:col-span-8 flex flex-col overflow-hidden rounded-lg border border-slate-200/80 bg-white lg:h-[590px]">
            @if ($activeThread)
                @php
                    $activeResolved = (bool) ($activeThread['is_resolved'] ?? (($activeThread['status'] ?? '') === 'selesai'));
                @endphp
                {{-- Header Percakapan --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-white px-4 py-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-xs font-bold text-white">
                            RTPU
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-900 truncate">{{ $activeThread['product_summary'] }}</h2>
                                @if ($activeResolved)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">
                                        <svg width="10" height="10" class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                        Selesai
                                    </span>
                                @endif
                                <span class="tabular-nums rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-600">
                                    {{ $activeThread['order_code'] }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-500 truncate">
                                <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Admin UPA-RTPU PNJ
                                </span>
                                &bull; {{ $activeThread['destination'] ?? 'Politeknik Negeri Jakarta' }}
                            </p>
                        </div>
                    </div>

                    <a href="{{ $activeThread['detail_url'] ?? route('b2b.pesanan.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#00877A] transition-colors hover:border-[#00877A] hover:bg-[#F0FDFA] active:scale-[0.98] shrink-0">
                        <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                            <polyline points="15 3 21 3 21 9"/>
                            <line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                        <span>{{ $activeThread['detail_label'] ?? 'Detail Pesanan' }}</span>
                    </a>
                </div>

                {{-- Banner Status Selesai (Sinkron dengan Admin RTPU) --}}
                @if ($activeResolved)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-100 px-4 py-2 text-[11px] text-slate-700 shrink-0">
                        <div class="flex items-center gap-2">
                            <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <svg width="10" height="10" class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <span>
                                <strong class="text-slate-900">Diskusi telah ditandai selesai</strong>
                                @if (! empty($activeThread['resolved_at_label']))
                                    <span class="text-slate-500">&bull; {{ $activeThread['resolved_at_label'] }}</span>
                                @endif
                            </span>
                        </div>
                        <span class="text-[10.5px] text-slate-500">Kirim balasan di bawah bila ingin membuka kembali diskusi.</span>
                    </div>
                @endif

                {{-- Strip Ringkasan Pengiriman / Nego Ongkir --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/80 px-4 py-2 text-[11px] shrink-0">
                    <div class="flex flex-wrap items-center gap-2 text-slate-600">
                        <svg width="14" height="14" class="h-3.5 w-3.5 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                            <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                        </svg>
                        <span>Opsi Pengiriman:</span>
                        <strong class="text-slate-800">{{ $activeThread['selected_expedition'] ?? 'Kargo Rekanan / Ekspedisi Pihak Ketiga' }}</strong>
                    </div>
                    <div class="tabular-nums font-semibold">
                        @if (($activeThread['approval_status'] ?? '') === 'pending' && ($activeThread['adjusted_shipping'] ?? null) === null)
                            <span class="rounded bg-amber-100 px-2 py-0.5 text-[10.5px] font-bold text-amber-800">
                                Menunggu ACC Admin RTPU
                            </span>
                        @elseif (isset($activeThread['adjusted_shipping']) && $activeThread['adjusted_shipping'] !== null)
                            <span class="text-[#00877A]">
                                Tarif Disepakati: Rp {{ number_format((float) $activeThread['adjusted_shipping'], 0, ',', '.') }}
                            </span>
                        @elseif (($activeThread['original_shipping'] ?? 0) > 0)
                            <span class="text-slate-600">
                                Estimasi Ongkir Awal: Rp {{ number_format((float) $activeThread['original_shipping'], 0, ',', '.') }}
                            </span>
                        @else
                            <span class="text-slate-500">Layanan On-Site / Tanpa Biaya Ekspedisi</span>
                        @endif
                    </div>
                </div>

                {{-- Stream Pesan --}}
                <div id="mitra-chat-stream" class="flex-1 overflow-y-auto space-y-3.5 bg-[#F8FAFC]/70 px-4 py-4">
                    <div class="flex justify-center">
                        <span class="rounded-full bg-slate-200/70 px-3 py-0.5 text-[10.5px] font-semibold text-slate-600">
                            {{ $activeThread['date_label'] ?? 'Hari ini' }}
                        </span>
                    </div>

                    <div class="mx-auto max-w-md rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-center text-[10.5px] text-slate-500">
                        Percakapan koordinasi B2B ini tercatat pada sistem UPA-RTPU Politeknik Negeri Jakarta dan terlindungi kerahasiaan data mitra.
                    </div>

                    @foreach ($activeThread['messages'] ?? [] as $msg)
                        @if (($msg['type'] ?? '') === 'admin')
                            <div class="max-w-[85%]">
                                <p class="mb-1 text-[10.5px] font-semibold text-slate-500 tabular-nums">
                                    {{ $msg['sender'] }} &bull; {{ $msg['time'] }}
                                </p>
                                <div class="rounded-xl rounded-tl-sm border border-slate-200/80 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-slate-700">
                                    {{ $msg['body'] }}
                                </div>
                            </div>
                        @elseif (($msg['type'] ?? '') === 'mitra')
                            <div class="flex flex-col items-end">
                                <p class="mb-1 text-[10.5px] font-semibold text-[#00877A] tabular-nums">
                                    {{ $msg['sender'] }} &bull; {{ $msg['time'] }}
                                </p>
                                <div class="max-w-[85%] rounded-xl rounded-tr-sm border border-[#00877A]/20 bg-[#E6F4F2] px-3.5 py-2.5 text-xs leading-relaxed text-slate-800">
                                    {{ $msg['body'] }}
                                </div>
                            </div>
                        @elseif (($msg['type'] ?? '') === 'shipping_adjustment')
                            {{-- Kartu Penyesuaian Tarif Ongkir dari Admin RTPU --}}
                            <div class="max-w-[90%]">
                                <div class="rounded-lg border border-[#00877A]/30 bg-[#F0FDFA] p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#00877A] text-white">
                                                <svg width="11" height="11" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                            </span>
                                            <p class="text-xs font-bold text-[#00564D]">Penyesuaian Tarif Ongkir dari Admin RTPU</p>
                                        </div>
                                        <span class="rounded-full bg-white border border-teal-200 px-2 py-0.5 text-[10px] font-bold text-[#007266]">
                                            {{ $msg['status_badge'] ?? 'Diterbitkan' }}
                                        </span>
                                    </div>
                                    <p class="mt-1 font-mono text-[10.5px] text-[#006E63] tabular-nums">
                                        {{ $msg['ref_code'] ?? '#INV-ADJ' }} &bull; {{ $msg['time'] ?? '' }}
                                    </p>
                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-teal-200/70 bg-white px-3 py-2.5 tabular-nums">
                                        <div>
                                            <p class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">Tarif Ongkir Disepakati</p>
                                            <p class="mt-0.5 text-base font-extrabold text-[#00877A]">
                                                Rp {{ number_format((float) ($msg['new_cost'] ?? 0), 0, ',', '.') }}
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            @if (($msg['savings'] ?? 0) > 0)
                                                <span class="inline-block rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                                    Hemat Rp {{ number_format((float) $msg['savings'], 0, ',', '.') }}
                                                </span>
                                            @endif
                                            <p class="mt-1 text-[11px] font-semibold text-slate-600">{{ $msg['expedition'] ?? '-' }}</p>
                                        </div>
                                    </div>
                                    @if (! empty($msg['note']))
                                        <p class="mt-2 text-[11px] text-slate-600">
                                            <strong class="text-slate-800">Catatan RTPU:</strong> {{ $msg['note'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                {{-- Form Balas Pesan & Usulan Nego Ongkir (dengan guard anti double-submit + client_msg_id) --}}
                <form id="mitraReplyForm" method="POST" action="{{ route('b2b.inbox.send') }}" class="border-t border-slate-100 bg-white p-3 space-y-2.5 shrink-0">
                    @csrf
                    <input type="hidden" name="thread_id" value="{{ $activeThread['id'] }}">
                    <input type="hidden" name="client_msg_id" class="js-client-msg-id" value="">

                    {{-- Bar Toggle Usulan Pengiriman --}}
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        <span class="font-semibold text-slate-500">Lampiran Usulan Logistik:</span>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-600 has-[:checked]:border-[#00877A] has-[:checked]:bg-[#E6F4F2] has-[:checked]:text-[#007266]">
                            <input type="radio" name="shipping_proposal" value="none" checked class="sr-only inbox-proposal-radio">
                            <span>Pesan Reguler</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-600 has-[:checked]:border-[#00877A] has-[:checked]:bg-[#E6F4F2] has-[:checked]:text-[#007266]">
                            <input type="radio" name="shipping_proposal" value="manual_kargo" class="sr-only inbox-proposal-radio">
                            <span>Ajukan Kargo Rekanan / Ongkir Manual</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-600 has-[:checked]:border-[#00877A] has-[:checked]:bg-[#E6F4F2] has-[:checked]:text-[#007266]">
                            <input type="radio" name="shipping_proposal" value="ambil_mandiri" class="sr-only inbox-proposal-radio">
                            <span>Ajukan Ambil Mandiri di PNJ (Rp 0)</span>
                        </label>
                    </div>

                    {{-- Input Tambahan jika Kargo Rekanan Manual dipilih --}}
                    <div id="inbox-manual-kargo-fields" class="hidden grid grid-cols-1 gap-2 rounded-lg border border-teal-200/70 bg-[#F0FDFA]/70 p-2.5 sm:grid-cols-2">
                        <div>
                            <label for="inbox-proposed-courier" class="mb-1 block text-[10.5px] font-semibold text-slate-700">Nama Kargo / Ekspedisi Rekanan</label>
                            <input type="text" id="inbox-proposed-courier" name="proposed_courier"
                                   placeholder="Contoh: Indah Cargo / Dakota Cargo (packing kayu)"
                                   class="h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-800 outline-none focus:border-[#00877A]">
                        </div>
                        <div>
                            <label for="inbox-proposed-cost" class="mb-1 block text-[10.5px] font-semibold text-slate-700">Usulan Tarif Ongkir Manual (Rp)</label>
                            <input type="number" id="inbox-proposed-cost" name="proposed_cost" min="0" step="1000"
                                   placeholder="Contoh: 450000"
                                   class="tabular-nums h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-800 outline-none focus:border-[#00877A]">
                        </div>
                    </div>

                    {{-- Info Banner jika Ambil Mandiri dipilih --}}
                    <div id="inbox-ambil-mandiri-note" class="hidden rounded-lg border border-teal-200/70 bg-[#F0FDFA]/70 px-3 py-2 text-[11px] font-medium text-[#007266]">
                        Usulan <strong>Ambil Mandiri (Self Pick-Up) di Gedung UPA-RTPU PNJ Depok</strong> dengan biaya pengiriman <strong>Rp 0</strong> akan diteruskan ke Admin RTPU untuk penerbitan penyesuaian ongkir.
                    </div>

                    <div class="flex items-end gap-2">
                        <textarea name="message"
                                  rows="2"
                                  required
                                  placeholder="Tulis balasan koordinasi teknis, spesifikasi Pre-Order, atau permintaan penyesuaian ongkir..."
                                  class="flex-1 resize-none rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15"></textarea>
                        <button type="submit"
                                class="js-submit-btn inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg bg-[#00877A] px-4 text-xs font-bold text-white transition-colors hover:bg-[#007266] disabled:opacity-60 disabled:cursor-not-allowed active:scale-[0.98]">
                            <span class="js-submit-label">Kirim</span>
                            <svg width="14" height="14" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <line x1="22" y1="2" x2="11" y2="13"/>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                            </svg>
                        </button>
                    </div>
                </form>
            @else
                <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
                        <svg width="22" height="22" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                    </div>
                    <h2 class="mt-3 text-sm font-bold text-slate-900">Pilih atau Mulai Percakapan Baru</h2>
                    <p class="mt-1 max-w-sm text-xs text-slate-500">
                        Belum ada percakapan yang dipilih. Mulai diskusi baru bersama Admin UPA-RTPU untuk koordinasi Pre-Order, reservasi lab, atau negosiasi ongkir.
                    </p>
                </div>
            @endif
        </section>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL MULAI DISKUSI BARU                                                  --}}
{{-- ========================================================================= --}}
<div id="inbox-new-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="inbox-new-title">
    <div class="w-full max-w-lg rounded-lg border border-slate-200/80 bg-white shadow-xl overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <div>
                <h3 id="inbox-new-title" class="text-sm font-bold text-slate-900">Mulai Diskusi Baru dengan Admin RTPU</h3>
                <p class="text-[11px] text-slate-500">Pesan otomatis masuk ke konsol Pusat Pesan Admin UPA-RTPU PNJ.</p>
            </div>
            <button type="button" id="inbox-close-new-modal" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>

        <form id="mitraNewThreadForm" method="POST" action="{{ route('b2b.inbox.create') }}" class="p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="client_msg_id" class="js-client-msg-id" value="">

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="new-topic-category" class="mb-1 block font-semibold text-slate-700">Kategori Diskusi <span class="text-rose-500">*</span></label>
                    <select id="new-topic-category" name="topic_category" required
                            class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-800 outline-none focus:border-[#00877A]">
                        <option value="nego_ongkir">Negosiasi Ongkir (Kargo Manual / Ambil Mandiri)</option>
                        <option value="pre_order">Koordinasi Pre-Order / Custom Quotation</option>
                        <option value="lab_reservation">Koordinasi Jadwal &amp; Teknis Reservasi Lab</option>
                    </select>
                </div>

                <div>
                    <label for="new-order-id" class="mb-1 block font-semibold text-slate-700">Tautkan Pesanan (Opsional)</label>
                    <select id="new-order-id" name="order_id"
                            class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-800 outline-none focus:border-[#00877A]">
                        <option value="">Tanpa Pesanan Spesifik</option>
                        @foreach ($mitraOrders as $ord)
                            <option value="{{ $ord->id }}">
                                #{{ $ord->order_code }} — {{ \Illuminate\Support\Str::limit($ord->items->first()?->product?->name ?? 'Pesanan B2B', 28) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="new-subject" class="mb-1 block font-semibold text-slate-700">Subjek / Nama Produk <span class="text-rose-500">*</span></label>
                <input type="text" id="new-subject" name="subject" required maxlength="160"
                       placeholder="Contoh: Negosiasi Kargo Rekanan untuk Pengiriman 10 Unit Modul IoT"
                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs text-slate-800 outline-none focus:border-[#00877A]">
            </div>

            <div>
                <label for="new-message" class="mb-1 block font-semibold text-slate-700">Pesan Awal <span class="text-rose-500">*</span></label>
                <textarea id="new-message" name="message" rows="3" required
                          placeholder="Tuliskan rincian kebutuhan teknis, jadwal, atau preferensi pengiriman (Kargo Rekanan / Ambil Mandiri Rp 0)..."
                          class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-[#00877A]"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" id="inbox-cancel-new-modal"
                        class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                        class="js-submit-btn rounded-lg bg-[#00877A] px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[#007266] disabled:opacity-60 disabled:cursor-not-allowed active:scale-[0.98]">
                    <span class="js-submit-label">Kirim &amp; Buka Diskusi</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        function generateClientMsgId(prefix) {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                return prefix + '-' + window.crypto.randomUUID();
            }
            return prefix + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
        }

        function attachSubmitGuard(form, prefix) {
            if (!form || form.dataset.guardBound === '1') return null;
            form.dataset.guardBound = '1';

            let isSubmitting = false;
            const submitBtn = form.querySelector('.js-submit-btn, button[type="submit"]');
            const labelEl = form.querySelector('.js-submit-label');
            const clientIdInput = form.querySelector('.js-client-msg-id');
            const originalLabel = labelEl ? labelEl.textContent : (submitBtn ? submitBtn.textContent : 'Kirim');

            function refreshToken() {
                if (clientIdInput) {
                    clientIdInput.value = generateClientMsgId(prefix);
                }
            }

            function resetGuard() {
                isSubmitting = false;
                if (submitBtn) submitBtn.disabled = false;
                if (labelEl) labelEl.textContent = originalLabel;
                refreshToken();
            }

            refreshToken();

            form.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && isSubmitting) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return false;
                }
                if (e.key === 'Enter' && e.target && e.target.tagName !== 'TEXTAREA' && isSubmitting) {
                    e.preventDefault();
                    return false;
                }
            });

            form.addEventListener('submit', function (e) {
                if (isSubmitting) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return false;
                }
                if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    return;
                }

                isSubmitting = true;
                if (clientIdInput && !clientIdInput.value) {
                    refreshToken();
                }
                if (submitBtn) submitBtn.disabled = true;
                if (labelEl) {
                    labelEl.textContent = 'Mengirim...';
                } else if (submitBtn) {
                    submitBtn.textContent = 'Mengirim...';
                }
            });

            window.addEventListener('pageshow', function (evt) {
                if (evt.persisted || isSubmitting) {
                    resetGuard();
                }
            });

            return { refreshToken: refreshToken, resetGuard: resetGuard };
        }

        const stream = document.getElementById('mitra-chat-stream');
        if (stream) {
            stream.scrollTop = stream.scrollHeight;
        }

        // Guard anti double-submit pada form balas pesan B2B & buat diskusi baru B2B
        attachSubmitGuard(document.getElementById('mitraReplyForm'), 'mitra-msg');
        const newThreadGuard = attachSubmitGuard(document.getElementById('mitraNewThreadForm'), 'mitra-new');

        // Toggle input usulan pengiriman (Kargo Rekanan Manual / Ambil Mandiri Rp 0)
        const radios = document.querySelectorAll('.inbox-proposal-radio');
        const manualBox = document.getElementById('inbox-manual-kargo-fields');
        const mandiriBox = document.getElementById('inbox-ambil-mandiri-note');

        function syncProposalUI() {
            const checked = document.querySelector('.inbox-proposal-radio:checked');
            const val = checked ? checked.value : 'none';
            if (manualBox) manualBox.classList.toggle('hidden', val !== 'manual_kargo');
            if (mandiriBox) mandiriBox.classList.toggle('hidden', val !== 'ambil_mandiri');
        }

        radios.forEach(function (r) {
            r.addEventListener('change', syncProposalUI);
        });
        syncProposalUI();

        // Modal Mulai Diskusi Baru
        const openBtn = document.getElementById('inbox-open-new-modal');
        const modal = document.getElementById('inbox-new-modal');
        const closeBtn = document.getElementById('inbox-close-new-modal');
        const cancelBtn = document.getElementById('inbox-cancel-new-modal');

        function closeModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        if (openBtn && modal) {
            openBtn.addEventListener('click', function () {
                if (newThreadGuard) newThreadGuard.resetGuard();
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        }
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeModal();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeModal();
        });
    })();
</script>
@endpush
