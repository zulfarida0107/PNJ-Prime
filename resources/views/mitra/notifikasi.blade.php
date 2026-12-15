@extends('mitra.layouts.app')

@section('title', 'Notifikasi & Pemberitahuan — PNJ Prime B2B')
@section('nav', 'notifikasi')
@section('search_placeholder', 'Cari notifikasi pesanan, invoice, reservasi lab, atau info sistem...')

@php
    $systemSubLabels = [
        'semua' => 'Semua Sistem',
        'keamanan' => 'Keamanan & Akses',
        'pemeliharaan' => 'Pemeliharaan & Downtime',
        'kebijakan' => 'Kebijakan & Legalitas',
        'pembaruan' => 'Pembaruan Layanan',
    ];

    $toneBadgeClasses = [
        'teal' => 'bg-[#E6F4F2] text-[#007266] border-teal-200',
        'sky' => 'bg-sky-50 text-sky-700 border-sky-200',
        'amber' => 'bg-amber-50 text-amber-800 border-amber-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'rose' => 'bg-rose-50 text-rose-700 border-rose-200',
    ];

    $toneIconClasses = [
        'teal' => 'bg-[#E6F4F2] text-[#00877A] border-teal-200/70',
        'sky' => 'bg-sky-50 text-sky-700 border-sky-200/70',
        'amber' => 'bg-amber-50 text-amber-700 border-amber-200/70',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200/70',
        'rose' => 'bg-rose-50 text-rose-700 border-rose-200/70',
    ];
@endphp

