<div class="space-y-4">
    {{-- Header & Breadcrumb --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                <a href="{{ $backRoute }}" class="inline-flex items-center gap-1 font-semibold text-slate-500 transition-colors hover:text-[#00877A]">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                    {{ $backLabel }}
                </a>
                <span>/</span>
                <span class="font-semibold text-[#00877A]">Privasi Data (UU PDP)</span>
            </div>
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">Privasi Data &amp; Penghapusan Data Pribadi</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Pelaksanaan hak subjek data pribadi sesuai <strong class="text-slate-700">UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)</strong> pada ekosistem PNJ Prime.
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-3 py-1.5 text-[11px] font-bold text-sky-800">
            <svg width="14" height="14" class="text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
            Kepatuhan UU PDP No. 27/2022
        </span>
    </div>

    {{-- Ringkasan Transparansi Data UU PDP --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        {{-- Card 1: Data yang akan dihapus/dianonimkan --}}
        <div class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 border border-rose-200/70">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18"/>
                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                        <line x1="10" y1="11" x2="10" y2="17"/>
                        <line x1="14" y1="11" x2="14" y2="17"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Data Pribadi yang Dihapus / Dianonimkan</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        Setelah pengajuan disetujui Admin RTPU, data berikut akan dihapus secara permanen atau dianonimkan:
                    </p>
                </div>
            </div>

            <ul class="mt-3.5 space-y-2 text-xs text-slate-600">
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500"></span>
                    <span><strong class="text-slate-800">Identitas Pribadi &amp; Akun:</strong> Nama lengkap / PIC, alamat email, nomor induk (NIM/NIP), nama perusahaan, dan kredensial login.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500"></span>
                    <span><strong class="text-slate-800">Kontak &amp; Alamat:</strong> Nomor telepon / WhatsApp, alamat pengiriman, alamat penagihan, dan foto profil.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500"></span>
                    <span><strong class="text-slate-800">Dokumen Legalitas KYC:</strong> File fisik <strong>KTP, NPWP, NIB, Akta, dan Profil Perusahaan</strong> akan dihapus secara permanen dari penyimpanan server (Storage).</span>
                </li>
            </ul>
        </div>

        {{-- Card 2: Catatan Retensi Audit Institusi BLU --}}
        <div class="rounded-xl border border-sky-200/80 bg-gradient-to-br from-sky-50/70 via-white to-teal-50/40 p-5 shadow-xs">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100/80 text-sky-700 border border-sky-200">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Catatan Penting Retensi Audit BLU PNJ</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        Pengecualian terbatas demi kepatuhan peraturan perundang-undangan keuangan negara:
                    </p>
                </div>
            </div>

            <div class="mt-3.5 space-y-2.5 text-xs leading-relaxed text-slate-700">
                <p>
                    <strong>Nomor invoice, nominal transaksi, rincian pajak (PPN/PPh 23/e-Meterai), dan catatan transaksi keuangan BLU</strong>
                    tetap disimpan secara <strong>anonim</strong> (identitas diganti menjadi <code class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-800">Pengguna Terhapus #{{ $portalUser->id }}</code>)
                    untuk kebutuhan audit institusi dan pelaporan keuangan Badan Layanan Umum Politeknik Negeri Jakarta.
                </p>
                <p class="rounded-lg border border-sky-200/70 bg-white/80 px-3 py-2 text-[11px] text-slate-600">
                    <strong class="text-sky-800">Prasyarat Persetujuan:</strong> Penghapusan data hanya dapat disetujui oleh Admin RTPU apabila seluruh pesanan produk maupun reservasi/sewa fasilitas laboratorium Anda telah selesai atau dibatalkan.
                </p>
            </div>
        </div>
    </div>

    {{-- Peringatan Transaksi Aktif (Informatif) --}}
    @if ($txSummary['has_active_transactions'])
        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3.5 text-xs text-amber-900">
            <svg width="18" height="18" class="mt-0.5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                <line x1="12" y1="9" x2="12" y2="13"/>
                <line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <div>
                <p class="font-bold">Anda masih memiliki {{ $txSummary['total_active_count'] }} transaksi / sewa lab yang sedang berjalan.</p>
                <p class="mt-0.5 text-[11px] text-amber-800">
                    Kode aktif: <span class="font-semibold tabular-nums">{{ implode(', ', array_slice($txSummary['active_order_codes'], 0, 5)) }}</span>.
                    Anda tetap dapat mencatat pengajuan, namun Admin RTPU hanya dapat menyetujui penghapusan setelah seluruh transaksi aktif selesai.
                </p>
            </div>
        </div>
    @endif

    {{-- Status Penolakan Terakhir (Jika Pernah Ditolak dan Tidak Ada Pending) --}}
    @if (! $pendingRequest && $latestRejectedRequest)
        <div class="rounded-xl border border-rose-200 bg-rose-50/80 p-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-300 bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">
                        <span class="h-1.5 w-1.5 rounded-full bg-rose-600"></span>
                        Pengajuan Sebelumnya Ditolak
                    </span>
                    <span class="tabular-nums text-[11px] text-rose-700">
                        Diproses {{ $latestRejectedRequest->processed_at?->translatedFormat('d M Y, H:i') ?? $latestRejectedRequest->updated_at?->translatedFormat('d M Y, H:i') }} WIB
                    </span>
                </div>
            </div>
            <div class="mt-2.5 rounded-lg border border-rose-200/80 bg-white px-3.5 py-2.5">
                <p class="text-[10.5px] font-bold tracking-wider text-rose-500 uppercase">Alasan Penolakan dari Admin RTPU</p>
                <p class="mt-1 text-xs font-medium text-slate-800">{{ $latestRejectedRequest->admin_notes ?: 'Tidak ada catatan tambahan.' }}</p>
            </div>
            <p class="mt-2 text-[11px] text-rose-700">
                Setelah kendala di atas diselesaikan, Anda diperbolehkan untuk mengajukan ulang permohonan penghapusan data pribadi melalui formulir di bawah ini.
            </p>
        </div>
    @endif

    {{-- STATE A: Sudah Memiliki Pengajuan Berstatus PENDING --}}
    @if ($pendingRequest)
        <section id="pdp-pending-card" class="rounded-xl border border-amber-200/90 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 border border-amber-200">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-extrabold text-slate-900">Pengajuan Penghapusan Data Sedang Diproses</h2>
                            <span id="pdp-status-badge-pending"
                                  class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 py-0.5 text-[11px] font-bold text-amber-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Menunggu Verifikasi Admin RTPU
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Diajukan pada <strong class="tabular-nums text-slate-700">{{ $pendingRequest->created_at?->translatedFormat('d M Y, H:i') }} WIB</strong> &bull; Nomor Tiket: <strong class="tabular-nums text-slate-700">#PDP-{{ str_pad((string) $pendingRequest->id, 4, '0', STR_PAD_LEFT) }}</strong>
                        </p>
                    </div>
                </div>

                <form method="POST"
                      action="{{ route($cancelRouteName, $pendingRequest) }}"
                      onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pengajuan penghapusan data pribadi ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            id="pdp-cancel-request-btn"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100 active:scale-95">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="m15 9-6 6"/>
                            <path d="m9 9 6 6"/>
                        </svg>
                        Batalkan Pengajuan
                    </button>
                </form>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 text-xs">
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3.5">
                    <p class="text-[10.5px] font-bold tracking-wider text-slate-400 uppercase">Alasan Pengajuan Anda</p>
                    <p class="mt-1.5 leading-relaxed font-medium text-slate-800">{{ $pendingRequest->reason }}</p>
                </div>
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3.5">
                    <p class="text-[10.5px] font-bold tracking-wider text-slate-400 uppercase">Tahapan Verifikasi Admin RTPU</p>
                    <ol class="mt-1.5 list-decimal space-y-1 pl-4 text-slate-600">
                        <li>Pemeriksaan transaksi produk &amp; reservasi fasilitas lab aktif.</li>
                        <li>Penghapusan berkas fisik dokumen legalitas KYC dari server.</li>
                        <li>Anonimisasi data pribadi &amp; penonaktifan akun secara permanen.</li>
                    </ol>
                </div>
            </div>
        </section>
    @else
        {{-- STATE B: Formulir Pengajuan Penghapusan Data Pribadi --}}
        <section id="pdp-request-section" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <div class="border-b border-slate-100 pb-3.5">
                <h2 class="text-sm font-extrabold text-slate-900">Ajukan Penghapusan Data Pribadi</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Lengkapi alasan penghapusan, centang persetujuan permanen, dan konfirmasikan kata sandi akun Anda saat ini.
                </p>
            </div>

            <form id="pdp-deletion-form" method="POST" action="{{ $storeRoute }}" class="mt-4 space-y-4 text-xs">
                @csrf

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="pdp_reason_category" class="mb-1.5 block font-bold text-slate-700">
                            Kategori Alasan (Opsional)
                        </label>
                        <select id="pdp_reason_category"
                                name="reason_category"
                                class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-800 outline-none focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15">
                            <option value="">-- Pilih kategori alasan penghapusan --</option>
                            <option value="Tidak lagi menggunakan layanan" @selected(old('reason_category') === 'Tidak lagi menggunakan layanan')>Tidak lagi menggunakan layanan PNJ Prime</option>
                            <option value="Hak penghapusan data UU PDP" @selected(old('reason_category') === 'Hak penghapusan data UU PDP')>Pelaksanaan hak penghapusan data pribadi (UU PDP)</option>
                            <option value="Kemitraan atau studi telah selesai" @selected(old('reason_category') === 'Kemitraan atau studi telah selesai')>Masa studi / kerja sama institusi telah selesai</option>
                            <option value="Perlindungan privasi dokumen KYC" @selected(old('reason_category') === 'Perlindungan privasi dokumen KYC')>Penarikan dokumen identitas / legalitas KYC</option>
                            <option value="Alasan lainnya" @selected(old('reason_category') === 'Alasan lainnya')>Alasan lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label for="pdp_current_password" class="mb-1.5 block font-bold text-slate-700">
                            Konfirmasi Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                        </label>
                        <input type="password"
                               id="pdp_current_password"
                               name="current_password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan kata sandi akun Anda saat ini"
                               class="h-10 w-full rounded-lg border {{ $errors->has('current_password') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 focus:border-[#00877A] focus:ring-[#00877A]/15' }} bg-white px-3 text-xs font-medium text-slate-800 outline-none focus:ring-2">
                        @error('current_password')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="pdp_reason" class="mb-1.5 block font-bold text-slate-700">
                        Detail Alasan Penghapusan Data Pribadi <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="pdp_reason"
                              name="reason"
                              rows="3"
                              required
                              minlength="10"
                              maxlength="1000"
                              placeholder="Jelaskan alasan Anda mengajukan penghapusan / anonimisasi data pribadi pada PNJ Prime (minimal 10 karakter)..."
                              class="w-full rounded-lg border {{ $errors->has('reason') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 focus:border-[#00877A] focus:ring-[#00877A]/15' }} bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:ring-2">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-rose-200/80 bg-rose-50/60 p-3.5">
                    <label for="pdp_confirm_permanent" class="flex cursor-pointer items-start gap-2.5">
                        <input type="checkbox"
                               id="pdp_confirm_permanent"
                               name="confirm_permanent"
                               value="1"
                               required
                               @checked(old('confirm_permanent'))
                               class="mt-0.5 h-4 w-4 rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                        <span class="leading-relaxed text-slate-700">
                            <strong class="text-rose-800">Persetujuan Permanen:</strong>
                            Saya memahami bahwa setelah disetujui oleh Admin RTPU, seluruh data pribadi dan dokumen legalitas saya akan dihapus/dianonimkan secara <strong>permanen</strong>, akun ini <strong>tidak dapat digunakan kembali untuk masuk (login)</strong>, dan catatan invoice/transaksi BLU tetap dipertahankan secara anonim untuk audit institusi.
                        </span>
                    </label>
                    @error('confirm_permanent')
                        <p class="mt-1.5 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3.5">
                    <p class="text-[11px] text-slate-500">
                        Akun pemohon: <strong class="text-slate-700">{{ $portalUser->email }}</strong>
                    </p>
                    <button type="submit"
                            id="pdp-submit-btn"
                            class="inline-flex items-center gap-2 rounded-lg bg-rose-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition-all hover:bg-rose-700 active:scale-95">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="M12 8v4"/>
                            <path d="M12 16h.01"/>
                        </svg>
                        Ajukan Penghapusan Data Pribadi
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- Riwayat Pengajuan Penghapusan Data Pengguna --}}
    @if ($requestHistory->isNotEmpty())
        <section class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <h3 class="text-sm font-extrabold text-slate-900">Riwayat Pengajuan Penghapusan Data Anda</h3>
            <p class="mt-0.5 text-[11px] text-slate-500">Catatan status pengajuan hak penghapusan data pribadi (UU PDP) pada akun ini.</p>

            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-[10.5px] font-bold tracking-wider text-slate-500 uppercase">
                            <th class="px-3 py-2.5">Tanggal Pengajuan</th>
                            <th class="px-3 py-2.5">Alasan</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5">Catatan Admin RTPU</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($requestHistory as $hist)
                            <tr>
                                <td class="px-3 py-2.5 whitespace-nowrap tabular-nums font-medium text-slate-700">
                                    {{ $hist->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                </td>
                                <td class="px-3 py-2.5 text-slate-700">{{ $hist->reason }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    @if ($hist->isPending())
                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10.5px] font-bold text-amber-800">Menunggu Verifikasi</span>
                                    @elseif ($hist->isApproved())
                                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-bold text-emerald-700">Disetujui</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[10.5px] font-bold text-rose-700">Ditolak</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-slate-600">
                                    {{ $hist->admin_notes ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
