{{-- =======================================================================
     MODAL 05a: DETAIL PRODUK / FASILITAS (2 KOLOM KAYA MEDIA — PERSIS 05a)
     ======================================================================= --}}
<div id="modalKatalogDetail" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-[860px] max-h-[92vh] flex flex-col overflow-hidden">
        {{-- Header --}}
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-start gap-2.5 min-w-0">
                <span class="w-2.5 h-2.5 rounded-full bg-[#00877A] mt-1.5 shrink-0"></span>
                <div class="min-w-0">
                    <h3 class="text-[16.5px] font-extrabold text-slate-900 tracking-tight leading-snug">Detail Produk / Fasilitas</h3>
                    <p class="text-[11.5px] text-slate-500 mt-0.5 tabular-nums truncate">
                        Kode Produk: <strong id="kdCode" class="font-mono text-slate-800">-</strong> &bull; Terverifikasi UPA-RTPU PNJ
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <span id="kdStatusBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border">-</span>
                <button type="button" onclick="closeModal('modalKatalogDetail')"
                        class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors active:scale-95">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>

        {{-- Body 2 Kolom (~42% Kiri / ~58% Kanan) --}}
        <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-12 gap-5 text-[12px]">
            {{-- Kolom Kiri (~42%): MEDIA & DOKUMENTASI --}}
            <div class="md:col-span-5 space-y-3">
                <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                    <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                    <span>MEDIA &amp; DOKUMENTASI</span>
                </div>

                {{-- Foto Utama 16:10 --}}
                <div class="relative aspect-[16/10] w-full rounded-xl overflow-hidden bg-slate-900 border border-slate-200">
                    <img id="kdImage" src="" alt="Foto Utama Produk" class="hidden w-full h-full object-cover">
                    <div id="kdImageFallback" class="w-full h-full flex flex-col items-center justify-center text-slate-400 gap-1.5 bg-slate-100">
                        <svg width="34" height="34" class="w-8 h-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span class="text-[11px] font-medium text-slate-400">Belum ada foto produk</span>
                    </div>
                    <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-900/75 text-white text-[10px] font-semibold backdrop-blur-xs">
                        <svg width="11" height="11" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span>Foto Utama</span>
                    </span>
                    <span id="kdTypeTrlPill" class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-md bg-[#00877A] text-white text-[10px] font-bold shadow-xs">-</span>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-900/80 via-slate-900/35 to-transparent px-3 py-2 flex items-center justify-between gap-2 text-white">
                        <span id="kdCaption" class="text-[11px] font-semibold truncate">-</span>
                        <span class="text-[10px] text-white/80 font-mono shrink-0">HD</span>
                    </div>
                </div>

                {{-- Kartu Ringkas Poster & Galeri --}}
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl border border-slate-200 bg-white p-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] text-slate-400 font-semibold">Poster Produk</p>
                                <p id="kdPosterName" class="text-[11px] font-bold text-slate-700 truncate">Brosur_BLU.pdf</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                <img id="kdGalleryThumb" src="" alt="Galeri" class="hidden w-full h-full object-cover">
                                <svg id="kdGalleryFallback" width="14" height="14" class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold text-slate-800">Galeri</p>
                                <p class="text-[10px] text-slate-400">Media Katalog</p>
                            </div>
                        </div>
                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold shrink-0">Aktif</span>
                    </div>
                </div>

                {{-- Kotak Link Video Produk --}}
                <div class="rounded-xl border border-slate-200 bg-white p-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold text-slate-400">Link Video Produk</p>
                            <p id="kdVideoText" class="text-[11.5px] font-mono text-slate-700 truncate">-</p>
                        </div>
                    </div>
                    <a id="kdVideoLink" href="#" target="_blank" rel="noopener noreferrer"
                       class="shrink-0 text-[11.5px] font-bold text-[#00877A] hover:text-[#006E63] whitespace-nowrap">
                        Tonton &#8599;
                    </a>
                </div>
            </div>

            {{-- Kolom Kanan (~58%): INFORMASI PRODUK, TARIF BLU, DESKRIPSI --}}
            <div class="md:col-span-7 space-y-4">
                {{-- Informasi Produk --}}
                <div>
                    <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">
                        <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                        <span>INFORMASI PRODUK</span>
                    </div>
                    <h4 id="kdName" class="text-[17px] font-extrabold text-slate-900 leading-snug">-</h4>

                    <div class="mt-2.5 grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50/90 border border-slate-200/80">
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Unit Pengelola</p>
                            <p id="kdUnit" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Kategori &amp; Sub-Kategori</p>
                            <p id="kdCategory" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Tipe Order &amp; Estimasi</p>
                            <p id="kdEstimasi" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Kuota &amp; Penanggung Jawab</p>
                            <p id="kdQuotaPic" class="font-bold text-slate-800 mt-0.5 tabular-nums">-</p>
                        </div>
                    </div>
                </div>

                {{-- Tarif Resmi BLU & Visibilitas --}}
                <div>
                    <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">
                        <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                        <span>TARIF RESMI BLU &amp; VISIBILITAS</span>
                    </div>
                    <div class="rounded-xl bg-[#F0FDFA] border border-[#99F6E4] p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="tabular-nums">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#00877A]">TARIF RESMI KOMERSIAL BLU</p>
                            <p class="text-[22px] font-extrabold text-[#006E63] leading-tight mt-0.5">
                                <span id="kdPrice">Rp 0</span>
                                <span id="kdRateUnit" class="text-[12.5px] font-bold text-[#00877A]">/ Unit</span>
                            </p>
                            <p class="text-[11px] text-[#006E63]/80 mt-0.5">
                                Skema 100% Lunas &bull; Belum termasuk PPN 11% &bull; Tarif B2B: <strong id="kdPriceB2b">Rp 0</strong>
                            </p>
                        </div>
                        <span id="kdShowPricePill" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold border">-</span>
                    </div>
                </div>

                {{-- Deskripsi & Catatan Kurasi --}}
                <div class="space-y-2.5">
                    <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                        <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                        <span>DESKRIPSI &amp; CATATAN KURASI</span>
                    </div>
                    <div id="kdDescription" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700 leading-relaxed whitespace-pre-line">-</div>
                    <div class="p-3 rounded-xl bg-sky-50/70 border border-sky-200/70 text-[11.5px] text-sky-900 flex items-start gap-2">
                        <svg width="15" height="15" class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        <div class="leading-relaxed whitespace-pre-line">
                            <strong class="font-bold text-sky-800">Catatan Kurasi RTPU:</strong>
                            <span id="kdNotes">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-3.5 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-1.5 text-[11.5px] text-slate-500 tabular-nums">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Terakhir diperbarui: <strong id="kdUpdatedAt" class="text-slate-700">-</strong> oleh <strong class="text-slate-700">Admin RTPU</strong></span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeModal('modalKatalogDetail')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold transition-all active:scale-95">
                    Tutup
                </button>
                <button type="button" id="kdEditBtn"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    <span>Edit Produk</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- =======================================================================
     MODAL 05b & 05g: TAMBAH & EDIT PRODUK / FASILITAS (2 KOLOM — PERSIS 05b)
     ======================================================================= --}}