@section('content')
<div class="space-y-4">
    {{-- ===================================================================== --}}
    {{-- BREADCRUMB & HEADER                                                   --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <nav class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ route('b2b.dashboard') }}" class="hover:text-[#00877A] transition-colors">Beranda</a>
                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                <span class="font-semibold text-[#00877A]">Notifikasi &amp; Pemberitahuan</span>
            </nav>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Notifikasi &amp; Pemberitahuan</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Pemberitahuan terkini mengenai status pesanan produk, penerbitan invoice BLU, aktivitas reservasi laboratorium, dan pembaruan sistem.
            </p>
        </div>

        <form method="POST" action="{{ route('b2b.notifikasi.read-all') }}" id="notif-mark-all-form">
            @csrf
            <button type="submit"
                    id="notif-mark-all-btn"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white px-3.5 py-2 text-xs font-semibold text-[#00877A] transition-colors hover:border-[#00877A]/40 hover:bg-[#F0FDFA] active:scale-[0.98] disabled:opacity-50"
                    {{ $counts['belum_dibaca'] === 0 ? 'disabled' : '' }}>
                <svg width="15" height="15" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 7 17l-5-5"/>
                    <path d="m22 10-7.5 7.5L13 16"/>
                </svg>
                <span>Tandai semua sudah dibaca</span>
            </button>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- 3 TAB FILTER FUNGSIONAL: SEMUA | BELUM DIBACA | SISTEM                --}}
    {{-- ===================================================================== --}}
    <div class="border-b border-slate-200">
        <div class="flex flex-wrap items-center gap-6 text-xs" role="tablist" aria-label="Filter kategori notifikasi">
            <button type="button"
                    role="tab"
                    data-notif-tab="semua"
                    aria-selected="{{ $activeTab === 'semua' ? 'true' : 'false' }}"
                    class="notif-tab-btn inline-flex items-center gap-2 border-b-2 pb-2.5 transition-colors {{ $activeTab === 'semua' ? 'border-[#00877A] font-bold text-[#00877A]' : 'border-transparent font-semibold text-slate-500 hover:text-slate-800' }}">
                <span>Semua</span>
                <span id="notif-badge-semua"
                      class="tabular-nums rounded-full px-2 py-0.5 text-[10px] font-bold {{ $activeTab === 'semua' ? 'bg-[#00877A] text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $counts['semua'] }}
                </span>
            </button>

            <button type="button"
                    role="tab"
                    data-notif-tab="belum_dibaca"
                    aria-selected="{{ $activeTab === 'belum_dibaca' ? 'true' : 'false' }}"
                    class="notif-tab-btn inline-flex items-center gap-2 border-b-2 pb-2.5 transition-colors {{ $activeTab === 'belum_dibaca' ? 'border-[#00877A] font-bold text-[#00877A]' : 'border-transparent font-semibold text-slate-500 hover:text-slate-800' }}">
                <span>Belum Dibaca</span>
                <span id="notif-badge-belum"
                      class="tabular-nums rounded-full px-2 py-0.5 text-[10px] font-bold {{ $activeTab === 'belum_dibaca' ? 'bg-[#00877A] text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $counts['belum_dibaca'] }}
                </span>
            </button>

            <button type="button"
                    role="tab"
                    data-notif-tab="sistem"
                    aria-selected="{{ $activeTab === 'sistem' ? 'true' : 'false' }}"
                    class="notif-tab-btn inline-flex items-center gap-2 border-b-2 pb-2.5 transition-colors {{ $activeTab === 'sistem' ? 'border-[#00877A] font-bold text-[#00877A]' : 'border-transparent font-semibold text-slate-500 hover:text-slate-800' }}">
                <span>Sistem</span>
                <span id="notif-badge-sistem"
                      class="tabular-nums rounded-full px-2 py-0.5 text-[10px] font-bold {{ $activeTab === 'sistem' ? 'bg-[#00877A] text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $counts['sistem'] }}
                </span>
            </button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- SUB-FILTER PILLS KHUSUS TAB SISTEM (13b)                              --}}
    {{-- ===================================================================== --}}
    <div id="notif-system-subbar" class="{{ $activeTab === 'sistem' ? 'flex' : 'hidden' }} flex-wrap items-center gap-2">
        @foreach ($systemSubLabels as $subKey => $subLabel)
            @php
                $isActiveSub = $activeSystemSub === $subKey;
                $subCount = $systemSubCounts[$subKey] ?? 0;
            @endphp
            <button type="button"
                    data-system-sub="{{ $subKey }}"
                    class="notif-sub-pill inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold transition-colors active:scale-[0.98] {{ $isActiveSub ? 'border-[#00877A] bg-[#00877A] text-white' : 'border-slate-200/80 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50' }}">
                <span>{{ $subLabel }}</span>
                <span class="tabular-nums text-[10px] opacity-90">({{ $subCount }})</span>
            </button>
        @endforeach
    </div>

    {{-- ===================================================================== --}}
    {{-- KONTAINER DAFTAR MENYATU SERAGAM (MENGACU 13a & 13b)                  --}}
    {{-- ===================================================================== --}}
    <section id="notif-list-container"
             class="overflow-hidden rounded-lg border border-slate-200/80 bg-white divide-y divide-slate-100">
        @foreach ($notifications as $notif)
            @php
                $isUnread = ! $notif['is_read'];
                $tone = $notif['category_tone'] ?? 'teal';
                $badgeClass = $toneBadgeClasses[$tone] ?? $toneBadgeClasses['teal'];
                $iconClass = $toneIconClasses[$tone] ?? $toneIconClasses['teal'];
                $searchText = strtolower(implode(' ', [
                    $notif['title'],
                    $notif['body'],
                    $notif['category_label'],
                    $notif['time_label'],
                ]));
            @endphp
            <article data-search-item
                     data-search-text="{{ $searchText }}"
                     data-notif-id="{{ $notif['id'] }}"
                     data-is-unread="{{ $isUnread ? '1' : '0' }}"
                     data-is-system="{{ $notif['is_system'] ? '1' : '0' }}"
                     data-system-sub="{{ $notif['system_sub'] ?? '' }}"
                     data-status-match="1"
                     class="notif-row relative flex items-start gap-3.5 border-l-[3px] px-5 py-4 transition-colors {{ $isUnread ? 'border-l-[#00877A] bg-[#F0FDFA]/55 hover:bg-[#F0FDFA]/85' : 'border-l-transparent bg-white hover:bg-slate-50/70' }}">

                {{-- Ikon Kategori --}}
                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border {{ $iconClass }}">
                    @if ($notif['icon'] === 'invoice')
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="8" y1="13" x2="16" y2="13"/>
                            <line x1="8" y1="17" x2="13" y2="17"/>
                        </svg>
                    @elseif ($notif['icon'] === 'lab')
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 3h6"/>
                            <path d="M10 3v6L4.5 19a1.5 1.5 0 0 0 1.3 2.2h12.4a1.5 1.5 0 0 0 1.3-2.2L14 9V3"/>
                            <path d="M7.5 14h9"/>
                        </svg>
                    @elseif ($notif['icon'] === 'qr')
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <path d="M14 14h3v3h-3zM20 14v7h-6"/>
                        </svg>
                    @elseif ($notif['icon'] === 'security')
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    @elseif ($notif['icon'] === 'maintenance')
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="3" width="20" height="7" rx="1"/>
                            <rect x="2" y="14" width="20" height="7" rx="1"/>
                            <line x1="6" y1="6.5" x2="6.01" y2="6.5"/>
                            <line x1="6" y1="17.5" x2="6.01" y2="17.5"/>
                        </svg>
                    @elseif ($notif['icon'] === 'compliance')
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    @elseif ($notif['icon'] === 'policy' || $notif['icon'] === 'bast')
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <path d="m9 15 2 2 4-4"/>
                        </svg>
                    @else
                        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                            <rect x="9" y="3" width="6" height="4" rx="1"/>
                            <path d="m9 14 2 2 4-4"/>
                        </svg>
                    @endif
                </div>

                {{-- Isi Notifikasi + Badge Kanan Atas + Tombol Aksi di Bawah Deskripsi --}}
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <h2 class="text-[13px] font-bold text-slate-900 leading-snug">
                                {{ $notif['title'] }}
                            </h2>
                            <span class="notif-unread-dot h-2 w-2 shrink-0 rounded-full bg-[#00877A] {{ $isUnread ? '' : 'hidden' }}" title="Belum dibaca"></span>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 text-[11px]">
                            <span class="rounded border px-2 py-0.5 text-[10px] font-semibold {{ $badgeClass }}">
                                {{ $notif['category_label'] }}
                            </span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="tabular-nums font-medium text-slate-400">{{ $notif['time_label'] }}</span>
                        </div>
                    </div>

                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 max-w-3xl">
                        {{ $notif['body'] }}
                    </p>

                    {{-- Baris Tombol Aksi Kontekstual di Bawah Deskripsi --}}
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if (! empty($notif['primary_cta']['modal']))
                            <button type="button"
                                    onclick="openNotifInfoModal('{{ $notif['primary_cta']['modal'] }}')"
                                    class="inline-flex items-center gap-1.5 rounded-lg {{ $isUnread ? 'bg-[#00877A] text-white hover:bg-[#007266]' : 'border border-slate-200 bg-white text-slate-700 hover:border-[#00877A] hover:text-[#00877A]' }} px-3 py-1.5 text-xs font-semibold transition-colors active:scale-[0.98]">
                                <span>{{ $notif['primary_cta']['label'] }}</span>
                            </button>
                            <a href="{{ $notif['primary_cta']['url'] }}"
                               class="inline-flex items-center gap-1 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:border-slate-300 hover:text-slate-900">
                                <span>Pusat Bantuan &rarr;</span>
                            </a>
                        @else
                            <a href="{{ $notif['primary_cta']['url'] }}"
                               class="inline-flex items-center gap-1.5 rounded-lg {{ $isUnread ? 'bg-[#00877A] text-white hover:bg-[#007266]' : 'border border-slate-200 bg-white text-slate-700 hover:border-[#00877A] hover:text-[#00877A]' }} px-3 py-1.5 text-xs font-semibold transition-colors active:scale-[0.98]">
                                <span>{{ $notif['primary_cta']['label'] }}</span>
                                <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        @endif

                        <form method="POST"
                              action="{{ route('b2b.notifikasi.read', $notif['id']) }}"
                              class="notif-read-one-form {{ $isUnread ? '' : 'hidden' }}"
                              data-notif-id="{{ $notif['id'] }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-slate-800 active:scale-[0.98]">
                                Abaikan
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    {{-- Empty State Dinamis saat Tab / Filter / Search Kosong --}}
    <div id="notif-empty-state" class="hidden rounded-lg border border-slate-200/80 bg-white px-6 py-12 text-center">
        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-[#E6F4F2] text-[#00877A]">
            <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
        </div>
        <h3 class="mt-3 text-sm font-bold text-slate-900">Tidak ada pemberitahuan pada filter ini</h3>
        <p class="mt-1 text-xs text-slate-500">Seluruh notifikasi Anda sudah terbaca atau tidak cocok dengan kategori yang dipilih.</p>
        <button type="button"
                id="notif-reset-view-btn"
                class="mt-3.5 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 active:scale-[0.98]">
            Tampilkan Semua Notifikasi
        </button>
    </div>

    {{-- Footer Ringkasan --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
        <p>
            Menampilkan <strong id="b2b-page-result-count" class="tabular-nums text-slate-800">{{ $counts['semua'] }}</strong>
            dari <span id="notif-total-label" class="tabular-nums font-semibold text-slate-700">{{ $counts['semua'] }}</span> pemberitahuan
        </p>
        <a href="{{ route('b2b.pesanan.index') }}" class="font-semibold text-[#00877A] hover:underline">
            Buka Riwayat Pesanan &amp; Reservasi &rarr;
        </a>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL RINGKASAN KEBIJAKAN / PEMELIHARAAN SISTEM                           --}}
{{-- ========================================================================= --}}
<div id="notif-info-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="notif-info-title">
    <div class="w-full max-w-lg rounded-lg border border-slate-200/80 bg-white shadow-xl overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h3 id="notif-info-title" class="text-sm font-bold text-slate-900">Informasi Sistem PNJ Prime</h3>
            <button type="button" onclick="closeNotifInfoModal()" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>
        <div id="notif-info-body" class="p-5 text-xs leading-relaxed text-slate-600 space-y-3"></div>
        <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3">
            <button type="button" onclick="closeNotifInfoModal()" class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Tutup</button>
            <a href="{{ route('b2b.bantuan.index') }}" class="rounded-lg bg-[#00877A] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#007266]">Buka Pusat Bantuan</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        let activeTab = @json($activeTab);
        let activeSystemSub = @json($activeSystemSub);

        const tabBtns = document.querySelectorAll('.notif-tab-btn');
        const subBar = document.getElementById('notif-system-subbar');
        const subPills = document.querySelectorAll('.notif-sub-pill');
        const rows = Array.from(document.querySelectorAll('.notif-row'));
        const listContainer = document.getElementById('notif-list-container');
        const emptyState = document.getElementById('notif-empty-state');
        const resetViewBtn = document.getElementById('notif-reset-view-btn');
        const resultCounter = document.getElementById('b2b-page-result-count');
        const badgeBelum = document.getElementById('notif-badge-belum');
        const markAllBtn = document.getElementById('notif-mark-all-btn');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function updateBadges() {
            const unreadCount = rows.filter(r => r.dataset.isUnread === '1').length;
            if (badgeBelum) badgeBelum.textContent = String(unreadCount);
            if (markAllBtn) markAllBtn.disabled = unreadCount === 0;

            const navBadge = document.getElementById('b2b-navbar-notif-badge');
            const sideBadge = document.getElementById('b2b-sidebar-notif-badge');
            if (navBadge) {
                navBadge.textContent = String(unreadCount);
                navBadge.classList.toggle('hidden', unreadCount === 0);
            }
            if (sideBadge) {
                sideBadge.textContent = String(unreadCount);
                sideBadge.classList.toggle('hidden', unreadCount === 0);
            }
        }

        function applyNotifFilter() {
            let visible = 0;

            rows.forEach(function (row) {
                const isUnread = row.dataset.isUnread === '1';
                const isSystem = row.dataset.isSystem === '1';
                const sysSub = row.dataset.systemSub || '';

                let tabMatch = true;
                if (activeTab === 'belum_dibaca') {
                    tabMatch = isUnread;
                } else if (activeTab === 'sistem') {
                    tabMatch = isSystem && (activeSystemSub === 'semua' || sysSub === activeSystemSub);
                }

                row.dataset.statusMatch = tabMatch ? '1' : '0';
                const searchMatch = row.dataset.searchMatch !== '0';
                const show = tabMatch && searchMatch;
                row.classList.toggle('hidden', !show);
                if (show) visible++;
            });

            if (subBar) {
                subBar.classList.toggle('hidden', activeTab !== 'sistem');
                subBar.classList.toggle('flex', activeTab === 'sistem');
            }

            if (listContainer) listContainer.classList.toggle('hidden', visible === 0);
            if (emptyState) emptyState.classList.toggle('hidden', visible > 0);
            if (resultCounter) resultCounter.textContent = String(visible);
        }

        function setActiveTab(tab) {
            activeTab = tab;
            tabBtns.forEach(function (btn) {
                const isActive = btn.dataset.notifTab === tab;
                btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                btn.classList.toggle('border-[#00877A]', isActive);
                btn.classList.toggle('font-bold', isActive);
                btn.classList.toggle('text-[#00877A]', isActive);
                btn.classList.toggle('border-transparent', !isActive);
                btn.classList.toggle('font-semibold', !isActive);
                btn.classList.toggle('text-slate-500', !isActive);

                const badge = btn.querySelector('span[id^="notif-badge-"]');
                if (badge) {
                    badge.classList.toggle('bg-[#00877A]', isActive);
                    badge.classList.toggle('text-white', isActive);
                    badge.classList.toggle('bg-slate-100', !isActive);
                    badge.classList.toggle('text-slate-600', !isActive);
                }
            });
            applyNotifFilter();
        }

        function setActiveSystemSub(sub) {
            activeSystemSub = sub;
            subPills.forEach(function (pill) {
                const isActive = pill.dataset.systemSub === sub;
                pill.classList.toggle('border-[#00877A]', isActive);
                pill.classList.toggle('bg-[#00877A]', isActive);
                pill.classList.toggle('text-white', isActive);
                pill.classList.toggle('border-slate-200/80', !isActive);
                pill.classList.toggle('bg-white', !isActive);
                pill.classList.toggle('text-slate-600', !isActive);
            });
            applyNotifFilter();
        }

        tabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActiveTab(btn.dataset.notifTab || 'semua');
            });
        });

        subPills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                setActiveSystemSub(pill.dataset.systemSub || 'semua');
            });
        });

        if (resetViewBtn) {
            resetViewBtn.addEventListener('click', function () {
                const searchInput = document.getElementById('b2b-global-search');
                if (searchInput && window.b2bApplySearch) {
                    searchInput.value = '';
                    window.b2bApplySearch('', true);
                }
                setActiveSystemSub('semua');
                setActiveTab('semua');
            });
        }

        // Aksi Abaikan / Tandai Dibaca per item via AJAX (fallback tetap bekerja)
        function markRowAsReadVisual(row) {
            row.dataset.isUnread = '0';
            row.classList.remove('border-l-[#00877A]', 'bg-[#F0FDFA]/55', 'hover:bg-[#F0FDFA]/85');
            row.classList.add('border-l-transparent', 'bg-white', 'hover:bg-slate-50/70');
            const dot = row.querySelector('.notif-unread-dot');
            if (dot) dot.classList.add('hidden');
            const form = row.querySelector('.notif-read-one-form');
            if (form) form.classList.add('hidden');
        }

        document.querySelectorAll('.notif-read-one-form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const row = form.closest('.notif-row');
                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                }).then(function () {
                    if (row) markRowAsReadVisual(row);
                    updateBadges();
                    applyNotifFilter();
                }).catch(function () {
                    form.submit();
                });
            });
        });

        const markAllForm = document.getElementById('notif-mark-all-form');
        if (markAllForm) {
            markAllForm.addEventListener('submit', function (e) {
                e.preventDefault();
                fetch(markAllForm.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                }).then(function () {
                    rows.forEach(markRowAsReadVisual);
                    updateBadges();
                    applyNotifFilter();
                }).catch(function () {
                    markAllForm.submit();
                });
            });
        }

        // Modal info sistem
        const infoModal = document.getElementById('notif-info-modal');
        const infoTitle = document.getElementById('notif-info-title');
        const infoBody = document.getElementById('notif-info-body');

        window.openNotifInfoModal = function (kind) {
            if (!infoModal || !infoTitle || !infoBody) return;
            if (kind === 'maintenance') {
                infoTitle.textContent = 'Jadwal Pemeliharaan Berkala Server SIM-PNJ';
                infoBody.innerHTML =
                    '<p><strong>Jendela Pemeliharaan:</strong> Minggu, pukul 01:00 - 04:00 WIB.</p>' +
                    '<p>Selama periode ini dilakukan pembaruan berkala layanan reservasi laboratorium dan rekonsiliasi otomatis Virtual Account Bank Mandiri Kas BLU Politeknik Negeri Jakarta.</p>' +
                    '<p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-800">Jadwal reservasi lab yang sudah lunas serta file QR Gate Pass (.PNG) yang telah diunduh tetap dapat digunakan seperti biasa.</p>';
            } else {
                infoTitle.textContent = 'Ringkasan Pedoman Layanan & Perpajakan BLU 2026/2027';
                infoBody.innerHTML =
                    '<p>Politeknik Negeri Jakarta menerapkan tata kelola transaksi komersial Badan Layanan Umum (BLU) secara transparan:</p>' +
                    '<ul class="list-disc pl-4 space-y-1">' +
                    '<li><strong>Skema Pembayaran:</strong> 100% Lunas tanpa uang muka (DP) melalui VA Mandiri Kas BLU atau QRIS resmi.</li>' +
                    '<li><strong>Perpajakan:</strong> PPN 11% dari DPP Neto, pemotongan PPh Pasal 23 sebesar 2% khusus jasa pengujian &amp; sewa lab, serta e-Meterai Rp 10.000.</li>' +
                    '<li><strong>Legalitas Serah Terima:</strong> Setiap transaksi tuntas dilengkapi Berita Acara Serah Terima (BAST) resmi BLU PNJ.</li>' +
                    '</ul>';
            }
            infoModal.classList.remove('hidden');
            infoModal.classList.add('flex');
        };

        window.closeNotifInfoModal = function () {
            if (!infoModal) return;
            infoModal.classList.add('hidden');
            infoModal.classList.remove('flex');
        };

        if (infoModal) {
            infoModal.addEventListener('click', function (e) {
                if (e.target === infoModal) window.closeNotifInfoModal();
            });
        }

        window.addEventListener('b2b:search', applyNotifFilter);
        updateBadges();
        applyNotifFilter();
    })();
</script>
@endpush
