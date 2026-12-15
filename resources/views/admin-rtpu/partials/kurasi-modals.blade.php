{{-- =======================================================================
     MODAL PRATINJAU DETAIL PRODUK (KURASI — 2 KOLOM)
     ======================================================================= --}}
<div id="modalKurasiPreview" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-[820px] max-h-[92vh] flex flex-col overflow-hidden">
        {{-- Header --}}
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-start gap-2.5 min-w-0">
                <span class="w-2.5 h-2.5 rounded-full bg-[#00877A] mt-1.5 shrink-0"></span>
                <div class="min-w-0">
                    <h3 class="text-[16px] font-extrabold text-slate-900 tracking-tight leading-snug">Detail Produk / Fasilitas</h3>
                    <p class="text-[11.5px] text-slate-500 mt-0.5 tabular-nums truncate">
                        Kode Produk: <strong id="kpCode" class="font-mono text-slate-700">-</strong> &bull; Pengajuan Kurasi UPA-RTPU PNJ
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <span id="kpStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border">-</span>
                <button type="button" onclick="closeModal('modalKurasiPreview')"
                        class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors active:scale-95">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>

        {{-- Body 2 Kolom --}}
        <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-12 gap-5 text-[12px]">
            {{-- Kolom Kiri (~42%): Media & Dokumentasi --}}
            <div class="md:col-span-5 space-y-3.5">
                <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                    <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                    <span>MEDIA &amp; DOKUMENTASI</span>
                </div>

                <div class="relative aspect-[16/10] w-full rounded-xl overflow-hidden bg-slate-100 border border-slate-200">
                    <img id="kpImage" src="" alt="Foto Produk" class="hidden w-full h-full object-cover">
                    <div id="kpImageFallback" class="w-full h-full flex flex-col items-center justify-center text-slate-400 gap-1.5 bg-slate-50">
                        <svg width="32" height="32" class="w-8 h-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span class="text-[11px] font-medium">Belum ada foto produk</span>
                    </div>
                    <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-md bg-slate-900/75 text-white text-[10px] font-semibold backdrop-blur-xs">Foto Utama</span>
                    <span id="kpTrlBadge" class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-md bg-[#00877A] text-white text-[10px] font-bold shadow-xs">-</span>
                </div>

                {{-- Kotak Link Video Produk --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10.5px] font-semibold text-slate-400">Link Video Produk</p>
                            <p id="kpVideoText" class="text-[11.5px] font-mono text-slate-700 truncate">-</p>
                        </div>
                    </div>
                    <a id="kpVideoLink" href="#" target="_blank" rel="noopener noreferrer"
                       class="shrink-0 text-[11.5px] font-bold text-[#00877A] hover:text-[#006E63] whitespace-nowrap">
                        Tonton &#8599;
                    </a>
                </div>
            </div>

            {{-- Kolom Kanan (~58%): Informasi Produk & Tarif --}}
            <div class="md:col-span-7 space-y-4">
                <div>
                    <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">
                        <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                        <span>INFORMASI PRODUK</span>
                    </div>
                    <h4 id="kpName" class="text-[16.5px] font-extrabold text-slate-900 leading-snug">-</h4>

                    <div class="mt-2.5 grid grid-cols-2 gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Unit Pengelola</p>
                            <p id="kpUnit" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Kategori &amp; Sub-Kategori</p>
                            <p id="kpCategory" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Tipe Order &amp; Estimasi</p>
                            <p id="kpOrderType" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] text-slate-400 font-semibold">Stok / Kuota &amp; Pengusul</p>
                            <p id="kpStockSubmitter" class="font-bold text-slate-800 mt-0.5 tabular-nums">-</p>
                        </div>
                    </div>
                </div>

                {{-- Tarif Resmi BLU --}}
                <div>
                    <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">
                        <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                        <span>TARIF USULAN BLU &amp; HPP</span>
                    </div>
                    <div class="rounded-xl bg-[#F0FDFA] border border-[#99F6E4] p-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div class="tabular-nums">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#00877A]">Tarif Komersial Usulan</p>
                            <p class="text-[20px] font-extrabold text-[#006E63] leading-tight mt-0.5">
                                <span id="kpPriceB2c">Rp 0</span>
                                <span id="kpRateUnit" class="text-[12px] font-semibold text-[#00877A]">/ Unit</span>
                            </p>
                            <p class="text-[11px] text-slate-600 mt-0.5">
                                HPP: <strong id="kpHpp">Rp 0</strong> &bull; Tarif B2B: <strong id="kpPriceB2b">Rp 0</strong> &bull; Skema 100% Lunas
                            </p>
                        </div>
                        <span id="kpShowPricePill" class="px-2.5 py-1 rounded-full text-[11px] font-bold border">-</span>
                    </div>
                </div>

                {{-- Deskripsi & Catatan Kurasi --}}
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                        <span class="w-1 h-3.5 rounded-full bg-[#00877A]"></span>
                        <span>DESKRIPSI &amp; CATATAN KURASI</span>
                    </div>
                    <div id="kpDescription" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700 leading-relaxed whitespace-pre-line">-</div>
                    <div class="p-3 rounded-xl bg-sky-50/70 border border-sky-200/70 text-[11.5px] text-sky-900 leading-relaxed whitespace-pre-line">
                        <strong class="font-bold text-sky-800">Riwayat Catatan Kurasi:</strong>
                        <div id="kpNotes" class="mt-0.5">-</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-3.5 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <p class="text-[11px] text-slate-500 tabular-nums">
                Terakhir diperbarui: <strong id="kpUpdatedAt" class="text-slate-700">-</strong>
            </p>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeModal('modalKurasiPreview')"
                        class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold transition-all active:scale-95">
                    Tutup
                </button>
                <button type="button" id="kpOpenRejectBtn"
                        class="px-3.5 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[12px] font-bold transition-all active:scale-95">
                    Kembalikan Revisi / Tolak
                </button>
                <button type="button" id="kpOpenApproveBtn"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <span>Teruskan ke Pimpinan</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- =======================================================================
     MODAL 04a: TERUSKAN KE PIMPINAN RTPU (NUANSA PNJ TEAL #00877A)
     ======================================================================= --}}