<div id="modalKatalogForm" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-[880px] max-h-[92vh] flex flex-col overflow-hidden">
        {{-- Header --}}
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-start gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#00877A] mt-1.5 shrink-0"></span>
                <div>
                    <h3 id="kfModalTitle" class="text-[16.5px] font-extrabold text-slate-900 tracking-tight leading-snug">Edit Produk / Fasilitas</h3>
                    <p id="kfModalSub" class="text-[11.5px] text-slate-500 mt-0.5">
                        Perbarui informasi spesifikasi teknis, tarif resmi BLU, media dokumentasi, dan visibilitas harga publik.
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalKatalogForm')"
                    class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors active:scale-95">
                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="katalogProductForm" method="POST" action="{{ route('admin.rtpu.katalog.store') }}" enctype="multipart/form-data" class="flex-1 flex flex-col min-h-0">
            @csrf
            <input type="hidden" name="_method" id="kfMethod" value="POST">

            <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-12 gap-5 text-[12px]">
                {{-- Kolom Kiri (~40%): MEDIA & DOKUMENTASI --}}
                <div class="md:col-span-5 space-y-3.5">
                    <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                        <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                        <span>MEDIA &amp; DOKUMENTASI</span>
                    </div>

                    {{-- Upload Thumbnail Produk --}}
                    <div>
                        <label class="block text-[11.5px] font-bold text-slate-700 mb-1.5">Thumbnail Produk</label>
                        <div class="relative aspect-[16/10] w-full rounded-xl overflow-hidden bg-slate-900 border border-slate-200 group">
                            <img id="kfImgPreview" src="" alt="Preview Thumbnail" class="hidden w-full h-full object-cover">
                            <div id="kfImgPlaceholder" class="w-full h-full flex flex-col items-center justify-center text-slate-400 gap-1.5 bg-slate-800">
                                <svg width="28" height="28" class="w-7 h-7 text-[#00A88F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                <span class="text-[11px] font-semibold text-slate-300">Unggah Foto Produk</span>
                            </div>
                            <div class="absolute inset-x-0 bottom-0 bg-slate-900/80 px-3 py-2 flex items-center justify-between gap-2">
                                <span id="kfImgFilename" class="text-[10.5px] text-slate-200 font-mono truncate">JPG/PNG/WEBP (Maks 5MB)</span>
                                <label for="kfImageInput" class="px-2.5 py-1 rounded-md bg-white/15 hover:bg-white/25 text-white text-[10.5px] font-bold cursor-pointer transition-colors shrink-0">
                                    Pilih / Ganti
                                </label>
                            </div>
                            <input id="kfImageInput" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="hidden" onchange="previewKatalogThumb(this)">
                        </div>
                    </div>

                    {{-- Area Galeri / Poster Opsional --}}
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-3.5 text-center">
                        <svg width="22" height="22" class="w-5 h-5 text-slate-400 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <p class="text-[11.5px] font-semibold text-slate-700 mt-1.5">
                            Klik <label for="kfImageInput" class="text-[#00877A] font-bold cursor-pointer hover:underline">Pilih File Foto</label> untuk memperbarui media
                        </p>
                        <p class="text-[10.5px] text-slate-400 mt-0.5">Tersimpan aman ke storage/app/public/products</p>
                    </div>

                    {{-- Link Video Produk YouTube --}}
                    <div>
                        <label for="kfVideoUrl" class="block text-[11.5px] font-bold text-slate-700 mb-1.5">Link Video Produk (YouTube)</label>
                        <div class="flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden focus-within:ring-2 focus-within:ring-[#00877A]/20 focus-within:border-[#00877A]">
                            <span class="px-2.5 py-2 bg-rose-50 text-rose-600 border-r border-slate-200 shrink-0">
                                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>
                            </span>
                            <input id="kfVideoUrl" type="url" name="video_url"
                                   placeholder="https://www.youtube.com/watch?v=..."
                                   class="w-full px-3 py-2 text-[12px] text-slate-800 focus:outline-none">
                        </div>
                        <div class="mt-2 px-3 py-2 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[11px] text-[#006E63] flex items-center gap-1.5">
                            <svg width="13" height="13" class="w-3.5 h-3.5 text-[#00877A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span>Video otomatis ditautkan ke laman detail publik &amp; mitra.</span>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan (~60%): INFORMASI DASAR & DETAIL SPESIFIKASI & TARIF --}}
                <div class="md:col-span-7 space-y-4">
                    {{-- Seksi Informasi Dasar --}}
                    <div class="space-y-3">
                        <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                            <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                            <span>INFORMASI DASAR</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-8">
                                <label for="kfName" class="block text-[11.5px] font-bold text-slate-700 mb-1">Nama Produk / Layanan <span class="text-rose-500">*</span></label>
                                <input id="kfName" type="text" name="name" required maxlength="180"
                                       placeholder="Contoh: Mesin CNC 5-Axis Presisi Tinggi Skala UMKM"
                                       class="w-full px-3 py-2 text-[12.5px] text-slate-900 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]">
                            </div>
                            <div class="sm:col-span-4">
                                <label for="kfCode" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kode Produk <span class="text-rose-500">*</span></label>
                                <input id="kfCode" type="text" name="code" required maxlength="40"
                                       placeholder="PRD-PNJ-001"
                                       class="w-full px-3 py-2 text-[12.5px] font-mono font-bold text-slate-900 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A] focus:bg-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="kfUnitId" class="block text-[11.5px] font-bold text-slate-700 mb-1">Master Unit Pengelola <span class="text-rose-500">*</span></label>
                                <select id="kfUnitId" name="unit_id" required
                                        class="w-full px-3 py-2 text-[12px] font-semibold text-slate-800 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]">
                                    <option value="">-- Pilih Unit Pengelola --</option>
                                    @foreach ($units as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="kfCategoryId" class="block text-[11.5px] font-bold text-slate-700 mb-1">Master Kategori Produk <span class="text-rose-500">*</span></label>
                                <select id="kfCategoryId" name="category_id" required onchange="syncKatalogSubCategories()"
                                        class="w-full px-3 py-2 text-[12px] font-semibold text-slate-800 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]">
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="kfSubCategoryId" class="block text-[11.5px] font-bold text-slate-700 mb-1">Master Sub-Kategori <span class="text-rose-500">*</span></label>
                                <select id="kfSubCategoryId" name="sub_category_id" required
                                        class="w-full px-3 py-2 text-[12px] font-semibold text-slate-800 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]">
                                    <option value="">-- Pilih Sub-Kategori --</option>
                                    @foreach ($subCategories as $sc)
                                        <option value="{{ $sc->id }}" data-category-id="{{ $sc->category_id }}">{{ $sc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11.5px] font-bold text-slate-700 mb-1.5">Tipe Order <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-3 gap-1.5 text-[11px]">
                                    <label class="flex items-center justify-center gap-1 px-2 py-2 rounded-lg border border-slate-200 bg-slate-50 has-[:checked]:bg-[#F0FDFA] has-[:checked]:border-[#00877A] has-[:checked]:text-[#006E63] font-bold cursor-pointer transition-colors">
                                        <input type="radio" name="order_type" value="ready_stock" checked onchange="syncRateUnitBadge()" class="accent-[#00877A]">
                                        <span>Ready Stock</span>
                                    </label>
                                    <label class="flex items-center justify-center gap-1 px-2 py-2 rounded-lg border border-slate-200 bg-slate-50 has-[:checked]:bg-[#F0FDFA] has-[:checked]:border-[#00877A] has-[:checked]:text-[#006E63] font-bold cursor-pointer transition-colors">
                                        <input type="radio" name="order_type" value="pre_order" onchange="syncRateUnitBadge()" class="accent-[#00877A]">
                                        <span>Pre-Order</span>
                                    </label>
                                    <label class="flex items-center justify-center gap-1 px-2 py-2 rounded-lg border border-slate-200 bg-slate-50 has-[:checked]:bg-[#F0FDFA] has-[:checked]:border-[#00877A] has-[:checked]:text-[#006E63] font-bold cursor-pointer transition-colors">
                                        <input type="radio" name="order_type" value="lab_reservation" onchange="syncRateUnitBadge()" class="accent-[#00877A]">
                                        <span>Lab (/ Jam)</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Seksi Detail Spesifikasi & Tarif --}}
                    <div class="space-y-3 pt-1 border-t border-slate-100">
                        <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                            <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                            <span>DETAIL SPESIFIKASI &amp; TARIF</span>
                        </div>

                        <div>
                            <label for="kfDescription" class="block text-[11.5px] font-bold text-slate-700 mb-1">Deskripsi Singkat <span class="text-rose-500">*</span></label>
                            <textarea id="kfDescription" name="description" rows="3" required minlength="10"
                                      placeholder="Jelaskan spesifikasi teknis, kegunaan, dan standar pengujian produk/fasilitas..."
                                      class="w-full px-3 py-2 text-[12px] text-slate-800 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 tabular-nums">
                            <div class="sm:col-span-5">
                                <label for="kfPriceB2c" class="block text-[11.5px] font-bold text-slate-700 mb-1">Tarif Dasar / Harga BLU (Rp) <span class="text-rose-500">*</span></label>
                                <div class="flex items-center rounded-lg border border-slate-300 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-[#00877A]/20 focus-within:border-[#00877A]">
                                    <span class="px-2.5 py-2 bg-slate-50 border-r border-slate-200 text-slate-500 font-bold text-[11.5px]">Rp</span>
                                    <input id="kfPriceB2c" type="number" name="price_b2c" required min="0" step="1000" value="0"
                                           class="w-full px-2.5 py-2 text-[12.5px] font-bold text-slate-900 focus:outline-none">
                                </div>
                            </div>
                            <div class="sm:col-span-4">
                                <label for="kfRateUnitDisplay" class="block text-[11.5px] font-bold text-slate-700 mb-1">Satuan Tarif Resmi</label>
                                <input id="kfRateUnitDisplay" type="text" readonly value="/ Unit"
                                       class="w-full px-3 py-2 text-[12px] font-bold text-[#00877A] bg-[#F0FDFA] border border-[#99F6E4] rounded-lg focus:outline-none">
                            </div>
                            <div class="sm:col-span-3">
                                <label for="kfStock" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kuota / Stok <span class="text-rose-500">*</span></label>
                                <input id="kfStock" type="number" name="stock" required min="0" value="1"
                                       class="w-full px-3 py-2 text-[12.5px] font-bold text-slate-900 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 tabular-nums">
                            <div>
                                <label for="kfPriceB2b" class="block text-[11px] font-semibold text-slate-600 mb-1">Tarif Khusus B2B / Mitra (Opsional)</label>
                                <div class="flex items-center rounded-lg border border-slate-200 overflow-hidden bg-slate-50 focus-within:bg-white focus-within:border-[#00877A]">
                                    <span class="px-2.5 py-1.5 bg-slate-100 border-r border-slate-200 text-slate-500 font-semibold text-[11px]">Rp</span>
                                    <input id="kfPriceB2b" type="number" name="price_b2b" min="0" step="1000" placeholder="Otomatis menyesuaikan"
                                           class="w-full px-2.5 py-1.5 text-[12px] font-semibold text-slate-800 bg-transparent focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label for="kfHpp" class="block text-[11px] font-semibold text-slate-600 mb-1">Estimasi HPP Internal (Opsional)</label>
                                <div class="flex items-center rounded-lg border border-slate-200 overflow-hidden bg-slate-50 focus-within:bg-white focus-within:border-[#00877A]">
                                    <span class="px-2.5 py-1.5 bg-slate-100 border-r border-slate-200 text-slate-500 font-semibold text-[11px]">Rp</span>
                                    <input id="kfHpp" type="number" name="hpp" min="0" step="1000" placeholder="Otomatis menyesuaikan"
                                           class="w-full px-2.5 py-1.5 text-[12px] font-semibold text-slate-800 bg-transparent focus:outline-none">
                                </div>
                            </div>
                        </div>

                        {{-- Toggle Tampilkan Harga di Katalog --}}
                        <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-[#F0FDFA] border border-[#99F6E4] cursor-pointer select-none">
                            <div>
                                <p class="text-[12.5px] font-extrabold text-slate-900">Tampilkan Harga di Katalog</p>
                                <p class="text-[11px] text-slate-600 mt-0.5">Aktifkan jika harga publik; matikan jika harga disesuaikan saat penerbitan Invoice.</p>
                            </div>
                            <div class="relative inline-flex items-center shrink-0">
                                <input type="hidden" name="show_price" value="0">
                                <input id="kfShowPrice" type="checkbox" name="show_price" value="1" checked class="sr-only peer">
                                <div class="w-10 h-5 bg-slate-300 rounded-full peer peer-checked:bg-[#00877A] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-5"></div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-3.5 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <p id="kfFooterMeta" class="text-[11px] text-slate-500">Produk baru otomatis berstatus Aktif / Tayang di Katalog PNJ Prime.</p>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeModal('modalKatalogForm')"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold transition-all active:scale-95">
                        Batal
                    </button>
                    <button type="submit" id="kfSubmitBtn"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                        <span id="kfSubmitLabel">Simpan Perubahan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- =======================================================================
     MODAL 05d: RIWAYAT PEMAKAIAN PRODUK (PERSIS 05d)
     ======================================================================= --}}
