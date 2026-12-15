@extends('mitra.layouts.app')

@section('title', 'Pusat Bantuan Mitra B2B — PNJ Prime')
@section('nav', 'bantuan')
@section('search_placeholder', 'Cari panduan pemesanan, pembayaran VA, pajak PPN/PPh 23, atau lab...')

@section('content')
<div class="space-y-5">
    {{-- ===================================================================== --}}
    {{-- HERO PENCARIAN PUSAT BANTUAN (MENGACU 15, TANPA GRADIEN MENCOLOK)     --}}
    {{-- ===================================================================== --}}
    <section class="rounded-lg border border-[#00877A]/20 bg-[#E6F4F2]/75 px-6 py-7 text-center">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#00877A]/25 bg-white px-3 py-1 text-[11px] font-semibold text-[#007266]">
            <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
            Sistem Dukungan Terintegrasi Industri &amp; Vokasi BLU PNJ
        </span>

        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">
            Pusat Bantuan &amp; Layanan Terpadu Mitra B2B
        </h1>
        <p class="mx-auto mt-1 max-w-xl text-xs text-slate-600">
            Temukan panduan resmi seputar pengadaan produk riset, reservasi laboratorium, pembayaran 100% Lunas VA Mandiri Kas BLU, perpajakan, dan logistik pengiriman.
        </p>

        <div class="mx-auto mt-4 flex max-w-xl items-center gap-2 rounded-lg border border-slate-200 bg-white p-1.5 shadow-xs">
            <div class="relative flex-1">
                <svg width="15" height="15" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="text"
                       id="bantuan-faq-search"
                       value="{{ $searchQuery }}"
                       placeholder="Cari panduan pemesanan, pembayaran invoice, pajak PPN/PPh 23, atau jadwal lab..."
                       class="h-9 w-full rounded-md bg-transparent pr-3 pl-9 text-xs font-medium text-slate-800 outline-none placeholder:text-slate-400">
            </div>
            <button type="button"
                    id="bantuan-search-btn"
                    class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-md bg-[#00877A] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                <span>Cari Solusi</span>
                <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-center gap-1.5 text-[11px]">
            <span class="font-medium text-slate-500">Pencarian Populer:</span>
            @foreach (['100% Lunas', 'PPN 11%', 'Reservasi Lab', 'Ambil Mandiri', 'Pre-Order'] as $popular)
                <button type="button"
                        data-popular-term="{{ $popular }}"
                        class="bantuan-popular-pill rounded-full border border-slate-200/80 bg-white px-2.5 py-0.5 font-semibold text-slate-700 transition-colors hover:border-[#00877A] hover:text-[#00877A]">
                    {{ $popular }}
                </button>
            @endforeach
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- PERTANYAAN YANG SERING DIAJUKAN (FAQ AKORDEON INTERAKTIF)             --}}
    {{-- ===================================================================== --}}
    <section class="space-y-3">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-[#00877A]">Knowledge Base &amp; FAQ</p>
                <h2 class="text-base font-bold text-slate-900">Pertanyaan yang Sering Diajukan (FAQ)</h2>
                <p class="text-xs text-slate-500">Jawaban ringkas dan resmi terkait prosedur pengadaan B2B, reservasi lab, pajak, dan pengiriman.</p>
            </div>
            <span class="text-xs text-slate-500">
                Menampilkan <strong id="b2b-page-result-count" class="tabular-nums text-slate-800">{{ count($faqs) }}</strong> panduan
            </span>
        </div>

        <div id="bantuan-faq-list" class="space-y-2.5">
            @foreach ($faqs as $idx => $faq)
                @php
                    $isFirst = $idx === 0;
                    $faqSearch = strtolower($faq['category'] . ' ' . $faq['question'] . ' ' . $faq['answer']);
                @endphp
                <article data-search-item
                         data-search-text="{{ $faqSearch }}"
                         class="faq-item overflow-hidden rounded-lg border {{ $isFirst ? 'border-[#00877A]/50' : 'border-slate-200/80' }} bg-white transition-colors hover:border-slate-300">
                    <button type="button"
                            class="faq-toggle flex w-full items-center justify-between gap-3 px-4 py-3.5 text-left"
                            aria-expanded="{{ $isFirst ? 'true' : 'false' }}">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $isFirst ? 'bg-[#00877A]' : 'bg-slate-300' }} faq-dot"></span>
                            <span class="rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600 shrink-0">
                                {{ $faq['category'] }}
                            </span>
                            <span class="text-xs font-bold {{ $isFirst ? 'text-[#007266]' : 'text-slate-900' }} faq-title">
                                {{ $faq['question'] }}
                            </span>
                        </div>
                        <svg width="16" height="16"
                             class="faq-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 {{ $isFirst ? 'rotate-180 text-[#00877A]' : '' }}"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>

                    <div class="faq-panel {{ $isFirst ? '' : 'hidden' }} border-t border-slate-100 bg-slate-50/40 px-4 py-3.5">
                        <p class="text-xs leading-relaxed text-slate-600">{{ $faq['answer'] }}</p>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-[11px]">
                            <span class="text-slate-400">{{ $faq['updated'] }}</span>
                            <a href="{{ $faq['link_url'] }}"
                               class="inline-flex items-center gap-1 font-semibold text-[#00877A] hover:underline">
                                <span>{{ $faq['link_label'] }}</span>
                                <svg width="12" height="12" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div id="b2b-live-search-empty" class="hidden rounded-lg border border-slate-200/80 bg-white px-6 py-10 text-center">
            <p class="text-sm font-bold text-slate-800">Panduan tidak ditemukan</p>
            <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain atau kirim pertanyaan langsung ke Desk Layanan UPA-RTPU di bawah.</p>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 3 KARTU PANDUAN CEPAT (ERP HOVER HALUS)                               --}}
    {{-- ===================================================================== --}}
    <section class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
        <div class="flex flex-col justify-between rounded-lg border border-slate-200/80 bg-white p-4 transition-colors hover:border-slate-300 hover:shadow-sm">
            <div>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-teal-200/70 bg-[#E6F4F2] text-[#00877A]">
                    <svg width="18" height="18" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </span>
                <h3 class="mt-3 text-sm font-bold text-slate-900">Legalitas &amp; Verifikasi KYC</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                    Kelola data NPWP 16 digit, NIB OSS RBA, kontak PIC, dan alamat penagihan resmi untuk kelancaran Faktur Pajak dan BAST.
                </p>
            </div>
            <a href="{{ route('b2b.profil') }}" class="mt-3.5 inline-flex items-center gap-1 text-xs font-semibold text-[#00877A] hover:underline">
                <span>Buka Profil Perusahaan &rarr;</span>
            </a>
        </div>

        <div class="flex flex-col justify-between rounded-lg border border-slate-200/80 bg-white p-4 transition-colors hover:border-slate-300 hover:shadow-sm">
            <div>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-teal-200/70 bg-[#E6F4F2] text-[#00877A]">
                    <svg width="18" height="18" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 3h6"/><path d="M10 3v6L4.5 19a1.5 1.5 0 0 0 1.3 2.2h12.4a1.5 1.5 0 0 0 1.3-2.2L14 9V3"/><path d="M7.5 14h9"/>
                    </svg>
                </span>
                <h3 class="mt-3 text-sm font-bold text-slate-900">Prosedur Pemesanan &amp; Lab</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                    Pahami alur pengadaan Ready Stock, Pre-Order Make-to-Order, serta pemilihan Sesi laboratorium hingga unduh QR Gate Pass PNG.
                </p>
            </div>
            <a href="{{ route('b2b.reservasi.index') }}" class="mt-3.5 inline-flex items-center gap-1 text-xs font-semibold text-[#00877A] hover:underline">
                <span>Lihat Jadwal Fasilitas Lab &rarr;</span>
            </a>
        </div>

        <div class="flex flex-col justify-between rounded-lg border border-slate-200/80 bg-white p-4 transition-colors hover:border-slate-300 hover:shadow-sm">
            <div>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-teal-200/70 bg-[#E6F4F2] text-[#00877A]">
                    <svg width="18" height="18" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                </span>
                <h3 class="mt-3 text-sm font-bold text-slate-900">Negosiasi Ongkir &amp; Diskusi RTPU</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                    Koordinasikan Kargo Rekanan (tarif manual), opsi Ambil Mandiri Rp 0, atau spesifikasi teknis langsung melalui Inbox Admin RTPU.
                </p>
            </div>
            <a href="{{ route('b2b.inbox.index') }}" class="mt-3.5 inline-flex items-center gap-1 text-xs font-semibold text-[#00877A] hover:underline">
                <span>Buka Inbox / Pesan &rarr;</span>
            </a>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- KARTU KONTAK RESMI HELPDESK UPA-RTPU POLITEKNIK NEGERI JAKARTA        --}}
    {{-- ===================================================================== --}}
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- Kontak Resmi UPA-RTPU --}}
        <div class="lg:col-span-5 rounded-lg border border-slate-200/80 bg-white p-5 space-y-3.5">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#00877A] text-white">
                    <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Helpdesk UPA-RTPU PNJ</h2>
                    <p class="text-[11px] text-slate-500">Unit Penunjang Akademik — Riset Terapan &amp; Pengujian Umum</p>
                </div>
            </div>

            <dl class="space-y-2.5 text-xs">
                <div class="flex items-start gap-2.5">
                    <svg width="15" height="15" class="mt-0.5 h-4 w-4 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                    </svg>
                    <div>
                        <dt class="font-semibold text-slate-800">Alamat Loket &amp; Pengambilan Mandiri</dt>
                        <dd class="text-slate-500">Gedung UPA-RTPU Politeknik Negeri Jakarta, Jl. Prof. Dr. G.A. Siwabessy, Kampus UI Depok 16425</dd>
                    </div>
                </div>
                <div class="flex items-start gap-2.5">
                    <svg width="15" height="15" class="mt-0.5 h-4 w-4 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <div>
                        <dt class="font-semibold text-slate-800">Surel Resmi Layanan Mitra</dt>
                        <dd class="tabular-nums text-slate-600">kemitraan@pnj.ac.id &bull; rtpu@pnj.ac.id</dd>
                    </div>
                </div>
                <div class="flex items-start gap-2.5">
                    <svg width="15" height="15" class="mt-0.5 h-4 w-4 shrink-0 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                    <div>
                        <dt class="font-semibold text-slate-800">Telepon &amp; Jam Layanan</dt>
                        <dd class="tabular-nums text-slate-600">(021) 7270036 ext. 214 &bull; Senin - Jumat, 08:00 - 16:00 WIB</dd>
                    </div>
                </div>
            </dl>
        </div>

        {{-- Kirim Pesan Langsung ke Inbox Admin RTPU --}}
        <div class="lg:col-span-7 rounded-lg border border-slate-200/80 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Kirim Pertanyaan ke Helpdesk Admin RTPU</h2>
                    <p class="text-[11px] text-slate-500">Pertanyaan Anda otomatis membuka percakapan di menu Inbox / Pesan yang terhubung ke Admin RTPU.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-emerald-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Desk Layanan Aktif
                </span>
            </div>

            <form method="POST" action="{{ route('b2b.inbox.create') }}" class="mt-3.5 space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="help-topic" class="mb-1 block font-semibold text-slate-700">Topik Bantuan</label>
                        <select id="help-topic" name="topic_category" required
                                class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-800 outline-none focus:border-[#00877A] focus:bg-white">
                            <option value="pre_order">Status Pesanan &amp; Invoice BLU</option>
                            <option value="lab_reservation">Jadwal Sewa Fasilitas Lab &amp; QR Pass</option>
                            <option value="nego_ongkir">Negosiasi Kargo Rekanan / Ambil Mandiri Rp 0</option>
                        </select>
                    </div>
                    <div>
                        <label for="help-subject" class="mb-1 block font-semibold text-slate-700">Ringkasan Pertanyaan <span class="text-rose-500">*</span></label>
                        <input type="text" id="help-subject" name="subject" required maxlength="160"
                               placeholder="Contoh: Konfirmasi Pembayaran Invoice atau Jadwal Lab"
                               class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs text-slate-800 outline-none focus:border-[#00877A] focus:bg-white">
                    </div>
                </div>

                <div>
                    <label for="help-message" class="mb-1 block font-semibold text-slate-700">Detail Pertanyaan / Kendala <span class="text-rose-500">*</span></label>
                    <textarea id="help-message" name="message" rows="2" required
                              placeholder="Tuliskan nomor pesanan/invoice dan detail pertanyaan Anda agar tim Helpdesk RTPU dapat segera membantu..."
                              class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 outline-none focus:border-[#00877A] focus:bg-white"></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="text-slate-400">Isi cepat:</span>
                        <button type="button" data-quick-subj="Konfirmasi Status Invoice & Pelunasan VA"
                                class="bantuan-quick-fill rounded border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 font-semibold text-[#007266] hover:bg-teal-100">
                            Cek Status Invoice
                        </button>
                        <button type="button" data-quick-subj="Konsultasi Jadwal Sesi Fasilitas Lab"
                                class="bantuan-quick-fill rounded border border-teal-200 bg-[#E6F4F2] px-2 py-0.5 font-semibold text-[#007266] hover:bg-teal-100">
                            Jadwal Sewa Lab
                        </button>
                    </div>

                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00877A] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#007266] active:scale-[0.98]">
                        <span>Kirim ke Admin RTPU</span>
                        <svg width="13" height="13" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="22" y1="2" x2="11" y2="13"/>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // FAQ Akordeon Interaktif
        const faqItems = Array.from(document.querySelectorAll('.faq-item'));

        function setItemOpen(item, open) {
            const btn = item.querySelector('.faq-toggle');
            const panel = item.querySelector('.faq-panel');
            const chevron = item.querySelector('.faq-chevron');
            const dot = item.querySelector('.faq-dot');
            const title = item.querySelector('.faq-title');

            if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (panel) panel.classList.toggle('hidden', !open);
            if (chevron) {
                chevron.classList.toggle('rotate-180', open);
                chevron.classList.toggle('text-[#00877A]', open);
            }
            if (dot) {
                dot.classList.toggle('bg-[#00877A]', open);
                dot.classList.toggle('bg-slate-300', !open);
            }
            if (title) {
                title.classList.toggle('text-[#007266]', open);
                title.classList.toggle('text-slate-900', !open);
            }
            item.classList.toggle('border-[#00877A]/50', open);
            item.classList.toggle('border-slate-200/80', !open);
        }

        faqItems.forEach(function (item) {
            const btn = item.querySelector('.faq-toggle');
            if (!btn) return;
            btn.addEventListener('click', function () {
                const currentlyOpen = btn.getAttribute('aria-expanded') === 'true';
                faqItems.forEach(function (other) {
                    setItemOpen(other, false);
                });
                if (!currentlyOpen) {
                    setItemOpen(item, true);
                }
            });
        });

        // Pencarian cepat FAQ terintegrasi dengan global search
        const localInput = document.getElementById('bantuan-faq-search');
        const searchBtn = document.getElementById('bantuan-search-btn');
        const globalSearch = document.getElementById('b2b-global-search');

        function triggerFaqSearch(term) {
            if (localInput) localInput.value = term;
            if (globalSearch) globalSearch.value = term;
            if (window.b2bApplySearch) {
                window.b2bApplySearch(term, true);
            }
            // Buka item pertama yang terlihat
            const firstVisible = faqItems.find(function (el) {
                return !el.classList.contains('hidden');
            });
            if (firstVisible) {
                faqItems.forEach(function (el) { setItemOpen(el, el === firstVisible); });
            }
        }

        if (localInput) {
            localInput.addEventListener('input', function () {
                triggerFaqSearch(localInput.value);
            });
        }
        if (searchBtn && localInput) {
            searchBtn.addEventListener('click', function () {
                triggerFaqSearch(localInput.value);
            });
        }
        document.querySelectorAll('.bantuan-popular-pill').forEach(function (pill) {
            pill.addEventListener('click', function () {
                triggerFaqSearch(pill.dataset.popularTerm || '');
            });
        });

        // Isi cepat form pertanyaan helpdesk
        const helpSubject = document.getElementById('help-subject');
        const helpMessage = document.getElementById('help-message');
        document.querySelectorAll('.bantuan-quick-fill').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (helpSubject) helpSubject.value = btn.dataset.quickSubj || '';
                if (helpMessage) helpMessage.focus();
            });
        });
    })();
</script>
@endpush