<div id="modalKurasiApprove" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[520px] overflow-hidden">
        <div class="px-6 pt-5 pb-3.5 flex items-start justify-between gap-3 border-b border-slate-100">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                </div>
                <div>
                    <h3 class="text-[15.5px] font-extrabold text-slate-900 leading-snug">Teruskan Produk ke Pimpinan RTPU?</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5">
                        Produk yang lolos telaah kurasi teknis akan diteruskan untuk pengesahan SK Tarif Pimpinan RTPU dan penayangan di Katalog PNJ Prime.
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalKurasiApprove')" class="p-1 text-slate-400 hover:text-slate-700 active:scale-95">
                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="kurasiApproveForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            {{-- Ringkasan Produk --}}
            <div class="rounded-xl bg-[#F0FDFA] border border-[#CCFBF1] p-3.5 text-[12px] space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span id="kaCode" class="font-mono text-[11px] font-bold text-[#00877A] tabular-nums">-</span>
                    <span id="kaPrice" class="font-extrabold text-[#006E63] tabular-nums">-</span>
                </div>
                <p id="kaName" class="text-[13.5px] font-extrabold text-slate-900 leading-snug">-</p>
                <p id="kaUnit" class="text-[11.5px] text-slate-600">-</p>
            </div>

            {{-- Toggle Tampilkan Harga di Katalog Publik --}}
            <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer select-none">
                <div>
                    <p class="text-[12.5px] font-bold text-slate-900">Tampilkan Harga di Katalog Publik</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Aktifkan agar tarif resmi tampil terbuka; matikan jika harga diberikan saat penerbitan Invoice.</p>
                </div>
                <div class="relative inline-flex items-center shrink-0">
                    <input type="hidden" name="show_price" value="0">
                    <input id="kaShowPrice" type="checkbox" name="show_price" value="1" checked class="sr-only peer">
                    <div class="w-10 h-5 bg-slate-300 rounded-full peer peer-checked:bg-[#00877A] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-5"></div>
                </div>
            </label>

            {{-- Catatan Kurasi Opsional --}}
            <div>
                <label for="kaNotes" class="block text-[12px] font-bold text-slate-700 mb-1.5">Catatan Kurasi RTPU (Opsional)</label>
                <textarea id="kaNotes" name="curation_notes" rows="3"
                          placeholder="Contoh: Spesifikasi teknis dan usulan tarif resmi BLU telah diverifikasi. Layak diteruskan ke Pimpinan RTPU."
                          class="w-full px-3.5 py-2.5 text-[12.5px] text-slate-800 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]"></textarea>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalKurasiApprove')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12.5px] font-semibold transition-all active:scale-95">
                    Batal
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95">
                    <svg width="15" height="15" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <span>Teruskan ke Pimpinan</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- =======================================================================
     MODAL 04b: KEMBALIKAN REVISI / TOLAK PENGAJUAN (NUANSA AMBER / MERAH)
     ======================================================================= --}}