<div id="modalKatalogUsage" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-[600px] max-h-[88vh] flex flex-col overflow-hidden">
        {{-- Header --}}
        <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-3 shrink-0">
            <div>
                <h3 class="text-[16px] font-extrabold text-slate-900 leading-snug">Riwayat Pemakaian Produk</h3>
                <div class="mt-1.5 flex items-center gap-2">
                    <img id="kuThumb" src="" alt="Thumb" class="hidden w-6 h-6 rounded object-cover border border-slate-200">
                    <span id="kuName" class="text-[12.5px] font-bold text-slate-800">-</span>
                    <span id="kuCode" class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10.5px] font-bold tabular-nums">-</span>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalKatalogUsage')"
                    class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors active:scale-95">
                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="p-6 overflow-y-auto space-y-4">
            {{-- 2 KPI Kecil --}}
            <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 tabular-nums">
                <div class="flex items-center gap-3 pr-3 border-r border-slate-200">
                    <div class="w-9 h-9 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                        <svg width="17" height="17" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </div>
                    <div>
                        <p class="text-[10.5px] font-semibold text-slate-500">Total Transaksi</p>
                        <p id="kuTotalTx" class="text-[18px] font-extrabold text-slate-900 leading-tight">0 Kali</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 pl-1">
                    <div class="w-9 h-9 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                        <svg width="17" height="17" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <div>
                        <p id="kuQtyHeading" class="text-[10.5px] font-semibold text-slate-500">Total Unit Terpesan</p>
                        <p id="kuTotalQty" class="text-[18px] font-extrabold text-slate-900 leading-tight">0 Unit</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between text-[10.5px] font-extrabold uppercase tracking-wider text-slate-400">
                <span>DAFTAR AKTIVITAS TERAKHIR</span>
                <span class="normal-case text-[#00877A] font-bold">Terverifikasi Sistem</span>
            </div>

            <div id="kuList" class="divide-y divide-slate-100"></div>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-3 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between text-[11.5px] text-slate-500 shrink-0">
            <span id="kuFooterCount" class="tabular-nums">Menampilkan 0 riwayat pemakaian</span>
            <button type="button" onclick="closeModal('modalKatalogUsage')"
                    class="px-4 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition-all active:scale-95">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- =======================================================================
     MODAL 05e: NONAKTIFKAN / AKTIFKAN PRODUK SEMENTARA (NUANSA AMBER / TEAL)
     ======================================================================= --}}
