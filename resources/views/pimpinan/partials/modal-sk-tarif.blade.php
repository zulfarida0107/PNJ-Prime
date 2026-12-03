{{-- Modal Otorisasi Persetujuan SK Tarif & HPP (Mengacu Persis Mockup 31 + Kalkulasi Real-Time + 2 Aksi Backend Nyata) --}}
<div id="modalOtorisasiSkTarif" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-[2px] p-3 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="skModalTitle">
    <div class="relative w-full max-w-[820px] bg-white rounded-2xl shadow-2xl border border-slate-200/90 overflow-hidden my-auto">
        {{-- Top Accent Bar PNJ Teal --}}
        <div class="h-1 w-full bg-gradient-to-r from-[#00685F] via-[#00877A] to-[#00A88F]"></div>

        {{-- Header Modal --}}
        <div class="px-6 pt-4 pb-3 border-b border-slate-100 flex items-start justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#E6F7F5] border border-[#00877A]/20 text-[#006E63] text-[10px] font-bold tracking-wider uppercase">
                    <svg width="12" height="12" class="w-3 h-3 text-[#00877A]" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"></path>
                    </svg>
                    <span>PORTAL PIMPINAN RTPU &bull; BLU PNJ</span>
                </div>
                <h2 id="skModalTitle" class="mt-1.5 text-[20px] font-extrabold text-slate-900 tracking-tight">
                    Otorisasi Persetujuan SK Tarif &amp; HPP
                </h2>
                <p class="mt-0.5 text-[11.5px] text-slate-500 leading-relaxed max-w-xl">
                    Persetujuan resmi tingkat pimpinan untuk penetapan Harga Pokok Penjualan (HPP) dan pengesahan Surat Keputusan (SK) Tarif produk inovasi ke dalam etalase katalog resmi PNJ Prime.
                </p>
            </div>
            <button type="button" onclick="closePimpinanModal('modalOtorisasiSkTarif')" aria-label="Tutup modal SK Tarif"
                    class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center shrink-0">
                <svg width="17" height="17" class="w-[17px] h-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        {{-- Body Modal --}}
        <div class="px-6 py-4 space-y-3.5 max-h-[75vh] overflow-y-auto">
            {{-- Kartu Utama: Spesifikasi Penetapan SK Tarif & HPP --}}
            <div class="rounded-xl border border-slate-200/90 bg-[#F8FAFC] p-4 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                    <div class="flex items-center gap-1.5 text-[10.5px] font-extrabold tracking-wider text-slate-500 uppercase">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                        <span>SPESIFIKASI PENETAPAN SK TARIF &amp; HPP</span>
                    </div>
                    <span id="skStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span id="skStatusText">Siap Disahkan</span>
                    </span>
                </div>

                {{-- Nama Produk & Skor Kurasi --}}
                <div class="space-y-1.5">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div>
                            <p class="text-[10.5px] font-medium text-slate-500">Nama Produk / Inovasi Layanan</p>
                            <h3 id="skProductName" class="text-[15.5px] font-extrabold text-slate-900 leading-snug">-</h3>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#E6F7F5] border border-[#00877A]/20 text-[#006E63] text-[10.5px] font-bold shrink-0">
                            <svg width="13" height="13" class="w-3.5 h-3.5 text-[#00877A]" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"></path>
                            </svg>
                            <span>Lolos Kurasi RTPU</span>
                        </span>
                    </div>

                    <div class="text-[11.5px]">
                        <span class="text-slate-500">Unit Pengusul / Jurusan:</span>
                        <span id="skUnitName" class="font-bold text-slate-800 ml-1">-</span>
                        <span class="mx-1.5 text-slate-300">&bull;</span>
                        <span id="skCurationScore" class="font-bold text-[#00877A] tabular-nums">Skor Kurasi Admin RTPU: 94/100 (Sangat Layak)</span>
                    </div>
                </div>

                {{-- Rincian HPP Per Unit (3 Kolom) --}}
                <div>
                    <div class="flex items-center justify-between text-[10.5px] mb-1.5">
                        <span class="font-bold tracking-wider text-slate-500 uppercase">Rincian Harga Pokok Penjualan (HPP) Per Unit</span>
                        <span class="font-extrabold text-slate-900 tabular-nums">Total HPP: <span id="skTotalHppText">Rp 0</span></span>
                    </div>
                    <div id="skHppGrid" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        {{-- Diisi dinamis JS --}}
                    </div>
                </div>

                {{-- Form Pengesahan SK Tarif (Harga Katalog B2B & B2C + Margin & Royalti Real-Time) --}}
                <form id="skApproveForm" method="POST" action="#" class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-3">
                    @csrf
                    <input type="hidden" name="hpp" id="skHppInput" value="0">

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <p class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Usulan Harga Katalog / Etalase B2B</p>
                            <div class="flex items-baseline gap-1 mt-0.5">
                                <span id="skDisplayB2bPrice" class="text-[24px] font-extrabold text-[#00877A] tracking-tight tabular-nums">Rp 0</span>
                                <span id="skRateUnitLabel" class="text-[11.5px] font-semibold text-slate-500">/ Unit</span>
                            </div>
                        </div>
                        <div class="flex flex-col sm:items-end gap-1">
                            <span id="skMarginPill" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-extrabold tabular-nums">
                                <svg width="12" height="12" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                                    <polyline points="17 6 23 6 23 12"></polyline>
                                </svg>
                                <span id="skMarginText">Margin: +0% (+Rp 0)</span>
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                Bebas Retribusi Ganda PP 49/2022
                            </span>
                        </div>
                    </div>

                    {{-- Input Konfirmasi Harga Katalog B2B & B2C Real-Time --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-slate-100">
                        <div>
                            <label for="skPriceB2bInput" class="block text-[10.5px] font-bold text-slate-700 mb-1">
                                Konfirmasi Harga Katalog B2B (Rp)
                            </label>
                            <input type="number" id="skPriceB2bInput" name="price_b2b" min="1000" step="500" required
                                   class="w-full h-9 px-3 rounded-lg border border-slate-200 text-[12.5px] font-bold text-slate-900 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]">
                        </div>
                        <div>
                            <label for="skPriceB2cInput" class="block text-[10.5px] font-bold text-slate-700 mb-1">
                                Konfirmasi Harga Katalog B2C / Publik (Rp)
                            </label>
                            <input type="number" id="skPriceB2cInput" name="price_b2c" min="1000" step="500" required
                                   class="w-full h-9 px-3 rounded-lg border border-slate-200 text-[12.5px] font-bold text-slate-900 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#00877A]/20 focus:border-[#00877A]">
                        </div>
                    </div>

                    {{-- Peringatan Validasi Harga < HPP --}}
                    <div id="skPriceWarning" class="hidden px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-semibold">
                        Harga katalog tidak boleh lebih rendah dari Total HPP per unit.
                    </div>

                    {{-- Kalkulasi Skema Royalti Otomatis Real-Time (70% / 15% / 15%) --}}
                    <div class="rounded-lg bg-[#F0FDFA] border border-[#00877A]/15 px-3 py-2 text-[11px] text-slate-700">
                        <p class="font-bold text-[#006E63] mb-1">
                            Skema Royalti Otomatis (SK Direktur No. 128/2026) dari Margin Neto:
                        </p>
                        <div class="grid grid-cols-3 gap-2 tabular-nums">
                            <div>
                                <span class="block text-[10px] text-slate-500">70% Inovator Dosen/Mhs</span>
                                <span id="skRoyaltyInovator" class="font-extrabold text-slate-900">Rp 0</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-500">15% Kas RTPU</span>
                                <span id="skRoyaltyRtpu" class="font-extrabold text-slate-900">Rp 0</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-500">15% Lab / Jurusan</span>
                                <span id="skRoyaltyLab" class="font-extrabold text-slate-900">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="skCatatanPimpinan" class="block text-[10.5px] font-semibold text-slate-600 mb-1">
                            Catatan Pengesahan Pimpinan (Opsional)
                        </label>
                        <input type="text" id="skCatatanPimpinan" name="catatan_pimpinan" maxlength="500"
                               placeholder="Contoh: Disetujui sesuai rincian HPP hasil kurasi RTPU untuk katalog Q4 2026."
                               class="w-full h-8 px-3 rounded-lg border border-slate-200 text-[11.5px] text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                    </div>
                </form>
            </div>

            {{-- Kotak Informasi Dampak Pengesahan (Persis Mockup 31) --}}
            <div class="rounded-xl border border-[#00877A]/25 bg-[#ECFAF7] px-4 py-3 flex items-start gap-3">
                <div class="w-7 h-7 rounded-lg bg-[#00877A]/15 text-[#006E63] flex items-center justify-center shrink-0 mt-0.5">
                    <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m14 13-7.5 7.5c-.83.83-2.17.83-3 0 0 0 0 0 0 0a2.12 2.12 0 0 1 0-3L11 10"></path>
                        <path d="m16 16 6-6"></path>
                        <path d="m8 8 6-6"></path>
                        <path d="m9 7 8 8"></path>
                        <path d="m21 11-8-8"></path>
                    </svg>
                </div>
                <div class="text-[11.5px] leading-relaxed">
                    <p class="font-bold text-slate-900">
                        Tindakan ini akan mengesahkan harga secara final dan menerbitkan SK Tarif resmi untuk produk ini ke dalam katalog PNJ Prime.
                    </p>
                    <p class="text-slate-600 mt-0.5">
                        Dokumen SK Tarif elektronik bertanda tangan digital Pimpinan RTPU PNJ akan otomatis diarsipkan dalam sistem E-Office dan diintegrasikan ke etalase publik.
                    </p>
                </div>
            </div>

            {{-- Panel Form Revisi ke Admin RTPU (Toggle saat tombol Kembalikan Revisi diklik) --}}
            <form id="skReviseForm" method="POST" action="#" class="hidden rounded-xl border border-amber-300 bg-amber-50/70 p-3.5 space-y-2.5">
                @csrf
                <div class="flex items-center justify-between">
                    <p class="text-[12px] font-extrabold text-amber-900">Kembalikan Pengajuan ke Admin RTPU untuk Revisi</p>
                    <button type="button" onclick="toggleSkRevisePanel(false)" class="text-[11px] font-semibold text-amber-700 hover:underline">Tutup Form Revisi</button>
                </div>
                <div>
                    <label for="skCatatanRevisi" class="block text-[11px] font-bold text-amber-900 mb-1">
                        Catatan Revisi Pimpinan RTPU <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="skCatatanRevisi" name="catatan_revisi" rows="2" required minlength="10"
                              placeholder="Tuliskan poin perbaikan HPP, tarif, atau kelengkapan dokumen kurasi yang wajib diperbaiki Admin RTPU (minimal 10 karakter)..."
                              class="w-full px-3 py-2 rounded-lg border border-amber-300 bg-white text-[12px] text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-400/30 focus:border-amber-500"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[12px] font-bold shadow-sm transition-colors">
                        <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polyline points="9 14 4 9 9 4"></polyline>
                            <path d="M20 20v-7a4 4 0 0 0-4-4H4"></path>
                        </svg>
                        <span>Kirim Pengembalian Revisi</span>
                    </button>
                </div>
            </form>

            {{-- Blok Otorisasi Digital (Persis Mockup 31) --}}
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#E6F7F5] border border-[#00877A]/20 text-[#00877A] flex items-center justify-center shrink-0">
                        <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"></path>
                            <path d="M5 19.5C5.5 18 6 15 6 12c0-.7.12-1.37.34-2"></path>
                            <path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"></path>
                            <path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"></path>
                            <path d="M8.65 22c.21-.66.45-1.32.57-2"></path>
                            <path d="M14 13.12c0 2.38 0 6.38-1 8.88"></path>
                            <path d="M2 16h.01"></path>
                            <path d="M21.8 16c.2-2 .131-5.354 0-6"></path>
                            <path d="M9 6.8a6 6 0 0 1 9 5.2c0 .47 0 1.17-.02 2"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[12.5px] font-bold text-slate-900 truncate">Otorisasi Digital: Akun Pimpinan RTPU Terautentikasi</p>
                        <p class="text-[11px] text-slate-500 truncate">
                            {{ $portalUser->name ?? 'Kepala Unit UPA-RTPU PNJ' }} (Kepala Unit UPA-RTPU PNJ)
                        </p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-[#006E63] text-[10.5px] font-bold shrink-0">
                    <svg width="12" height="12" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>Kredensial Aktif</span>
                </span>
            </div>
        </div>

        {{-- Footer Modal (1 Baris Rapi pada Desktop 1366x768) --}}
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200/80 flex flex-wrap lg:flex-nowrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-1.5 text-[10.5px] font-medium text-slate-500 whitespace-nowrap shrink-0">
                <svg width="13" height="13" class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span>Protokol Enkripsi TLS 1.3 Terlindungi</span>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center justify-end gap-2 shrink-0">
                <button type="button" onclick="closePimpinanModal('modalOtorisasiSkTarif')"
                        class="px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-[11.5px] font-bold whitespace-nowrap transition-colors">
                    Batal
                </button>
                <a id="skPrintBtn" href="#" target="_blank" title="Cetak SK Tarif (PDF A4)"
                   class="hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-[#00877A] bg-white hover:bg-[#F0FDFA] text-[#00877A] text-[11.5px] font-bold whitespace-nowrap transition-colors">
                    <svg width="13" height="13" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    <span>Cetak SK Tarif</span>
                </a>
                <button type="button" id="skReviseToggleBtn" onclick="toggleSkRevisePanel(true)" title="Kembalikan ke Admin RTPU (Revisi)"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[11.5px] font-bold whitespace-nowrap transition-colors">
                    <span>Kembalikan Revisi</span>
                </button>
                <button type="submit" form="skApproveForm" id="skApproveSubmitBtn"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[11.5px] font-bold whitespace-nowrap shadow-sm transition-colors">
                    <svg width="13" height="13" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span>Setujui &amp; Sahkan SK Tarif</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        let currentSkHpp = 0;

        function fmtRp(val) {
            const num = Math.round(Number(val) || 0);
            return 'Rp ' + num.toLocaleString('id-ID');
        }

        function recalcSkModal() {
            const b2bInput = document.getElementById('skPriceB2bInput');
            const b2cInput = document.getElementById('skPriceB2cInput');
            const b2b = Math.max(0, Number(b2bInput.value) || 0);
            const b2c = Math.max(0, Number(b2cInput.value) || 0);
            const margin = b2b - currentSkHpp;
            const marginPct = currentSkHpp > 0 ? ((margin / currentSkHpp) * 100) : 0;

            document.getElementById('skDisplayB2bPrice').textContent = fmtRp(b2b);

            const marginPill = document.getElementById('skMarginPill');
            const marginText = document.getElementById('skMarginText');
            const warningEl = document.getElementById('skPriceWarning');
            const submitBtn = document.getElementById('skApproveSubmitBtn');

            const isBelowHpp = currentSkHpp > 0 && (b2b < currentSkHpp || b2c < currentSkHpp);
            if (isBelowHpp) {
                marginPill.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-extrabold tabular-nums';
                marginText.textContent = 'Margin Negatif (' + marginPct.toFixed(1) + '%)';
                warningEl.classList.remove('hidden');
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                marginPill.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-extrabold tabular-nums';
                marginText.textContent = 'Margin: +' + marginPct.toFixed(1) + '% (+' + fmtRp(Math.max(0, margin)) + ')';
                warningEl.classList.add('hidden');
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }

            const baseRoyalty = Math.max(0, margin);
            const rInovator = Math.round(baseRoyalty * 0.70);
            const rRtpu = Math.round(baseRoyalty * 0.15);
            const rLab = Math.max(0, baseRoyalty - rInovator - rRtpu);

            document.getElementById('skRoyaltyInovator').textContent = fmtRp(rInovator);
            document.getElementById('skRoyaltyRtpu').textContent = fmtRp(rRtpu);
            document.getElementById('skRoyaltyLab').textContent = fmtRp(rLab);
        }

        window.toggleSkRevisePanel = function (show) {
            const form = document.getElementById('skReviseForm');
            if (!form) return;
            form.classList.toggle('hidden', !show);
            if (show) {
                const ta = document.getElementById('skCatatanRevisi');
                if (ta) ta.focus();
            }
        };

        window.openSkTarifModal = function (productId) {
            const map = window.PIMPINAN_SK_PAYLOADS || {};
            const data = map[productId];
            if (!data) return;

            currentSkHpp = Number(data.hpp) || 0;

            document.getElementById('skProductName').textContent = data.name;
            document.getElementById('skUnitName').textContent = data.unit_name;
            document.getElementById('skCurationScore').textContent = 'Skor Kurasi Admin RTPU: ' + data.curation_score + '/100 (' + data.curation_grade + ')';
            document.getElementById('skStatusText').textContent = data.status_label;
            document.getElementById('skTotalHppText').textContent = fmtRp(currentSkHpp);
            document.getElementById('skRateUnitLabel').textContent = data.rate_unit || '/ Unit';
            document.getElementById('skHppInput').value = Math.round(currentSkHpp);

            const grid = document.getElementById('skHppGrid');
            grid.innerHTML = '';
            (data.hpp_breakdown || []).forEach(function (item) {
                const card = document.createElement('div');
                card.className = 'rounded-lg border border-slate-200/90 bg-white px-3 py-2';
                card.innerHTML =
                    '<p class="text-[10px] font-semibold text-slate-500 truncate">' + item.label + '</p>' +
                    '<p class="text-[13.5px] font-extrabold text-slate-900 tabular-nums mt-0.5">' + fmtRp(item.amount) + '</p>' +
                    '<p class="text-[10px] text-slate-400 truncate mt-0.5">' + item.desc + '</p>';
                grid.appendChild(card);
            });

            document.getElementById('skPriceB2bInput').value = Math.round(Number(data.price_b2b) || 0);
            document.getElementById('skPriceB2cInput').value = Math.round(Number(data.price_b2c) || 0);
            document.getElementById('skCatatanPimpinan').value = '';
            document.getElementById('skCatatanRevisi').value = '';

            document.getElementById('skApproveForm').action = data.approve_url;
            document.getElementById('skReviseForm').action = data.revise_url;

            const printBtn = document.getElementById('skPrintBtn');
            if (data.status === 'tayang' && data.print_sk_url) {
                printBtn.href = data.print_sk_url;
                printBtn.classList.remove('hidden');
            } else {
                printBtn.classList.add('hidden');
            }

            toggleSkRevisePanel(false);
            recalcSkModal();
            openPimpinanModal('modalOtorisasiSkTarif');
        };

        document.addEventListener('DOMContentLoaded', function () {
            ['skPriceB2bInput', 'skPriceB2cInput'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.addEventListener('input', recalcSkModal);
            });
        });
    })();
</script>
@endpush