<div id="modalKurasiReject" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div id="krCard" class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-amber-500 w-full max-w-[520px] overflow-hidden">
        <div class="px-6 pt-5 pb-3.5 flex items-start justify-between gap-3 border-b border-slate-100">
            <div class="flex items-start gap-3">
                <div id="krIconBox" class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div>
                    <h3 class="text-[15.5px] font-extrabold text-slate-900 leading-snug">Kembalikan Revisi / Tolak Pengajuan</h3>
                    <p class="text-[12px] text-slate-500 mt-0.5">
                        Berikan arahan perbaikan yang jelas untuk Admin P3M atau tolak pengajuan produk yang belum memenuhi syarat BLU.
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalKurasiReject')" class="p-1 text-slate-400 hover:text-slate-700 active:scale-95">
                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="kurasiRejectForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-[12px]">
                <span id="krCode" class="font-mono text-[11px] font-bold text-slate-500 tabular-nums">-</span>
                <p id="krName" class="text-[13.5px] font-extrabold text-slate-900 mt-0.5">-</p>
                <p id="krUnit" class="text-[11.5px] text-slate-500">-</p>
            </div>

            {{-- Pilihan Keputusan --}}
            <div class="space-y-2">
                <p class="text-[12px] font-bold text-slate-700">Pilih Keputusan Kurasi <span class="text-rose-500">*</span></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-amber-200 bg-amber-50/60 cursor-pointer hover:bg-amber-50 transition-colors">
                        <input type="radio" name="decision" value="revisi" checked onchange="syncKurasiRejectTone()"
                               class="mt-0.5 text-amber-600 focus:ring-amber-500">
                        <div>
                            <p class="text-[12px] font-bold text-amber-900">Kembalikan untuk Revisi</p>
                            <p class="text-[10.5px] text-amber-700 leading-snug mt-0.5">Kirim balik ke Admin P3M agar dapat diperbaiki dan diajukan ulang.</p>
                        </div>
                    </label>
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-rose-200 bg-rose-50/50 cursor-pointer hover:bg-rose-50 transition-colors">
                        <input type="radio" name="decision" value="ditolak" onchange="syncKurasiRejectTone()"
                               class="mt-0.5 text-rose-600 focus:ring-rose-500">
                        <div>
                            <p class="text-[12px] font-bold text-rose-900">Tolak Pengajuan</p>
                            <p class="text-[10.5px] text-rose-700 leading-snug mt-0.5">Pengajuan tidak lolos standar komersialisasi BLU PNJ.</p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Catatan Revisi Wajib --}}
            <div>
                <label for="krNotes" class="block text-[12px] font-bold text-slate-800 mb-1.5">
                    Catatan Revisi / Alasan Penolakan <span class="text-rose-600">*</span>
                </label>
                <textarea id="krNotes" name="curation_notes" rows="4" required minlength="10"
                          placeholder="Tuliskan poin perbaikan teknis, kelengkapan foto/video, atau penyesuaian usulan tarif (minimal 10 karakter)..."
                          class="w-full px-3.5 py-2.5 text-[12.5px] text-slate-800 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500"></textarea>
                <p id="krError" class="hidden text-[11px] font-semibold text-rose-600 mt-1">Catatan revisi atau alasan penolakan wajib diisi minimal 10 karakter.</p>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalKurasiReject')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12.5px] font-semibold transition-all active:scale-95">
                    Batal
                </button>
                <button type="submit" id="krSubmitBtn"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[12.5px] font-bold shadow-sm transition-all active:scale-95">
                    <span>Kirim Catatan Revisi ke P3M</span>
                </button>
            </div>
        </form>
    </div>
</div>