<div id="modalKatalogToggleStatus" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div id="ktsCard" class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-amber-500 w-full max-w-[470px] overflow-hidden">
        <div class="px-5 pt-5 pb-3.5 flex items-start justify-between gap-3 border-b border-slate-100">
            <div class="flex items-start gap-3">
                <div id="ktsIconWrap" class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="10" y1="15" x2="10" y2="9"/><line x1="14" y1="15" x2="14" y2="9"/></svg>
                </div>
                <div>
                    <h3 id="ktsTitle" class="text-[15.5px] font-extrabold text-slate-900 leading-snug">Nonaktifkan Produk Sementara?</h3>
                    <p id="ktsSub" class="text-[12px] text-slate-500 mt-0.5 leading-relaxed">
                        Produk akan disembunyikan dari Katalog Publik &amp; Portal Mitra B2B dan dipindahkan ke tab Arsip / Nonaktif.
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalKatalogToggleStatus')" class="p-1 text-slate-400 hover:text-slate-700 active:scale-95">
                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="katalogToggleStatusForm" method="POST" action="" class="p-5 space-y-4">
            @csrf
            @method('PATCH')

            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 text-[12px]">
                <span id="ktsCode" class="font-mono text-[11px] font-bold text-slate-500 tabular-nums">-</span>
                <p id="ktsName" class="text-[13px] font-extrabold text-slate-900 mt-0.5">-</p>
            </div>

            <div id="ktsReasonWrap" class="space-y-3">
                <div>
                    <label for="ktsReason" class="block text-[12px] font-bold text-slate-700 mb-1.5">Alasan Penonaktifan Produk</label>
                    <select id="ktsReason" name="reason"
                            class="w-full px-3 py-2 text-[12.5px] font-semibold text-slate-800 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500">
                        <option value="Pemeliharaan / Kalibrasi Berkala">Pemeliharaan / Kalibrasi Berkala</option>
                        <option value="Stok Habis / Kapasitas Penuh">Stok Habis / Kapasitas Penuh</option>
                        <option value="Evaluasi &amp; Penyesuaian Tarif BLU">Evaluasi &amp; Penyesuaian Tarif BLU</option>
                        <option value="Pembaruan Spesifikasi Teknis">Pembaruan Spesifikasi Teknis</option>
                    </select>
                </div>
                <div>
                    <label for="ktsNote" class="block text-[11.5px] font-semibold text-slate-600 mb-1">Catatan Tambahan (Opsional)</label>
                    <input id="ktsNote" type="text" name="custom_note" placeholder="Contoh: Estimasi aktif kembali minggu depan..."
                           class="w-full px-3 py-2 text-[12px] text-slate-800 bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalKatalogToggleStatus')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold transition-all active:scale-95">
                    Batal
                </button>
                <button type="submit" id="ktsSubmitBtn"
                        class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                    Ya, Nonaktifkan Produk
                </button>
            </div>
        </form>
    </div>
