@extends('admin-rtpu.layouts.app')

@section('title', 'Validasi Mitra (KYC)')

@section('content')
@php
    $activePayload = $activeMitraId && isset($mitraPayloads[$activeMitraId])
        ? $mitraPayloads[$activeMitraId]
        : null;
@endphp

<div class="space-y-5">
    {{-- Breadcrumb & Header Halaman (Frame 07) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500 mb-1 uppercase tracking-wider">
                <a href="{{ route('admin.rtpu.dashboard') }}" class="inline-flex items-center gap-1 hover:text-[#00877A]">
                    <svg width="13" height="13" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Konsol Monitoring RTPU</span>
                </a>
                <span class="text-slate-300">&rsaquo;</span>
                <span class="text-[#00877A]">Validasi Mitra</span>
            </nav>
            <h1 class="text-[22px] font-extrabold text-slate-900 tracking-tight leading-snug">
                Verifikasi &amp; Validasi Mitra Industri (KYC)
            </h1>
            <p class="text-[13px] text-slate-500 mt-0.5">
                Pemeriksaan kepatuhan dokumen legalitas calon mitra industri B2B dan pengesahan status KYC RTPU Politeknik Negeri Jakarta.
            </p>
        </div>

        <div class="shrink-0">
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.03)] text-[12px] tabular-nums">
                <span class="w-2 h-2 rounded-full {{ $kpis['pending'] > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                <strong class="text-slate-900">{{ $kpis['pending'] }} Calon Mitra</strong>
                <span class="text-slate-500">Memerlukan Tindakan KYC</span>
            </div>
        </div>
    </div>

    {{-- 3 KPI Ringkas (tabular-nums) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {{-- KPI 1: Menunggu Verifikasi KYC --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex items-center justify-between gap-3 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
            <div>
                <p class="text-[11.5px] font-bold uppercase tracking-wider text-slate-500">Menunggu Verifikasi KYC</p>
                <p class="text-[26px] font-extrabold text-amber-600 leading-none mt-2 tabular-nums">
                    {{ $kpis['pending'] }} <span class="text-[13px] font-semibold text-slate-400">Mitra</span>
                </p>
                <p class="text-[11.5px] text-slate-500 mt-1.5">Antrean pemeriksaan legalitas badan usaha</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/70 text-amber-600 flex items-center justify-center shrink-0">
                <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
        </div>

        {{-- KPI 2: Mitra Terverifikasi --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex items-center justify-between gap-3 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
            <div>
                <p class="text-[11.5px] font-bold uppercase tracking-wider text-slate-500">Mitra Terverifikasi</p>
                <p class="text-[26px] font-extrabold text-[#00877A] leading-none mt-2 tabular-nums">
                    {{ $kpis['approved'] }} <span class="text-[13px] font-semibold text-slate-400">Mitra</span>
                </p>
                <p class="text-[11.5px] text-[#00877A] font-medium mt-1.5">Aktif transaksi B2B &amp; penagihan BLU</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
            </div>
        </div>

        {{-- KPI 3: Ditolak / Perlu Perbaikan --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5 flex items-center justify-between gap-3 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md">
            <div>
                <p class="text-[11.5px] font-bold uppercase tracking-wider text-slate-500">Ditolak / Perlu Perbaikan</p>
                <p class="text-[26px] font-extrabold text-rose-600 leading-none mt-2 tabular-nums">
                    {{ $kpis['rejected'] }} <span class="text-[13px] font-semibold text-slate-400">Mitra</span>
                </p>
                <p class="text-[11.5px] text-slate-500 mt-1.5">Menunggu unggah ulang berkas KYC</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-200/70 text-rose-600 flex items-center justify-center shrink-0">
                <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </div>
        </div>
    </div>

    {{-- Split View: Daftar Mitra B2B (Kiri) + Panel Inspeksi KYC (Kanan) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri: Filter, Pencarian & Daftar Akun Mitra B2B --}}
        <div class="lg:col-span-4 space-y-3.5">
            <div class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-3.5 space-y-3">
                {{-- Pencarian --}}
                <form method="GET" action="{{ route('admin.rtpu.validasi-mitra') }}" class="relative">
                    @if ($statusFilter !== 'semua')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input id="localSearchInput" type="text" name="q" value="{{ $search }}" autocomplete="off"
                           placeholder="Cari perusahaan, email, atau NPWP..."
                           class="w-full pl-8 pr-3 py-2 text-[12px] bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                </form>

                {{-- Filter Status Pills --}}
                <div class="grid grid-cols-2 gap-1.5 text-[11px] tabular-nums">
                    @php
                        $statusTabs = [
                            'semua' => ['Semua', $kpis['total']],
                            'pending' => ['Menunggu Verifikasi', $kpis['pending']],
                            'approved' => ['Terverifikasi', $kpis['approved']],
                            'rejected' => ['Ditolak', $kpis['rejected']],
                        ];
                    @endphp
                    @foreach ($statusTabs as $sKey => [$sLabel, $sCount])
                        <a href="{{ route('admin.rtpu.validasi-mitra', array_filter(['status' => $sKey !== 'semua' ? $sKey : null, 'q' => $search !== '' ? $search : null])) }}"
                           class="px-2.5 py-1.5 rounded-lg text-center font-semibold transition-all active:scale-95 {{ $statusFilter === $sKey ? 'bg-[#00877A] text-white shadow-xs' : 'bg-slate-50 border border-slate-200/80 text-slate-600 hover:bg-slate-100' }}">
                            {{ $sLabel }} ({{ $sCount }})
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Live Search Banner --}}
            <div id="liveSearchBanner" class="hidden px-3.5 py-2 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-between text-[11.5px] text-slate-600">
                <span><strong id="liveSearchCount" class="text-slate-900 tabular-nums">0</strong> cocok untuk "<strong id="liveSearchQuery"></strong>"</span>
                <button type="button" onclick="clearGlobalSearch()" class="font-bold text-[#00877A] hover:underline">Reset</button>
            </div>

            {{-- Daftar Kartu Mitra B2B dari Tabel `users` --}}
            <div class="space-y-2.5">
                @forelse ($mitras as $mitra)
                    @php
                        $mp = $mitraPayloads[$mitra->id];
                        $isSelected = $activeMitraId === $mitra->id;
                        $badgeClasses = match ($mp['kyc_status']) {
                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                        };
                        $searchBlob = strtolower(implode(' ', [
                            $mp['company_name'],
                            $mp['pic_name'],
                            $mp['email'],
                            $mp['npwp'],
                            $mp['nib'],
                            $mp['status_label'],
                        ]));
                    @endphp
                    <button type="button"
                            data-searchable="true"
                            data-search-text="{{ $searchBlob }}"
                            data-mitra-card="{{ $mitra->id }}"
                            onclick='selectMitraKyc(@json($mp))'
                            class="w-full text-left rounded-lg border p-3.5 transition-all active:scale-[0.99] {{ $isSelected ? 'bg-white border-[#00877A] ring-1 ring-[#00877A]/30 shadow-sm' : 'bg-white border-slate-200/80 hover:border-slate-300 hover:bg-slate-50/40' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                                    <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h.01"/><path d="M9 13h.01"/><path d="M9 17h.01"/></svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-extrabold text-slate-900 truncate">{{ $mp['company_name'] }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $mp['email'] }}</p>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded border text-[9.5px] font-extrabold uppercase tracking-wide shrink-0 {{ $badgeClasses }}">
                                {{ $mp['kyc_status'] === 'approved' ? 'Terverifikasi' : ($mp['kyc_status'] === 'rejected' ? 'Ditolak' : 'Perlu Review') }}
                            </span>
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-slate-100 grid grid-cols-2 gap-2 text-[11px] tabular-nums">
                            <div>
                                <p class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">NPWP Badan</p>
                                <p class="font-mono font-semibold text-slate-700 truncate mt-0.5">{{ $mp['npwp'] }}</p>
                            </div>
                            <div>
                                <p class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">PIC / Kontak</p>
                                <p class="font-semibold text-slate-700 truncate mt-0.5">{{ $mp['pic_name'] }}</p>
                            </div>
                        </div>

                        <div class="mt-2.5 flex items-center justify-between text-[11px]">
                            <span class="font-semibold {{ $isSelected ? 'text-[#00877A]' : 'text-slate-400' }} flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isSelected ? 'bg-[#00877A]' : 'bg-slate-300' }}"></span>
                                <span>{{ $isSelected ? 'Sedang Ditinjau di Panel Inspeksi' : 'Klik untuk inspeksi KYC' }}</span>
                            </span>
                            <span class="text-slate-400 tabular-nums">{{ $mp['registered_at'] }}</span>
                        </div>
                    </button>
                @empty
                    <div class="bg-white rounded-lg border border-slate-200/80 p-6 text-center">
                        <p class="text-[13px] font-bold text-slate-800">Tidak ada mitra pada filter ini</p>
                        <p class="text-[11.5px] text-slate-500 mt-1">Ubah status filter atau kata kunci pencarian untuk melihat daftar mitra B2B.</p>
                        @if ($statusFilter !== 'semua' || $search !== '')
                            <a href="{{ route('admin.rtpu.validasi-mitra') }}" class="inline-block mt-3 px-3 py-1.5 rounded-lg bg-[#00877A] text-white text-[11.5px] font-semibold">Tampilkan Semua Mitra</a>
                        @endif
                    </div>
                @endforelse
            </div>

            {{-- Empty State Live Search --}}
            <div id="liveSearchEmptyState" class="hidden bg-white rounded-lg border border-slate-200/80 p-6 text-center">
                <p class="text-[13px] font-bold text-slate-800">Tidak ditemukan "<span id="liveSearchEmptyQuery"></span>"</p>
                <button type="button" onclick="clearGlobalSearch()" class="mt-2.5 px-3 py-1.5 rounded-lg border border-slate-200 text-[11.5px] font-semibold text-slate-700 hover:bg-slate-50">Reset Pencarian</button>
            </div>

            {{-- Box Standar Validasi KYC RTPU --}}
            <div class="rounded-lg bg-sky-50/70 border border-sky-200/80 p-3.5 text-[11.5px] text-slate-600 flex items-start gap-2.5">
                <svg width="16" height="16" class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <div class="leading-relaxed">
                    <p class="font-bold text-slate-800">Standar Validasi KYC RTPU</p>
                    <p class="mt-0.5">Dokumen KTP PIC, NPWP Badan, dan NIB diverifikasi sesuai tata kelola kepatuhan komersialisasi BLU Politeknik Negeri Jakarta sebelum aktivasi penagihan B2B 100% Lunas.</p>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Panel Detail Inspeksi KYC --}}
        <div class="lg:col-span-8">
            @if ($activePayload)
                <div id="kycInspectionPanel" class="bg-white rounded-lg border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
                    {{-- Header Identitas Perusahaan --}}
                    <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 id="kycCompanyName" class="text-[19px] font-extrabold text-slate-900 tracking-tight">{{ $activePayload['company_name'] }}</h2>
                                <span id="kycStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[10.5px] font-extrabold uppercase tracking-wide {{ $activePayload['kyc_status'] === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($activePayload['kyc_status'] === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200') }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $activePayload['kyc_status'] === 'approved' ? 'bg-emerald-500' : ($activePayload['kyc_status'] === 'rejected' ? 'bg-rose-500' : 'bg-amber-500') }}"></span>
                                    <span id="kycStatusText">{{ $activePayload['status_label'] }}</span>
                                </span>
                            </div>
                            <p class="text-[12px] text-slate-500 mt-1 tabular-nums">
                                ID Registrasi: <strong id="kycRegCode" class="font-mono text-slate-700">{{ $activePayload['reg_code'] }}</strong>
                                <span class="mx-1.5 text-slate-300">&bull;</span>
                                PIC: <strong id="kycPicName" class="text-slate-700">{{ $activePayload['pic_name'] }}</strong>
                                <span class="mx-1.5 text-slate-300">&bull;</span>
                                Terdaftar <span id="kycRegisteredAt">{{ $activePayload['registered_at'] }}</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 text-[11px] font-bold">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A]">
                                <svg width="13" height="13" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>NIB OSS</span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A]">
                                <svg width="13" height="13" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>NPWP DJP</span>
                            </span>
                        </div>
                    </div>

                    {{-- Profil Lengkap & Data Legalitas (tabular-nums) --}}
                    <div class="p-5 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 bg-slate-50/90 border border-slate-200/80 rounded-xl p-4 text-[12px] tabular-nums">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email Kemitraan</p>
                                <p id="kycEmail" class="font-semibold text-slate-800 mt-0.5 break-all">{{ $activePayload['email'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No. HP / WhatsApp PIC</p>
                                <p id="kycPhone" class="font-semibold text-slate-800 mt-0.5">{{ $activePayload['phone'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">NIK Penanggung Jawab (PIC)</p>
                                <p id="kycNik" class="font-mono font-bold text-slate-900 mt-0.5">{{ $activePayload['nik'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">NPWP Badan Usaha</p>
                                <p id="kycNpwp" class="font-mono font-bold text-slate-900 mt-0.5">{{ $activePayload['npwp'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor Induk Berusaha (NIB)</p>
                                <p id="kycNib" class="font-mono font-bold text-slate-900 mt-0.5">{{ $activePayload['nib'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Riwayat Pesanan B2B</p>
                                <p id="kycOrdersCount" class="font-bold text-[#00877A] mt-0.5">{{ $activePayload['orders_count'] }} Transaksi Tercatat</p>
                            </div>
                            <div class="sm:col-span-2 xl:col-span-3 pt-2 border-t border-slate-200/70">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Alamat Operasional Perusahaan</p>
                                <p id="kycAddress" class="font-medium text-slate-700 mt-0.5">{{ $activePayload['address'] }}</p>
                            </div>
                        </div>

                        {{-- 4 Kartu Dokumen Legalitas (KTP, NPWP, NIB, Profil Perusahaan PDF) --}}
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-[13.5px] font-extrabold text-slate-900 flex items-center gap-2">
                                    <svg width="16" height="16" class="w-4 h-4 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                    <span>Berkas Legalitas Utama (4 Dokumen KYC)</span>
                                </h3>
                                <span class="text-[11px] text-slate-500">Enkripsi penyimpanan standar BLU PNJ</span>
                            </div>

                            <div id="kycDocsGrid" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                @foreach (['ktp', 'npwp', 'nib', 'profil'] as $docKey)
                                    @php
                                        $doc = $activePayload['docs'][$docKey];
                                        $file = $doc['file'];
                                    @endphp
                                    <div class="min-w-0 overflow-hidden rounded-xl border border-slate-200/90 bg-white p-3.5 flex flex-col justify-between gap-3">
                                        <div class="flex items-start justify-between gap-2 min-w-0">
                                            <div class="min-w-0 flex-1">
                                                <p class="text-[12.5px] font-extrabold text-slate-900 truncate" title="{{ $doc['title'] }}">{{ $doc['title'] }}</p>
                                                <p class="text-[11px] text-slate-500 mt-0.5 truncate" title="{{ $file ? $file['filename'] : $doc['fallback_status'] }}">
                                                    @if ($file)
                                                        Lampiran: <span class="font-mono text-slate-700">{{ $file['filename'] }}</span>
                                                    @else
                                                        {{ $doc['fallback_status'] }}
                                                    @endif
                                                </p>
                                            </div>
                                            @if ($file || $doc['is_demo'])
                                                <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[9.5px] font-extrabold uppercase shrink-0">
                                                    {{ $file ? 'Terunggah' : 'Data Demo' }}
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-500 text-[9.5px] font-bold uppercase shrink-0">
                                                    Opsional
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Area Pratinjau Aman (Tanpa Broken Image + Lightbox Perbesar) --}}
                                        @if ($file && $file['is_image'])
                                            <button type="button"
                                                    data-preview-url="{{ $file['url'] }}"
                                                    data-preview-title="{{ $doc['title'] }}"
                                                    data-preview-filename="{{ $file['filename'] }}"
                                                    onclick="openKycPreviewModal(this.dataset.previewUrl, this.dataset.previewTitle, this.dataset.previewFilename)"
                                                    title="Klik untuk memperbesar {{ $doc['title'] }}"
                                                    class="cursor-pointer group relative w-full rounded-lg overflow-hidden border border-slate-200 bg-slate-100 h-36 flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-[#00877A]/30">
                                                <img src="{{ $file['url'] }}" alt="{{ $doc['title'] }}" class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-[1.03]">
                                                <div class="absolute inset-0 bg-slate-900/0 group-hover:bg-slate-900/45 transition-colors duration-200 flex items-center justify-center">
                                                    <span class="opacity-0 group-hover:opacity-100 transition-opacity duration-200 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 text-slate-900 text-[11px] font-bold shadow-md">
                                                        <svg width="14" height="14" class="w-3.5 h-3.5 text-[#00877A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                                                        <span>Klik untuk perbesar</span>
                                                    </span>
                                                </div>
                                            </button>
                                        @elseif ($docKey === 'npwp' && $doc['is_demo'])
                                            <div class="rounded-lg bg-slate-900 text-white p-3.5 h-32 flex flex-col justify-between">
                                                <div class="flex items-center justify-between text-[9.5px] text-slate-300 font-bold tracking-wider uppercase">
                                                    <span>KEMENTERIAN KEUANGAN RI</span>
                                                    <span class="text-amber-400">DITJEN PAJAK</span>
                                                </div>
                                                <div>
                                                    <p class="text-[9px] text-slate-400 uppercase">Nomor Pokok Wajib Pajak</p>
                                                    <p class="font-mono text-[13.5px] font-bold tracking-wider text-white tabular-nums mt-0.5">{{ $activePayload['npwp'] }}</p>
                                                </div>
                                                <div class="flex items-center justify-between text-[10px]">
                                                    <span class="font-semibold text-slate-200 truncate pr-2">{{ strtoupper($activePayload['company_name']) }}</span>
                                                    <span class="w-6 h-4 rounded bg-amber-400/90 shrink-0"></span>
                                                </div>
                                            </div>
                                        @elseif ($docKey === 'nib' && $doc['is_demo'])
                                            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 h-32 flex flex-col justify-between text-[11px]">
                                                <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                                                    <span class="font-extrabold text-slate-800 text-[10.5px]">LEMBAGA OSS &mdash; BKPM RI</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-[#F0FDFA] text-[#00877A] font-bold text-[9px] border border-[#99F6E4]">VERIFIED OSS</span>
                                                </div>
                                                <div class="space-y-0.5 tabular-nums">
                                                    <p class="text-[10px] text-slate-400">Nomor Induk Berusaha:</p>
                                                    <p class="font-mono font-extrabold text-slate-900 text-[13px]">{{ $activePayload['nib'] }}</p>
                                                    <p class="text-[10.5px] text-slate-600 truncate">{{ $activePayload['company_name'] }}</p>
                                                </div>
                                            </div>
                                        @elseif ($docKey === 'ktp' && $doc['is_demo'])
                                            <div class="rounded-lg bg-sky-50/80 border border-sky-200/80 p-3.5 h-32 flex flex-col justify-between text-[11px]">
                                                <div class="flex items-center justify-between border-b border-sky-200/70 pb-1.5">
                                                    <span class="font-extrabold text-sky-900 text-[10.5px]">IDENTITAS PENANGGUNG JAWAB (KTP)</span>
                                                    <span class="text-[9.5px] font-bold text-sky-700">TERLAMPIR</span>
                                                </div>
                                                <div class="tabular-nums">
                                                    <p class="text-[10px] text-slate-500">NIK PIC Terdaftar:</p>
                                                    <p class="font-mono font-extrabold text-slate-900 text-[13px]">{{ $activePayload['nik'] }}</p>
                                                    <p class="text-[11px] font-semibold text-slate-700 mt-0.5 truncate">{{ $activePayload['pic_name'] }}</p>
                                                </div>
                                            </div>
                                        @else
                                            <div class="rounded-lg bg-slate-50 border border-dashed border-slate-200 h-32 flex flex-col items-center justify-center text-center px-4">
                                                <svg width="22" height="22" class="w-5 h-5 text-slate-400 mb-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                                <p class="text-[11.5px] font-semibold text-slate-600">{{ $file ? 'Dokumen PDF Tersedia' : $doc['fallback_status'] }}</p>
                                                @if ($file)
                                                    <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-1.5 text-[11px] font-bold text-[#00877A] hover:underline">Buka Lampiran PDF &rarr;</a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Catatan Verifikator Terakhir --}}
                        <div id="kycNoteWrap" class="{{ $activePayload['note'] ? '' : 'hidden' }} rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-[12px]">
                            <p class="text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">Catatan Verifikator RTPU Terakhir</p>
                            <p id="kycNoteText" class="text-slate-700 mt-1 leading-relaxed">{{ $activePayload['note'] }}</p>
                        </div>
                    </div>

                    {{-- Footer Aksi Verifikasi Nyata ke PostgreSQL --}}
                    <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-2 text-[11.5px] text-slate-600 max-w-md">
                            <svg width="16" height="16" class="w-4 h-4 text-[#00877A] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                            <span>Persetujuan KYC mengaktifkan akses pemesanan B2B, negosiasi logistik, dan penerbitan Invoice BLU 100% Lunas.</span>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            <button type="button" id="kycRejectBtn" onclick="openKycRejectModal()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-[12.5px] font-bold transition-all active:scale-95">
                                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                <span>Tolak / Minta Perbaikan</span>
                            </button>

                            <button type="button" id="kycApproveBtn" onclick="openKycApproveModal()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95">
                                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                <span>Setujui &amp; Verifikasi KYC</span>
                            </button>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-white rounded-lg border border-slate-200/80 p-12 text-center">
                    <div class="w-12 h-12 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <svg width="24" height="24" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <p class="text-[14px] font-extrabold text-slate-800">Pilih Mitra Industri untuk Inspeksi KYC</p>
                    <p class="text-[12px] text-slate-500 mt-1">Belum ada akun Mitra B2B yang cocok dengan kriteria filter saat ini.</p>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Setujui & Verifikasi Mitra (Nuansa PNJ Teal) --}}
<div id="modalKycApprove" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[460px] p-5">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
            </div>
            <div class="min-w-0">
                <h3 class="text-[15.5px] font-extrabold text-slate-900">Setujui &amp; Verifikasi Mitra KYC?</h3>
                <p class="text-[12.5px] text-slate-600 mt-1 leading-relaxed">
                    Anda akan mengesahkan legalitas <strong id="approveModalCompany" class="text-slate-900">-</strong> sehingga mitra dapat bertransaksi penuh pada layanan B2B BLU PNJ.
                </p>
            </div>
        </div>

        <form id="kycApproveForm" method="POST" action="{{ $activePayload['approve_url'] ?? '' }}" class="mt-4 space-y-3.5">
            @csrf
            <div>
                <label for="kycApprovalNote" class="block text-[11.5px] font-bold text-slate-700 mb-1">Catatan Verifikator (Opsional)</label>
                <textarea id="kycApprovalNote" name="approval_note" rows="2"
                          placeholder="Contoh: Dokumen NIB, NPWP, dan KTP PIC terverifikasi lengkap dan valid."
                          class="w-full px-3 py-2 text-[12px] text-slate-800 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modalKycApprove')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold active:scale-95">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm active:scale-95">
                    Ya, Setujui &amp; Verifikasi
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tolak / Minta Perbaikan KYC (Alasan Wajib) --}}
<div id="modalKycReject" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-rose-500 w-full max-w-[460px] p-5">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </div>
            <div class="min-w-0">
                <h3 class="text-[15.5px] font-extrabold text-slate-900">Tolak / Minta Perbaikan KYC</h3>
                <p class="text-[12.5px] text-slate-600 mt-1 leading-relaxed">
                    Cantumkan alasan penolakan atau berkas legalitas yang perlu dilengkapi oleh <strong id="rejectModalCompany" class="text-slate-900">-</strong>.
                </p>
            </div>
        </div>

        <form id="kycRejectForm" method="POST" action="{{ $activePayload['reject_url'] ?? '' }}" onsubmit="return validateKycRejectForm()" class="mt-4 space-y-3.5">
            @csrf
            <div>
                <label for="kycRejectionReason" class="block text-[11.5px] font-bold text-rose-700 mb-1">
                    Alasan Penolakan / Perbaikan KYC <span class="text-rose-600">*</span>
                </label>
                <textarea id="kycRejectionReason" name="rejection_reason" rows="3" required
                          placeholder="Tuliskan alasan spesifik minimal 10 karakter (misal: Foto NPWP kurang terbaca atau nomor NIB tidak sesuai)..."
                          class="w-full px-3 py-2 text-[12px] text-slate-800 bg-white border border-rose-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500"></textarea>
                <p id="kycRejectErr" class="hidden text-[11px] font-semibold text-rose-600 mt-1">Alasan penolakan wajib diisi minimal 10 karakter.</p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modalKycReject')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold active:scale-95">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[12px] font-bold shadow-sm active:scale-95">
                    Kirim Penolakan KYC
                </button>
            </div>
        </form>
    </div>
</div>
{{-- Modal Pop-Up Lightbox Pratinjau Dokumen KYC (Foto KTP, NPWP, & Lampiran Gambar) --}}
<div id="modalKycDocPreview"
     onclick="if (event.target === this) closeKycPreviewModal()"
     class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/75 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
        {{-- Header Modal --}}
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="w-8 h-8 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="kycPreviewTitle" class="text-[14.5px] font-extrabold text-slate-900 truncate">Pratinjau Dokumen KYC</h3>
                    <p id="kycPreviewFilename" class="text-[11px] font-mono text-slate-500 truncate mt-0.5">-</p>
                </div>
            </div>
            <button type="button" onclick="closeKycPreviewModal()"
                    title="Tutup pratinjau (Esc)"
                    class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors active:scale-95 shrink-0">
                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        {{-- Area Gambar Full-Size Tajam --}}
        <div class="p-4 sm:p-5 bg-slate-100/90 flex-1 overflow-auto flex items-center justify-center min-h-[260px]">
            <img id="kycPreviewImg"
                 src=""
                 alt="Pratinjau Dokumen KYC"
                 class="max-h-[75vh] w-auto max-w-full object-contain rounded-lg shadow-md bg-white">
        </div>

        {{-- Footer Aksi --}}
        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/80 flex flex-wrap items-center justify-between gap-2.5 shrink-0">
            <span class="text-[11px] text-slate-500">Tekan <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-200 font-mono text-[10px] text-slate-700">Esc</kbd> atau klik area gelap untuk menutup.</span>
            <div class="flex flex-wrap items-center gap-2">
                <a id="kycPreviewOpenTab" href="#" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold transition-all active:scale-95">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    <span>Buka di Tab Baru</span>
                </a>
                <a id="kycPreviewDownload" href="#" download
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Unduh</span>
                </a>
                <button type="button" onclick="closeKycPreviewModal()"
                        class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-[12px] font-semibold transition-all active:scale-95">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentKycMitra = @json($activePayload);

    function openKycPreviewModal(url, title, filename) {
        if (!url) return;
        const modal = document.getElementById('modalKycDocPreview');
        const img = document.getElementById('kycPreviewImg');
        const titleEl = document.getElementById('kycPreviewTitle');
        const filenameEl = document.getElementById('kycPreviewFilename');
        const openTabEl = document.getElementById('kycPreviewOpenTab');
        const downloadEl = document.getElementById('kycPreviewDownload');
        if (!modal || !img) return;

        img.src = url;
        img.alt = title || 'Pratinjau Dokumen KYC';
        if (titleEl) titleEl.textContent = title || 'Pratinjau Dokumen KYC';
        if (filenameEl) {
            filenameEl.textContent = filename || '-';
            filenameEl.title = filename || '';
        }
        if (openTabEl) openTabEl.href = url;
        if (downloadEl) {
            downloadEl.href = url;
            downloadEl.setAttribute('download', filename || 'dokumen-kyc');
        }

        modal.classList.remove('hidden');
    }

    function closeKycPreviewModal() {
        const modal = document.getElementById('modalKycDocPreview');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function renderDocCard(docKey, doc, mitra) {
        const file = doc.file;
        const badgeHtml = (file || doc.is_demo)
            ? `<span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[9.5px] font-extrabold uppercase shrink-0">${file ? 'Terunggah' : 'Data Demo'}</span>`
            : `<span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-500 text-[9.5px] font-bold uppercase shrink-0">Opsional</span>`;

        const subtitleTitle = file ? file.filename : doc.fallback_status;
        const subtitleHtml = file
            ? `Lampiran: <span class="font-mono text-slate-700">${escapeHtml(file.filename)}</span>`
            : escapeHtml(doc.fallback_status);

        let previewHtml = '';
        if (file && file.is_image) {
            previewHtml = `
                <button type="button"
                        data-preview-url="${escapeHtml(file.url)}"
                        data-preview-title="${escapeHtml(doc.title)}"
                        data-preview-filename="${escapeHtml(file.filename)}"
                        onclick="openKycPreviewModal(this.dataset.previewUrl, this.dataset.previewTitle, this.dataset.previewFilename)"
                        title="Klik untuk memperbesar ${escapeHtml(doc.title)}"
                        class="cursor-pointer group relative w-full rounded-lg overflow-hidden border border-slate-200 bg-slate-100 h-36 flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-[#00877A]/30">
                    <img src="${escapeHtml(file.url)}" alt="${escapeHtml(doc.title)}" class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-[1.03]">
                    <div class="absolute inset-0 bg-slate-900/0 group-hover:bg-slate-900/45 transition-colors duration-200 flex items-center justify-center">
                        <span class="opacity-0 group-hover:opacity-100 transition-opacity duration-200 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 text-slate-900 text-[11px] font-bold shadow-md">
                            <svg width="14" height="14" class="w-3.5 h-3.5 text-[#00877A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                            <span>Klik untuk perbesar</span>
                        </span>
                    </div>
                </button>`;
        } else if (docKey === 'npwp' && doc.is_demo) {
            previewHtml = `
                <div class="rounded-lg bg-slate-900 text-white p-3.5 h-32 flex flex-col justify-between">
                    <div class="flex items-center justify-between text-[9.5px] text-slate-300 font-bold tracking-wider uppercase">
                        <span>KEMENTERIAN KEUANGAN RI</span><span class="text-amber-400">DITJEN PAJAK</span>
                    </div>
                    <div>
                        <p class="text-[9px] text-slate-400 uppercase">Nomor Pokok Wajib Pajak</p>
                        <p class="font-mono text-[13.5px] font-bold tracking-wider text-white tabular-nums mt-0.5">${escapeHtml(mitra.npwp)}</p>
                    </div>
                    <div class="flex items-center justify-between text-[10px]">
                        <span class="font-semibold text-slate-200 truncate pr-2">${escapeHtml((mitra.company_name || '').toUpperCase())}</span>
                        <span class="w-6 h-4 rounded bg-amber-400/90 shrink-0"></span>
                    </div>
                </div>`;
        } else if (docKey === 'nib' && doc.is_demo) {
            previewHtml = `
                <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 h-32 flex flex-col justify-between text-[11px]">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                        <span class="font-extrabold text-slate-800 text-[10.5px]">LEMBAGA OSS &mdash; BKPM RI</span>
                        <span class="px-1.5 py-0.5 rounded bg-[#F0FDFA] text-[#00877A] font-bold text-[9px] border border-[#99F6E4]">VERIFIED OSS</span>
                    </div>
                    <div class="space-y-0.5 tabular-nums">
                        <p class="text-[10px] text-slate-400">Nomor Induk Berusaha:</p>
                        <p class="font-mono font-extrabold text-slate-900 text-[13px]">${escapeHtml(mitra.nib)}</p>
                        <p class="text-[10.5px] text-slate-600 truncate">${escapeHtml(mitra.company_name)}</p>
                    </div>
                </div>`;
        } else if (docKey === 'ktp' && doc.is_demo) {
            previewHtml = `
                <div class="rounded-lg bg-sky-50/80 border border-sky-200/80 p-3.5 h-32 flex flex-col justify-between text-[11px]">
                    <div class="flex items-center justify-between border-b border-sky-200/70 pb-1.5">
                        <span class="font-extrabold text-sky-900 text-[10.5px]">IDENTITAS PENANGGUNG JAWAB (KTP)</span>
                        <span class="text-[9.5px] font-bold text-sky-700">TERLAMPIR</span>
                    </div>
                    <div class="tabular-nums">
                        <p class="text-[10px] text-slate-500">NIK PIC Terdaftar:</p>
                        <p class="font-mono font-extrabold text-slate-900 text-[13px]">${escapeHtml(mitra.nik)}</p>
                        <p class="text-[11px] font-semibold text-slate-700 mt-0.5 truncate">${escapeHtml(mitra.pic_name)}</p>
                    </div>
                </div>`;
        } else {
            const pdfLink = file ? `<a href="${escapeHtml(file.url)}" target="_blank" rel="noopener noreferrer" class="mt-1.5 text-[11px] font-bold text-[#00877A] hover:underline">Buka Lampiran PDF &rarr;</a>` : '';
            previewHtml = `
                <div class="rounded-lg bg-slate-50 border border-dashed border-slate-200 h-32 flex flex-col items-center justify-center text-center px-4">
                    <svg width="22" height="22" class="w-5 h-5 text-slate-400 mb-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <p class="text-[11.5px] font-semibold text-slate-600">${file ? 'Dokumen PDF Tersedia' : escapeHtml(doc.fallback_status)}</p>
                    ${pdfLink}
                </div>`;
        }

        return `
            <div class="min-w-0 overflow-hidden rounded-xl border border-slate-200/90 bg-white p-3.5 flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-2 min-w-0">
                    <div class="min-w-0 flex-1">
                        <p class="text-[12.5px] font-extrabold text-slate-900 truncate" title="${escapeHtml(doc.title)}">${escapeHtml(doc.title)}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5 truncate" title="${escapeHtml(subtitleTitle)}">${subtitleHtml}</p>
                    </div>
                    ${badgeHtml}
                </div>
                ${previewHtml}
            </div>`;
    }

    function selectMitraKyc(mitra) {
        currentKycMitra = mitra;

        document.querySelectorAll('[data-mitra-card]').forEach(function (card) {
            const isActive = Number(card.getAttribute('data-mitra-card')) === Number(mitra.id);
            card.classList.toggle('border-[#00877A]', isActive);
            card.classList.toggle('ring-1', isActive);
            card.classList.toggle('ring-[#00877A]/30', isActive);
            card.classList.toggle('shadow-sm', isActive);
            card.classList.toggle('border-slate-200/80', !isActive);
        });

        document.getElementById('kycCompanyName').textContent = mitra.company_name;
        document.getElementById('kycRegCode').textContent = mitra.reg_code;
        document.getElementById('kycPicName').textContent = mitra.pic_name;
        document.getElementById('kycRegisteredAt').textContent = mitra.registered_at;
        document.getElementById('kycEmail').textContent = mitra.email;
        document.getElementById('kycPhone').textContent = mitra.phone;
        document.getElementById('kycNik').textContent = mitra.nik;
        document.getElementById('kycNpwp').textContent = mitra.npwp;
        document.getElementById('kycNib').textContent = mitra.nib;
        document.getElementById('kycOrdersCount').textContent = mitra.orders_count + ' Transaksi Tercatat';
        document.getElementById('kycAddress').textContent = mitra.address;

        const badge = document.getElementById('kycStatusBadge');
        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[10.5px] font-extrabold uppercase tracking-wide ' +
            (mitra.kyc_status === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : (mitra.kyc_status === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200'
                    : 'bg-amber-50 text-amber-700 border-amber-200'));
        badge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${mitra.kyc_status === 'approved' ? 'bg-emerald-500' : (mitra.kyc_status === 'rejected' ? 'bg-rose-500' : 'bg-amber-500')}"></span><span>${escapeHtml(mitra.status_label)}</span>`;

        const docsGrid = document.getElementById('kycDocsGrid');
        if (docsGrid && mitra.docs) {
            docsGrid.innerHTML = ['ktp', 'npwp', 'nib', 'profil']
                .map(k => renderDocCard(k, mitra.docs[k], mitra))
                .join('');
        }

        const noteWrap = document.getElementById('kycNoteWrap');
        const noteText = document.getElementById('kycNoteText');
        if (mitra.note) {
            noteText.textContent = mitra.note;
            noteWrap.classList.remove('hidden');
        } else {
            noteWrap.classList.add('hidden');
        }
    }

    function openKycApproveModal() {
        if (!currentKycMitra) return;
        document.getElementById('approveModalCompany').textContent = currentKycMitra.company_name;
        document.getElementById('kycApproveForm').action = currentKycMitra.approve_url;
        document.getElementById('kycApprovalNote').value = '';
        document.getElementById('modalKycApprove').classList.remove('hidden');
    }

    function openKycRejectModal() {
        if (!currentKycMitra) return;
        document.getElementById('rejectModalCompany').textContent = currentKycMitra.company_name;
        document.getElementById('kycRejectForm').action = currentKycMitra.reject_url;
        document.getElementById('kycRejectionReason').value = '';
        document.getElementById('kycRejectErr').classList.add('hidden');
        document.getElementById('modalKycReject').classList.remove('hidden');
    }

    function validateKycRejectForm() {
        const val = (document.getElementById('kycRejectionReason').value || '').trim();
        const err = document.getElementById('kycRejectErr');
        if (val.length < 10) {
            err.classList.remove('hidden');
            return false;
        }
        err.classList.add('hidden');
        return true;
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeKycPreviewModal();
            if (typeof closeModal === 'function') {
                closeModal('modalKycApprove');
                closeModal('modalKycReject');
            }
        }
    });
</script>
@endpush
