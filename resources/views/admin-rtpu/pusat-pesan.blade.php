@extends('admin-rtpu.layouts.app')

@section('title', 'Pusat Pesan & Nego Ongkir B2B')

@section('content')
@php
    $originalShip = (float) ($activeThread['original_shipping'] ?? 0);
    $suggestedShip = isset($activeThread['adjusted_shipping']) && $activeThread['adjusted_shipping'] !== null
        ? (float) $activeThread['adjusted_shipping']
        : max(0, round($originalShip * 0.4, -3));
    $initialSavings = max(0, $originalShip - $suggestedShip);
@endphp

<div class="space-y-4">
    {{-- Header Halaman (Persis Lampiran 08) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <h1 class="text-[22px] font-extrabold text-slate-900 tracking-tight leading-snug">
                Pusat Pesan &amp; Nego Ongkir B2B
            </h1>
            <p class="text-[13px] text-slate-500 mt-0.5">
                Kelola komunikasi langsung dengan Mitra Industri B2B terkait penyesuaian tarif kargo dan ekspedisi pesanan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="openNegoLogModal()"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200/90 text-[12.5px] font-bold text-slate-700 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-all active:scale-95">
                <svg width="15" height="15" class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/><polyline points="12 7 12 12 15 14"/></svg>
                <span>Log Riwayat Nego</span>
            </button>

            <button type="button" onclick="openSopLogistikModal()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95">
                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <span>Panduan SOP Logistik</span>
            </button>
        </div>
    </div>

    {{-- Layout 3 Kolom Proporsional (Pas di Desktop 1366x768) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        {{-- KOLOM 1 (KIRI): Daftar Thread Mitra B2B --}}
        <div class="lg:col-span-3 bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] flex flex-col overflow-hidden lg:h-[630px]">
            {{-- Search & 2 Tab Filter --}}
            <div class="p-3 border-b border-slate-100 space-y-2.5 shrink-0">
                <form method="GET" action="{{ route('admin.rtpu.pusat-pesan') }}" class="relative">
                    @if ($activeTab !== 'semua')
                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                    @endif
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input id="localSearchInput" type="text" name="q" value="{{ $search }}" autocomplete="off"
                           placeholder="Cari mitra atau no. pesanan..."
                           class="w-full pl-8 pr-3 py-1.5 text-[12px] bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                </form>

                <div class="flex items-center gap-4 border-b border-slate-100 -mx-3 px-3 text-[12px] tabular-nums">
                    <a href="{{ route('admin.rtpu.pusat-pesan', array_filter(['q' => $search !== '' ? $search : null])) }}"
                       class="pb-2 font-bold border-b-2 transition-colors {{ $activeTab === 'semua' ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        Semua ({{ $allCount }})
                    </a>
                    <a href="{{ route('admin.rtpu.pusat-pesan', array_filter(['tab' => 'nego_ongkir', 'q' => $search !== '' ? $search : null])) }}"
                       class="pb-2 font-bold border-b-2 transition-colors inline-flex items-center gap-1.5 {{ $activeTab === 'nego_ongkir' ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        <span>Nego Ongkir</span>
                        <span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-extrabold leading-none">{{ $negoCount }}</span>
                    </a>
                </div>
            </div>

            {{-- Daftar Percakapan B2B --}}
            <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                @forelse ($threads as $tid => $t)
                    @php
                        $isActive = ($activeThread['id'] ?? '') === $tid;
                        $stBadge = match ($t['status'] ?? 'nego_ongkir') {
                            'tarif_disesuaikan' => ['Tarif Disesuaikan', 'bg-[#F0FDFA] text-[#00877A] border-[#99F6E4]'],
                            'terkirim' => ['Terkirim', 'bg-sky-50 text-sky-700 border-sky-200'],
                            default => ['Nego Ongkir', 'bg-amber-50 text-amber-700 border-amber-200'],
                        };
                        $searchBlob = strtolower(implode(' ', [$t['company'], $t['pic'], $t['order_code'], $stBadge[0]]));
                    @endphp
                    <a href="{{ route('admin.rtpu.pusat-pesan', array_filter(['thread' => $tid, 'tab' => $activeTab !== 'semua' ? $activeTab : null, 'q' => $search !== '' ? $search : null])) }}"
                       data-searchable="true"
                       data-search-text="{{ $searchBlob }}"
                       class="block p-3.5 transition-colors border-l-[3px] {{ $isActive ? 'bg-[#F0FDFA]/70 border-l-[#00877A]' : 'border-l-transparent hover:bg-slate-50' }}">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[12.5px] font-extrabold text-slate-900 leading-snug line-clamp-1">{{ $t['company'] }}</p>
                            <span class="text-[10px] font-semibold {{ $isActive ? 'text-[#00877A]' : 'text-slate-400' }} shrink-0 whitespace-nowrap">{{ $t['time_label'] }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                            <span class="px-1.5 py-0.5 rounded border text-[9.5px] font-bold {{ $stBadge[1] }}">{{ $stBadge[0] }}</span>
                            <span class="font-mono text-[10.5px] text-slate-400 tabular-nums">{{ $t['order_code'] }}</span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-1.5 line-clamp-1">{{ $t['last_message'] }}</p>
                    </a>
                @empty
                    <div class="p-6 text-center text-[12px] text-slate-500">
                        Tidak ada percakapan mitra pada filter ini.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- KOLOM 2 (TENGAH): Ruang Chat Nego Ongkir --}}
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] flex flex-col overflow-hidden lg:h-[630px]">
            {{-- Header Chat --}}
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0 bg-white">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#006E63] text-white font-extrabold text-[13px] flex items-center justify-center shrink-0">
                        {{ $activeThread['initials'] }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-[14px] font-extrabold text-slate-900 truncate">{{ $activeThread['company'] }}</h2>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#F0FDFA] border border-[#99F6E4] text-[#00877A] text-[10px] font-bold shrink-0">
                                <svg width="11" height="11" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Mitra Terverifikasi</span>
                            </span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-0.5 tabular-nums truncate">
                            PIC: <strong class="text-slate-700">{{ $activeThread['pic'] }}</strong> &bull; Pesanan <strong class="font-mono text-slate-700">{{ $activeThread['order_code'] }}</strong>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <span title="Kontak PIC: {{ $activeThread['phone'] }}" class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-help">
                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    </span>
                </div>
            </div>

            {{-- Stream Gelembung Chat & Kartu Penyesuaian Ongkir --}}
            <div id="chatStreamContainer" class="flex-1 overflow-y-auto px-4 py-4 space-y-3.5 bg-[#F8FAFC]/60">
                <div class="flex justify-center">
                    <span class="px-3 py-1 rounded-full bg-slate-200/70 text-slate-600 text-[10.5px] font-semibold">
                        {{ $activeThread['date_label'] ?? 'Hari ini' }}
                    </span>
                </div>

                @foreach ($activeThread['messages'] as $msg)
                    @if ($msg['type'] === 'mitra')
                        <div class="max-w-[88%]">
                            <p class="text-[10.5px] text-slate-400 mb-1 tabular-nums">{{ $msg['sender'] }} &bull; {{ $msg['time'] }}</p>
                            <div class="rounded-2xl rounded-tl-sm bg-white border border-slate-200/90 px-3.5 py-2.5 text-[12.5px] text-slate-700 leading-relaxed shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                                {{ $msg['body'] }}
                            </div>
                        </div>
                    @elseif ($msg['type'] === 'admin')
                        <div class="flex flex-col items-end">
                            <p class="text-[10.5px] font-semibold text-[#00877A] mb-1 tabular-nums">{{ $msg['sender'] }} &bull; {{ $msg['time'] }}</p>
                            <div class="max-w-[88%] rounded-2xl rounded-tr-sm bg-[#00877A] text-white px-3.5 py-2.5 text-[12.5px] leading-relaxed shadow-sm">
                                {{ $msg['body'] }}
                            </div>
                        </div>
                    @elseif ($msg['type'] === 'shipping_adjustment')
                        {{-- Kartu Sistem Penyesuaian Tarif Ongkir --}}
                        <div class="flex justify-end">
                            <div class="w-full max-w-[92%] rounded-xl bg-[#F0FDFA] border border-[#99F6E4] p-3.5 shadow-[0_1px_2px_rgba(0,135,122,0.06)]">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="w-5 h-5 rounded-full bg-[#00877A] text-white flex items-center justify-center shrink-0">
                                            <svg width="11" height="11" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                        </span>
                                        <p class="text-[12.5px] font-extrabold text-[#00564D]">Penyesuaian Tarif Ongkir Diterbitkan</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full bg-[#CCFBF1] text-[#006E63] text-[9.5px] font-extrabold whitespace-nowrap">
                                        {{ $msg['status_badge'] }}
                                    </span>
                                </div>

                                <p class="text-[10.5px] font-mono text-[#006E63]/80 mt-1.5 tabular-nums">
                                    {{ $msg['ref_code'] }} &bull; Terhubung otomatis ke kasir &amp; checkout mitra
                                </p>

                                <div class="mt-2.5 bg-white rounded-lg border border-[#CCFBF1] px-3 py-2.5 flex items-center justify-between gap-2 tabular-nums">
                                    <div>
                                        <p class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">Tarif Baru Disepakati</p>
                                        <p class="text-[16px] font-extrabold text-[#00877A] mt-0.5">Rp {{ number_format((float) $msg['new_cost'], 0, ',', '.') }}</p>
                                    </div>
                                    <div class="text-right">
                                        @if (($msg['savings'] ?? 0) > 0)
                                            <span class="inline-block px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold">
                                                Hemat Rp {{ number_format((float) $msg['savings'], 0, ',', '.') }}
                                            </span>
                                        @endif
                                        <p class="text-[10.5px] font-semibold text-slate-600 mt-1">{{ $msg['expedition'] }}</p>
                                    </div>
                                </div>

                                @if (! empty($msg['note']))
                                    <p class="text-[11px] text-slate-600 mt-2 leading-snug">
                                        <strong class="text-slate-700">Catatan:</strong> {{ $msg['note'] }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Form Kirim Balasan Pesan Teks --}}
            <form method="POST" action="{{ route('admin.rtpu.pusat-pesan.send') }}" class="p-3 border-t border-slate-100 bg-white flex items-center gap-2 shrink-0">
                @csrf
                <input type="hidden" name="thread_id" value="{{ $activeThread['id'] }}">
                <input type="text" name="message" required autocomplete="off"
                       placeholder="Tulis balasan untuk mitra..."
                       class="flex-1 px-3.5 py-2 text-[12.5px] bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95 shrink-0">
                    <span>Kirim</span>
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                </button>
            </form>
        </div>

        {{-- KOLOM 3 (KANAN): Ringkasan Pesanan & Atur Tarif Ongkir Manual --}}
        <div class="lg:col-span-4 space-y-3.5 flex flex-col justify-between">
            {{-- Card 1: Ringkasan Pesanan Mitra --}}
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-4">
                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <svg width="15" height="15" class="w-4 h-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-700">Ringkasan Pesanan Mitra</h3>
                    </div>
                    <span class="font-mono text-[11px] font-extrabold text-slate-800 tabular-nums">{{ $activeThread['order_code'] }}</span>
                </div>

                <div class="mt-3 space-y-2 text-[12px] tabular-nums">
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-slate-500 shrink-0">Produk:</span>
                        <span class="font-bold text-slate-900 text-right leading-snug">{{ $activeThread['product_summary'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Estimasi Berat:</span>
                        <span class="font-bold text-slate-900">{{ $activeThread['weight_kg'] }} kg</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-slate-500 shrink-0">Tujuan:</span>
                        <span class="font-bold text-slate-900 text-right leading-snug">{{ $activeThread['destination'] }}</span>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex items-start justify-between gap-3">
                        <span class="text-slate-500">Ongkir Sistem Awal:</span>
                        <div class="text-right">
                            <p class="font-bold {{ $activeThread['adjusted_shipping'] !== null ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                Rp {{ number_format($originalShip, 0, ',', '.') }}
                            </p>
                            <p class="text-[10.5px] text-slate-400">{{ $activeThread['original_expedition'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Form Atur Tarif Ongkir Manual --}}
            <div class="bg-white rounded-xl border border-[#99F6E4] shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-4">
                <div class="flex items-center gap-2 mb-3">
                    <svg width="16" height="16" class="w-4 h-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <h3 class="text-[13px] font-extrabold text-slate-900">Atur Tarif Ongkir Manual</h3>
                </div>

                <form method="POST" action="{{ route('admin.rtpu.pusat-pesan.adjust-shipping') }}" class="space-y-3 text-[12px]">
                    @csrf
                    <input type="hidden" name="thread_id" value="{{ $activeThread['id'] }}">

                    <div>
                        <label for="shippingExpedition" class="block text-[11.5px] font-bold text-slate-700 mb-1">Pilih Ekspedisi Alternatif</label>
                        @php
                            $expeditionOptions = [
                                'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                                'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)',
                            ];
                            $currentExpedition = in_array($activeThread['selected_expedition'] ?? '', $expeditionOptions, true)
                                ? $activeThread['selected_expedition']
                                : $expeditionOptions[0];
                            $isInitialSelfPickup = $currentExpedition === 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)';
                        @endphp
                        <select id="shippingExpedition" name="expedition" onchange="handleExpeditionChange()"
                                class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                            @foreach ($expeditionOptions as $expOpt)
                                <option value="{{ $expOpt }}" {{ $currentExpedition === $expOpt ? 'selected' : '' }}>{{ $expOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="newShippingCostInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Tarif Ongkir Baru (Rp)</label>
                        <div id="shippingCostWrapper" class="flex items-center rounded-lg border-2 {{ $isInitialSelfPickup ? 'border-slate-200 bg-slate-50' : 'border-[#00877A]/60 bg-white focus-within:border-[#00877A]' }} overflow-hidden">
                            <span class="px-3 py-1.5 text-[12px] font-bold text-slate-400 bg-slate-50 border-r border-slate-200">Rp</span>
                            <input id="newShippingCostInput" name="new_shipping_cost" type="number" min="0" step="1000" required
                                   value="{{ $isInitialSelfPickup ? 0 : (int) $suggestedShip }}"
                                   {{ $isInitialSelfPickup ? 'readonly' : '' }}
                                   oninput="recalcShippingSavings()"
                                   class="w-full px-3 py-1.5 text-[13.5px] font-extrabold tabular-nums focus:outline-none {{ $isInitialSelfPickup ? 'bg-slate-50 text-slate-600 cursor-not-allowed' : 'bg-white text-slate-900' }}">
                            <span id="shippingCostLockIcon" class="{{ $isInitialSelfPickup ? '' : 'hidden' }} pr-3 text-slate-400">
                                <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                        </div>
                        <p id="selfPickupInfoNote" class="{{ $isInitialSelfPickup ? '' : 'hidden' }} text-[11px] font-medium text-slate-600 mt-1 leading-snug">
                            Tarif Rp 0 &mdash; Pembeli mengambil langsung di Gedung RTPU PNJ Depok (bebas biaya ekspedisi)
                        </p>
                        <p id="shippingSavingsPreview" class="text-[11px] font-semibold text-[#00877A] mt-1 tabular-nums">
                            Potongan sebesar Rp {{ number_format($initialSavings, 0, ',', '.') }} dari tarif normal
                        </p>
                    </div>

                    <div>
                        <label for="shippingNotesInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Catatan Tambahan untuk Mitra</label>
                        <textarea id="shippingNotesInput" name="notes" rows="2"
                                  placeholder="Contoh: Dakotacargo / Indah Cargo, termasuk packing kayu &amp; asuransi"
                                  class="w-full px-3 py-1.5 text-[12px] text-slate-800 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white"></textarea>
                    </div>

                    <div class="space-y-2 pt-0.5">
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-[0.98]">
                            <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            <span>Kirim Penyesuaian Tarif Ongkir</span>
                        </button>

                        <a href="{{ route('admin.rtpu.validasi-b2b.index') }}"
                           class="w-full inline-flex items-center justify-center px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-bold transition-all active:scale-[0.98]">
                            Lihat Detail Pesanan
                        </a>
                    </div>
                </form>
            </div>

            {{-- Card 3: Info Kepatuhan Audit BLU --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-start gap-2.5 text-[11px] text-slate-600 leading-relaxed">
                <svg width="16" height="16" class="w-4 h-4 text-[#00877A] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                <span>Penyesuaian ongkir diawasi sistem audit internal <strong class="text-slate-800">BLU Politeknik Negeri Jakarta</strong> untuk kepatuhan tata kelola.</span>
            </div>
        </div>
    </div>
</div>

{{-- Modal Log Riwayat Nego Ongkir --}}
<div id="modalNegoLog" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-[640px] max-h-[85vh] overflow-y-auto">
        <div class="sticky top-0 bg-white px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-[15.5px] font-extrabold text-slate-900">Log Riwayat Penyesuaian Tarif Ongkir B2B</h3>
                <p class="text-[11.5px] text-slate-500">Jejak audit negosiasi kargo dan penerbitan tarif ekspedisi alternatif BLU PNJ.</p>
            </div>
            <button type="button" onclick="closeModal('modalNegoLog')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>
        <div class="p-5 divide-y divide-slate-100">
            @forelse ($negoLogs as $log)
                <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3 text-[12px] tabular-nums">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono font-bold text-[#00877A]">{{ $log['ref_code'] }}</span>
                            <span class="font-mono text-[11px] text-slate-400">{{ $log['order_code'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                Hemat Rp {{ number_format((float) $log['savings'], 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="font-bold text-slate-900 mt-1">{{ $log['company'] }}</p>
                        <p class="text-[11.5px] text-slate-500">
                            {{ $log['expedition'] }} &bull;
                            <span class="line-through text-slate-400">Rp {{ number_format((float) $log['original_cost'], 0, ',', '.') }}</span>
                            &rarr; <strong class="text-slate-800">Rp {{ number_format((float) $log['new_cost'], 0, ',', '.') }}</strong>
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-[10.5px] text-slate-400">{{ $log['timestamp'] }}</p>
                        <p class="text-[10.5px] font-semibold text-slate-600 mt-0.5">{{ $log['admin_name'] }}</p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-[12px] text-slate-500">Belum ada riwayat penyesuaian tarif ongkir.</p>
            @endforelse
        </div>
        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/70 flex justify-end rounded-b-xl">
            <button type="button" onclick="closeModal('modalNegoLog')" class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold active:scale-95">Tutup</button>
        </div>
    </div>
</div>

{{-- Modal Panduan SOP Logistik BLU PNJ --}}
<div id="modalSopLogistik" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-[560px] p-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-[15.5px] font-extrabold text-slate-900">Panduan SOP Kargo &amp; Ekspedisi BLU PNJ</h3>
            <button type="button" onclick="closeModal('modalSopLogistik')" class="p-1 text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <div class="mt-4 space-y-3 text-[12px] text-slate-600 leading-relaxed">
            <div class="p-3.5 rounded-xl bg-[#F0FDFA] border border-[#CCFBF1]">
                <p class="font-bold text-[#00877A]">Ketentuan Penyesuaian Tarif Logistik B2B</p>
                <p class="mt-1 text-slate-700">Jalur Pusat Pesan digunakan khusus untuk negosiasi tarif ekspedisi manual di luar kalkulasi otomatis checkout B2B, yakni melalui <strong>Kargo Rekanan / Ekspedisi Pihak Ketiga</strong> (misal Dakotacargo atau Indah Cargo) serta opsi <strong>Ambil Mandiri (Rp 0)</strong> di Gedung RTPU PNJ Depok.</p>
            </div>
            <ol class="list-decimal list-inside space-y-2">
                <li><strong class="text-slate-800">Kargo Rekanan / Ekspedisi Pihak Ketiga:</strong> Verifikasi berat total, dimensi, dan kebutuhan packing kayu bersama unit laboratorium, lalu cantumkan nama kurir pihak ketiga pada kolom catatan tambahan.</li>
                <li><strong class="text-slate-800">Ambil Mandiri (Self Pick-Up — Rp 0):</strong> Cocok untuk produk cetak/suvenir ringan Jurusan TGP atau pengambilan spesimen langsung oleh perwakilan mitra di loket Gedung RTPU PNJ Depok tanpa biaya ekspedisi.</li>
                <li><strong class="text-slate-800">Sinkronisasi Invoice &amp; BAST:</strong> Nota penyesuaian tarif langsung terhubung ke penagihan B2B (skema 100% Lunas) dan wajib disertai Berita Acara Serah Terima (BAST) digital saat serah terima barang.</li>
            </ol>
        </div>
        <div class="mt-5 flex justify-end">
            <button type="button" onclick="closeModal('modalSopLogistik')" class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold active:scale-95">Saya Mengerti</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const rtpuOriginalShipping = {{ (int) $originalShip }};
    const SELF_PICKUP_VALUE = 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)';
    let lastManualShippingCost = {{ (int) ($suggestedShip > 0 ? $suggestedShip : max(0, round($originalShip * 0.4, -3))) }};

    function handleExpeditionChange() {
        const select = document.getElementById('shippingExpedition');
        const input = document.getElementById('newShippingCostInput');
        const wrapper = document.getElementById('shippingCostWrapper');
        const lockIcon = document.getElementById('shippingCostLockIcon');
        const infoNote = document.getElementById('selfPickupInfoNote');
        if (!select || !input || !wrapper) return;

        const isSelfPickup = select.value === SELF_PICKUP_VALUE;
        if (isSelfPickup) {
            const currentVal = Number(input.value || 0);
            if (currentVal > 0) {
                lastManualShippingCost = currentVal;
            }
            input.value = 0;
            input.readOnly = true;
            input.className = 'w-full px-3 py-1.5 text-[13.5px] font-extrabold tabular-nums focus:outline-none bg-slate-50 text-slate-600 cursor-not-allowed';
            wrapper.className = 'flex items-center rounded-lg border-2 border-slate-200 bg-slate-50 overflow-hidden';
            if (lockIcon) lockIcon.classList.remove('hidden');
            if (infoNote) infoNote.classList.remove('hidden');
        } else {
            input.readOnly = false;
            if (Number(input.value || 0) === 0 && lastManualShippingCost > 0) {
                input.value = lastManualShippingCost;
            }
            input.className = 'w-full px-3 py-1.5 text-[13.5px] font-extrabold tabular-nums focus:outline-none bg-white text-slate-900';
            wrapper.className = 'flex items-center rounded-lg border-2 border-[#00877A]/60 bg-white overflow-hidden focus-within:border-[#00877A]';
            if (lockIcon) lockIcon.classList.add('hidden');
            if (infoNote) infoNote.classList.add('hidden');
        }

        recalcShippingSavings();
    }

    function recalcShippingSavings() {
        const select = document.getElementById('shippingExpedition');
        const input = document.getElementById('newShippingCostInput');
        const preview = document.getElementById('shippingSavingsPreview');
        if (!input || !preview) return;

        const isSelfPickup = select && select.value === SELF_PICKUP_VALUE;
        const val = isSelfPickup ? 0 : Math.max(0, Number(input.value || 0));
        if (!isSelfPickup && val > 0) {
            lastManualShippingCost = val;
        }
        const diff = rtpuOriginalShipping - val;

        if (isSelfPickup && rtpuOriginalShipping > 0) {
            preview.className = 'text-[11px] font-semibold text-[#00877A] mt-1 tabular-nums';
            preview.textContent = 'Potongan penuh 100% sebesar Rp ' + Math.round(rtpuOriginalShipping).toLocaleString('id-ID') + ' dari tarif normal';
        } else if (diff > 0) {
            preview.className = 'text-[11px] font-semibold text-[#00877A] mt-1 tabular-nums';
            preview.textContent = 'Potongan sebesar Rp ' + Math.round(diff).toLocaleString('id-ID') + ' dari tarif normal';
        } else if (diff === 0) {
            preview.className = 'text-[11px] font-semibold text-slate-500 mt-1 tabular-nums';
            preview.textContent = 'Sama dengan tarif ongkir normal sistem';
        } else {
            preview.className = 'text-[11px] font-semibold text-amber-600 mt-1 tabular-nums';
            preview.textContent = 'Penambahan biaya khusus sebesar Rp ' + Math.round(Math.abs(diff)).toLocaleString('id-ID');
        }
    }

    function openNegoLogModal() {
        document.getElementById('modalNegoLog').classList.remove('hidden');
    }

    function openSopLogistikModal() {
        document.getElementById('modalSopLogistik').classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const stream = document.getElementById('chatStreamContainer');
        if (stream) {
            stream.scrollTop = stream.scrollHeight;
        }
        handleExpeditionChange();
    });
</script>
@endpush