</div>

{{-- =======================================================================
     MODAL 05f: KONFIRMASI HAPUS PRODUK (NUANSA MERAH + PROTEKSI RELASI)
     ======================================================================= --}}
<div id="modalKatalogDelete" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-rose-600 w-full max-w-[460px] overflow-hidden">
        <div class="px-5 pt-5 pb-3.5 flex items-start justify-between gap-3 border-b border-slate-100">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                </div>
                <div>
                    <h3 class="text-[15.5px] font-extrabold text-slate-900 leading-snug">Hapus Produk dari Katalog?</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5 leading-relaxed">
                        Tindakan ini akan menghapus data produk secara permanen jika belum pernah digunakan dalam transaksi pesanan.
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalKatalogDelete')" class="p-1 text-slate-400 hover:text-slate-700 active:scale-95">
                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="katalogDeleteForm" method="POST" action="" class="p-5 space-y-4">
            @csrf
            @method('DELETE')

            <div class="rounded-lg bg-rose-50/60 border border-rose-200 p-3 text-[12px]">
                <span id="kdelCode" class="font-mono text-[11px] font-bold text-rose-600 tabular-nums">-</span>
                <p id="kdelName" class="text-[13.5px] font-extrabold text-slate-900 mt-0.5">-</p>
                <p id="kdelUnit" class="text-[11.5px] text-slate-600 mt-0.5">-</p>
            </div>

            <div id="kdelRelationWarn" class="hidden rounded-lg bg-amber-50 border border-amber-200 p-3 text-[11.5px] text-amber-800 leading-relaxed">
                <strong>Proteksi Riwayat Transaksi Aktif:</strong> Produk ini sudah memiliki catatan pemakaian pada pesanan BLU. Penghapusan permanen akan ditolak sistem; disarankan memakai opsi <strong>Nonaktifkan / Arsipkan Produk</strong>.
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalKatalogDelete')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold transition-all active:scale-95">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                    Ya, Hapus Produk
                </button>
            </div>
        </form>
    </div>
</div>
