{{-- Modal Detail & Approval Pre-Order / Kemitraan B2B (Aksi Nyata ke Database) --}}
<div id="modalApprovalB2b" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-[2px] p-3 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="b2bModalTitle">
    <div class="relative w-full max-w-[740px] bg-white rounded-2xl shadow-2xl border border-slate-200/90 overflow-hidden my-auto">
        <div class="h-1 w-full bg-gradient-to-r from-[#0B192C] via-[#00877A] to-[#00A88F]"></div>

        {{-- Header --}}
        <div class="px-6 pt-4 pb-3 border-b border-slate-100 flex items-start justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-[10px] font-bold tracking-wider uppercase">
                    <svg width="12" height="12" class="w-3 h-3 text-sky-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="2" y="7" width="20" height="14" rx="2"></rect>
                        <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                    </svg>
                    <span>APPROVAL PRE-ORDER &amp; KEMITRAAN B2B</span>
                </div>
                <h2 id="b2bModalTitle" class="mt-1.5 text-[19px] font-extrabold text-slate-900 tracking-tight">
                    Tinjauan Pengajuan Kemitraan B2B
                </h2>
                <p id="b2bOrderMeta" class="mt-0.5 text-[11.5px] text-slate-500 tabular-nums">-</p>
            </div>
            <button type="button" onclick="closePimpinanModal('modalApprovalB2b')" aria-label="Tutup modal B2B"
                    class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center shrink-0">
                <svg width="17" height="17" class="w-[17px] h-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="px-6 py-4 space-y-3.5 max-h-[75vh] overflow-y-auto">
            {{-- Identitas Entitas Mitra Industri --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-1">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Entitas Mitra Industri</p>
                    <p id="b2bCompanyName" class="text-[14px] font-extrabold text-slate-900">-</p>
                    <p class="text-[11.5px] text-slate-600">PIC: <strong id="b2bPicName" class="text-slate-800">-</strong></p>
                    <p class="text-[11px] text-slate-500 tabular-nums">NPWP: <span id="b2bNpwp" class="font-mono text-slate-700">-</span> &bull; NIB: <span id="b2bNib" class="font-mono text-slate-700">-</span></p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-1">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Status Pemeriksaan &amp; Jadwal</p>
                    <p id="b2bStateLabel" class="text-[12.5px] font-extrabold text-[#00877A]">-</p>
                    <p class="text-[11px] text-slate-600">Tipe Layanan: <strong id="b2bOrderType">-</strong></p>
                    <p class="text-[11px] text-slate-500 tabular-nums">Estimasi: <span id="b2bEstimasi">-</span> &bull; Invoice: <span id="b2bInvoiceNo" class="font-mono font-semibold text-slate-700">-</span></p>
                </div>
            </div>

            {{-- Rincian Produk / Kustomisasi & Qty --}}
            <div class="rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-[11px]">
                    <span class="font-bold text-slate-700 uppercase tracking-wider">Rincian Item &amp; Kuantitas</span>
                    <span id="b2bTotalQtyBadge" class="font-bold text-[#00877A] tabular-nums">0 Unit</span>
                </div>
                <table class="w-full text-[12px]">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10.5px] text-slate-500 uppercase bg-white">
                            <th class="text-left px-3.5 py-2 font-bold">Produk / Fasilitas</th>
                            <th class="text-left px-3 py-2 font-bold">Unit</th>
                            <th class="text-right px-3 py-2 font-bold">Qty</th>
                            <th class="text-right px-3 py-2 font-bold">Tarif B2B</th>
                            <th class="text-right px-3.5 py-2 font-bold">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="b2bItemsTbody" class="divide-y divide-slate-100 bg-white tabular-nums">
                        {{-- Diisi dinamis JS --}}
                    </tbody>
                </table>
            </div>

            {{-- Kalkulasi Nilai Kontrak + PPN 11% + PPh 23 + e-Meterai --}}
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-6 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                    <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Catatan Teknis &amp; Pemeriksaan RTPU</p>
                    <p id="b2bNotes" class="text-[11.5px] text-slate-700 leading-relaxed whitespace-pre-line max-h-28 overflow-y-auto">-</p>
                </div>

                <div class="sm:col-span-6 rounded-xl border border-[#00877A]/25 bg-[#F0FDFA] p-3.5 space-y-1.5 text-[11.5px] tabular-nums">
                    <div class="flex justify-between text-slate-600">
                        <span>Dasar Pengenaan Pajak (DPP)</span>
                        <span id="b2bFinDpp" class="font-bold text-slate-900">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Diskon Kemitraan B2B</span>
                        <span id="b2bFinDisc" class="font-semibold text-emerald-700">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>PPN 11% (BLU Standar)</span>
                        <span id="b2bFinPpn" class="font-bold text-slate-900">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Potongan PPh 23 (2% Jasa/Lab)</span>
                        <span id="b2bFinPph23" class="font-semibold text-rose-700">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Bea e-Meterai Elektronik</span>
                        <span id="b2bFinEmeterai" class="font-bold text-slate-900">Rp 0</span>
                    </div>
                    <div class="pt-2 mt-1 border-t border-[#00877A]/25 flex justify-between items-baseline">
                        <span class="font-extrabold text-slate-900 text-[12px]">Nilai Kontrak (100% Lunas)</span>
                        <span id="b2bFinGrand" class="font-extrabold text-[#00877A] text-[16px]">Rp 0</span>
                    </div>
                </div>
            </div>

            {{-- Form Persetujuan B2B --}}
            <form id="b2bApproveForm" method="POST" action="#" class="rounded-xl border border-slate-200 bg-white p-3.5">
                @csrf
                <label for="b2bCatatanDisposisi" class="block text-[11px] font-bold text-slate-700 mb-1">
                    Arahan / Catatan Disposisi Pimpinan RTPU (Opsional)
                </label>
                <input type="text" id="b2bCatatanDisposisi" name="catatan_disposisi" maxlength="500"
                       placeholder="Contoh: Disetujui, silakan Admin RTPU terbitkan Invoice VA Mandiri BLU 100% Lunas."
                       class="w-full h-9 px-3 rounded-lg border border-slate-200 text-[12px] text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </form>

            {{-- Panel Revisi B2B (Toggle) --}}
            <form id="b2bReviseForm" method="POST" action="#" class="hidden rounded-xl border border-rose-300 bg-rose-50/70 p-3.5 space-y-2">
                @csrf
                <div class="flex items-center justify-between">
                    <p class="text-[12px] font-extrabold text-rose-900">Permintaan Revisi Pengajuan Pre-Order B2B</p>
                    <button type="button" onclick="toggleB2bRevisePanel(false)" class="text-[11px] font-semibold text-rose-700 hover:underline">Tutup</button>
                </div>
                <textarea id="b2bCatatanRevisi" name="catatan_revisi" rows="2" required minlength="10"
                          placeholder="Tuliskan alasan permintaan revisi spesifikasi, kapasitas lab, atau syarat kemitraan (minimal 10 karakter)..."
                          class="w-full px-3 py-2 rounded-lg border border-rose-300 bg-white text-[12px] text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-400/30"></textarea>
                <div class="flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[12px] font-bold shadow-sm">
                        <span>Kirim Permintaan Revisi</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] text-slate-500">Skema Pembayaran BLU: <strong>100% Lunas (Tanpa DP)</strong></span>
            <div id="b2bModalActionBtns" class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="closePimpinanModal('modalApprovalB2b')"
                        class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-[12px] font-bold">
                    Tutup
                </button>
                <button type="button" id="b2bReviseBtn" onclick="toggleB2bRevisePanel(true)"
                        class="px-3.5 py-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[12px] font-bold">
                    Minta Revisi
                </button>
                <button type="submit" form="b2bApproveForm" id="b2bApproveBtn"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span>Setujui &amp; Izinkan Penerbitan Invoice BLU</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        function fmtRp(val) {
            return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
        }

        window.toggleB2bRevisePanel = function (show) {
            const form = document.getElementById('b2bReviseForm');
            if (!form) return;
            form.classList.toggle('hidden', !show);
            if (show) {
                const ta = document.getElementById('b2bCatatanRevisi');
                if (ta) ta.focus();
            }
        };

        window.openB2bApprovalModal = function (orderId) {
            const map = window.PIMPINAN_B2B_PAYLOADS || {};
            const d = map[orderId];
            if (!d) return;

            document.getElementById('b2bOrderMeta').textContent = d.order_code + ' • Diajukan ' + d.created_at_label;
            document.getElementById('b2bCompanyName').textContent = d.company_name;
            document.getElementById('b2bPicName').textContent = d.pic_name;
            document.getElementById('b2bNpwp').textContent = d.npwp;
            document.getElementById('b2bNib').textContent = d.nib;
            document.getElementById('b2bStateLabel').textContent = d.approval_state_label;
            document.getElementById('b2bOrderType').textContent = d.order_type_label;
            document.getElementById('b2bEstimasi').textContent = (d.estimasi_hari || 7) + ' Hari Kerja';
            document.getElementById('b2bInvoiceNo').textContent = d.invoice_number;
            document.getElementById('b2bTotalQtyBadge').textContent = d.total_qty + ' Item / Sesi';
            document.getElementById('b2bNotes').textContent = d.notes;

            const tbody = document.getElementById('b2bItemsTbody');
            tbody.innerHTML = '';
            (d.items || []).forEach(function (it) {
                const tr = document.createElement('tr');
                tr.innerHTML =
                    '<td class="px-3.5 py-2"><p class="font-bold text-slate-900">' + it.name + '</p><p class="text-[10px] font-mono text-slate-400">' + it.code + '</p></td>' +
                    '<td class="px-3 py-2 text-slate-600">' + it.unit + '</td>' +
                    '<td class="px-3 py-2 text-right font-bold text-slate-900">' + it.quantity + '</td>' +
                    '<td class="px-3 py-2 text-right text-slate-700">' + fmtRp(it.unit_price) + '</td>' +
                    '<td class="px-3.5 py-2 text-right font-bold text-slate-900">' + fmtRp(it.subtotal) + '</td>';
                tbody.appendChild(tr);
            });

            const fin = d.financials || {};
            document.getElementById('b2bFinDpp').textContent = fmtRp(fin.dpp_net);
            document.getElementById('b2bFinDisc').textContent = (fin.discount_b2b > 0 ? '-' : '') + fmtRp(fin.discount_b2b);
            document.getElementById('b2bFinPpn').textContent = fmtRp(fin.ppn_amount);
            document.getElementById('b2bFinPph23').textContent = (fin.pph23_amount > 0 ? '-' : '') + fmtRp(fin.pph23_amount);
            document.getElementById('b2bFinEmeterai').textContent = fmtRp(fin.emeterai_amount);
            document.getElementById('b2bFinGrand').textContent = fmtRp(fin.grand_total);

            document.getElementById('b2bApproveForm').action = d.approve_url;
            document.getElementById('b2bReviseForm').action = d.revise_url;
            document.getElementById('b2bCatatanDisposisi').value = '';
            document.getElementById('b2bCatatanRevisi').value = '';

            const canAct = d.approval_state === 'pending';
            document.getElementById('b2bApproveForm').classList.toggle('hidden', !canAct);
            document.getElementById('b2bApproveBtn').classList.toggle('hidden', !canAct);
            document.getElementById('b2bReviseBtn').classList.toggle('hidden', !canAct);
            toggleB2bRevisePanel(false);

            openPimpinanModal('modalApprovalB2b');
        };
    })();
</script>
@endpush
