@extends('admin-rtpu.layouts.app')

@section('title', 'Pengaturan Sistem & Hak Akses')

@section('content')
@php
    $adminInitials = collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', $portalUser->name)))
        ->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
@endphp

<div class="space-y-5">
    {{-- Breadcrumb & Header Halaman (Frame 10) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500 mb-1">
                <a href="{{ route('admin.rtpu.dashboard') }}" class="inline-flex items-center gap-1 hover:text-[#00877A]">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Beranda Dashboard</span>
                </a>
                <span class="text-slate-300">&rsaquo;</span>
                <span class="text-[#00877A]">Pengaturan Admin</span>
            </nav>
            <h1 class="text-[22px] font-extrabold text-slate-900 tracking-tight leading-snug">
                Pengaturan Sistem &amp; Hak Akses (RBAC)
            </h1>
            <p class="text-[13px] text-slate-500 mt-0.5">
                Kelola profil akun Admin RTPU, daftar pengguna internal, parameter resmi perpajakan BLU, dan status integrasi API.
            </p>
        </div>

        <div class="shrink-0">
            <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-sky-50 border border-sky-200/80 text-sky-700 text-[12px] font-bold">
                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Zona Akses Terproteksi BLU</span>
            </span>
        </div>
    </div>

    {{-- Grid Utama 2 Kolom (Kiri: Profil & Keamanan Akun | Kanan: Pengguna Sistem & Parameter BLU) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- KOLOM KIRI: Profil Admin RTPU & Ubah Kata Sandi --}}
        <div class="lg:col-span-4 space-y-4">
            {{-- Card Profil Admin RTPU --}}
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5">
                <div class="text-center pb-4 border-b border-slate-100">
                    <div class="relative w-20 h-20 mx-auto rounded-2xl bg-slate-900 text-white text-[24px] font-extrabold flex items-center justify-center shadow-sm">
                        <span>{{ $adminInitials ?: 'RT' }}</span>
                        <span class="absolute -bottom-1.5 -right-1.5 w-6 h-6 rounded-full bg-[#00A88F] border-2 border-white text-white flex items-center justify-center">
                            <svg width="12" height="12" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                    </div>
                    <h2 class="text-[16.5px] font-extrabold text-slate-900 mt-3.5">{{ $portalUser->name }}</h2>
                    <div class="mt-2 flex items-center justify-center gap-1.5 flex-wrap">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#F0FDFA] border border-[#99F6E4] text-[#00877A] text-[10.5px] font-bold">
                            <svg width="11" height="11" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span>Admin Kepala UPA-RTPU</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-bold">Aktif</span>
                    </div>
                </div>

                {{-- Form Edit Profil Nyata ke Tabel `users` & `user` --}}
                <form method="POST" action="{{ route('admin.rtpu.pengaturan.profil') }}" class="mt-4 space-y-3 text-[12px]">
                    @csrf
                    <div>
                        <label for="profileName" class="block text-[11px] font-bold text-slate-600 mb-1">Nama Lengkap</label>
                        <input id="profileName" name="name" type="text" required value="{{ old('name', $portalUser->name) }}"
                               class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="profileEmail" class="text-[11px] font-bold text-slate-600">Alamat Email Kampus</label>
                            <button type="button" onclick="copyTextField('profileEmail', this)" class="text-[10.5px] font-bold text-[#00877A] hover:underline">Salin</button>
                        </div>
                        <input id="profileEmail" name="email" type="email" required value="{{ old('email', $portalUser->email) }}"
                               class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="profileNip" class="text-[11px] font-bold text-slate-600">NIP Pegawai</label>
                            <button type="button" onclick="copyTextField('profileNip', this)" class="text-[10.5px] font-bold text-[#00877A] hover:underline">Salin</button>
                        </div>
                        <input id="profileNip" name="nim_nip" type="text" value="{{ old('nim_nip', $portalUser->nim_nip) }}"
                               placeholder="18 digit NIP Pegawai"
                               class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[12px] font-bold text-slate-800 tracking-tight tabular-nums focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                    </div>

                    <div>
                        <label for="profilePhone" class="block text-[11px] font-bold text-slate-600 mb-1">No. HP / WhatsApp</label>
                        <input id="profilePhone" name="phone" type="text" value="{{ old('phone', $portalUser->phone) }}"
                               placeholder="08xxxxxxxxxx"
                               class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[12px] font-semibold text-slate-800 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A] focus:bg-white">
                    </div>

                    <div>
                        <label for="profileUnit" class="block text-[11px] font-bold text-slate-600 mb-1">Unit Kerja</label>
                        <input id="profileUnit" name="prodi_unit" type="text" value="{{ old('prodi_unit', $portalUser->prodi_unit) }}"
                               class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:border-[#00877A] focus:bg-white">
                    </div>

                    <button type="submit"
                            class="w-full py-2 px-4 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-[0.98]">
                        Simpan Perubahan Profil
                    </button>
                </form>

                {{-- Tombol Buka Modal Ubah Kata Sandi --}}
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <button type="button" onclick="openChangePasswordModal()"
                            class="w-full inline-flex items-center justify-center gap-2 py-2 px-4 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-bold transition-all active:scale-[0.98]">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                        <span>Ubah Kata Sandi</span>
                    </button>
                </div>

                {{-- Kotak Info Sesi Aktif Terverifikasi --}}
                <div class="mt-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-2.5 text-[11px] text-slate-600 leading-relaxed">
                    <svg width="16" height="16" class="w-4 h-4 text-[#00877A] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    <div>
                        <p class="font-extrabold text-slate-800">Sesi Aktif Terverifikasi</p>
                        <p class="mt-0.5">Terakhir diverifikasi melalui SSO Politeknik Negeri Jakarta &bull; Protokol sesi terenkripsi.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: Daftar Pengguna Internal (RBAC) + Konfigurasi Parameter BLU --}}
        <div class="lg:col-span-8 space-y-5">
            {{-- Card 1: Daftar Pengguna Sistem (Staf & Pimpinan) --}}
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-[15.5px] font-extrabold text-slate-900">Daftar Pengguna Sistem (Staf &amp; Pimpinan)</h2>
                            <span class="px-2 py-0.5 rounded-full bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] text-[10.5px] font-bold tabular-nums">
                                {{ $totalInternalUsers }} Akun Aktif
                            </span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">Kontrol hak akses dan otorisasi modul per pengguna internal PNJ Prime.</p>
                    </div>

                    <button type="button" onclick="openCreateStaffModal()"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95 shrink-0">
                        <svg width="15" height="15" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                        <span>+ Tambah Pengguna</span>
                    </button>
                </div>

                {{-- Filter Search & Peran --}}
                <form method="GET" action="{{ route('admin.rtpu.pengaturan') }}" class="px-5 py-3 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center gap-2 text-[12px]">
                    <div class="relative flex-1 min-w-[190px]">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input id="localSearchInput" type="text" name="q" value="{{ $search }}" autocomplete="off"
                               placeholder="Cari nama pegawai, email, atau NIP..."
                               class="w-full pl-8 pr-3 py-1.5 text-[12px] bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                    </div>

                    <select name="role" onchange="this.form.submit()"
                            class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold focus:outline-none focus:border-[#00877A]">
                        <option value="semua" {{ $roleFilter === 'semua' ? 'selected' : '' }}>Semua Peran (Role)</option>
                        <option value="admin_rtpu" {{ $roleFilter === 'admin_rtpu' ? 'selected' : '' }}>Admin RTPU</option>
                        <option value="admin_p3m" {{ $roleFilter === 'admin_p3m' ? 'selected' : '' }}>Tim Kurasi P3M</option>
                        <option value="pimpinan_rtpu" {{ $roleFilter === 'pimpinan_rtpu' ? 'selected' : '' }}>Pimpinan BLU / RTPU</option>
                        <option value="direktur" {{ $roleFilter === 'direktur' ? 'selected' : '' }}>Direktur PNJ</option>
                    </select>

                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[12px] font-semibold active:scale-95">Filter</button>
                    @if ($roleFilter !== 'semua' || $search !== '')
                        <a href="{{ route('admin.rtpu.pengaturan') }}" class="px-2 py-1.5 text-rose-600 font-semibold hover:underline">Reset</a>
                    @endif
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-[12px] border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/70 text-[10.5px] font-bold uppercase tracking-wider text-slate-400">
                                <th class="w-[40%] px-5 py-3 text-left">NAMA PEGAWAI</th>
                                <th class="w-[24%] px-3 py-3 text-left">PERAN (ROLE)</th>
                                <th class="w-[20%] px-3 py-3 text-center">STATUS AKSES</th>
                                <th class="w-[16%] px-5 py-3 text-right">PEMBARUAN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($staffUsers as $staff)
                                @php
                                    $stInit = collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', $staff->name)))
                                        ->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
                                    $roleMeta = match ($staff->role) {
                                        'admin_rtpu' => ['Admin RTPU (Akses Penuh)', 'bg-[#F0FDFA] text-[#00877A] border-[#99F6E4]'],
                                        'admin_p3m' => ['Tim Kurasi P3M', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                                        'pimpinan_rtpu' => ['Pimpinan BLU', 'bg-sky-50 text-sky-700 border-sky-200'],
                                        'direktur' => ['Direktur PNJ', 'bg-purple-50 text-purple-700 border-purple-200'],
                                        default => [$staff->role, 'bg-slate-100 text-slate-700 border-slate-200'],
                                    };
                                    $legacyStatus = $legacyStatusByEmail[strtolower($staff->email)] ?? 'aktif';
                                    $isAktif = $legacyStatus === 'aktif';
                                    $isSelf = $staff->id === $portalUser->id;
                                    $searchBlob = strtolower($staff->name . ' ' . $staff->email . ' ' . ($staff->nim_nip ?? '') . ' ' . $roleMeta[0]);
                                @endphp
                                <tr data-searchable="true" data-search-text="{{ $searchBlob }}" class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-5 py-3 align-middle">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-9 h-9 rounded-full {{ $isAktif ? 'bg-[#F0FDFA] text-[#00877A] border-[#CCFBF1]' : 'bg-slate-100 text-slate-500 border-slate-200' }} border font-extrabold text-[11.5px] flex items-center justify-center shrink-0">
                                                {{ $stInit ?: 'ST' }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-bold text-slate-900 truncate">
                                                    {{ $staff->name }}
                                                    @if ($isSelf)
                                                        <span class="ml-1 text-[10px] font-bold text-[#00877A]">(Anda)</span>
                                                    @endif
                                                </p>
                                                <p class="text-[11px] font-mono text-slate-400 tabular-nums truncate">NIP: {{ $staff->nim_nip ?: '-' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 align-middle">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[10.5px] font-bold {{ $roleMeta[1] }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                                            <span>{{ $roleMeta[0] }}</span>
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 align-middle text-center">
                                        @if ($isSelf)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Aktif (Sesi Ini)</span>
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('admin.rtpu.pengaturan.users.toggle-status', $staff) }}" class="inline-flex items-center gap-2">
                                                @csrf
                                                <button type="submit" title="{{ $isAktif ? 'Nonaktifkan sementara' : 'Aktifkan kembali' }}"
                                                        class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 {{ $isAktif ? 'bg-[#00877A]' : 'bg-slate-300' }}">
                                                    <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 {{ $isAktif ? 'translate-x-4' : 'translate-x-0' }}"></span>
                                                </button>
                                                <span class="text-[11px] font-bold {{ $isAktif ? 'text-[#00877A]' : 'text-slate-400' }}">{{ $isAktif ? 'Aktif' : 'Nonaktif' }}</span>
                                            </form>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 align-middle text-right text-[11px] text-slate-500 tabular-nums">
                                        {{ optional($staff->updated_at)->translatedFormat('d M Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-500">Tidak ada pengguna internal yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Card 2: Konfigurasi Parameter Operasional & Perpajakan BLU (pengaturan_sistem) --}}
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
                    <div>
                        <h2 class="text-[15px] font-extrabold text-slate-900">Parameter Resmi Perpajakan &amp; Kas BLU PNJ</h2>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">Acuan tarif pajak invoice komersial, rekening penerimaan VA Mandiri BLU, dan skema 100% Lunas.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#F0FDFA] border border-[#99F6E4] text-[#00877A] text-[10.5px] font-extrabold shrink-0">
                        Skema: 100% Lunas
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.rtpu.pengaturan.blu') }}" class="mt-4 space-y-3.5 text-[12px]">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 tabular-nums">
                        <div>
                            <label for="bluPpnRate" class="block text-[11px] font-bold text-slate-700 mb-1">Tarif PPN Standar (%)</label>
                            <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden focus-within:border-[#00877A] focus-within:bg-white">
                                <input id="bluPpnRate" name="ppn_rate" type="number" step="0.5" min="0" max="25" required
                                       value="{{ old('ppn_rate', $bluConfig['ppn_rate']) }}"
                                       class="w-full px-3 py-2 bg-transparent font-extrabold text-slate-900 focus:outline-none">
                                <span class="px-3 py-2 text-slate-400 font-bold border-l border-slate-200">%</span>
                            </div>
                        </div>
                        <div>
                            <label for="bluPph23Rate" class="block text-[11px] font-bold text-slate-700 mb-1">Tarif PPh 23 Jasa B2B (%)</label>
                            <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden focus-within:border-[#00877A] focus-within:bg-white">
                                <input id="bluPph23Rate" name="pph23_rate" type="number" step="0.5" min="0" max="15" required
                                       value="{{ old('pph23_rate', $bluConfig['pph23_rate']) }}"
                                       class="w-full px-3 py-2 bg-transparent font-extrabold text-slate-900 focus:outline-none">
                                <span class="px-3 py-2 text-slate-400 font-bold border-l border-slate-200">%</span>
                            </div>
                        </div>
                        <div>
                            <label for="bluEmeterai" class="block text-[11px] font-bold text-slate-700 mb-1">Bea e-Meterai B2B (Rp)</label>
                            <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden focus-within:border-[#00877A] focus-within:bg-white">
                                <span class="px-2.5 py-2 text-slate-400 font-bold border-r border-slate-200">Rp</span>
                                <input id="bluEmeterai" name="emeterai_fee" type="number" step="1000" min="0" max="100000" required
                                       value="{{ old('emeterai_fee', (int) $bluConfig['emeterai_fee']) }}"
                                       class="w-full px-3 py-2 bg-transparent font-extrabold text-slate-900 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="bluVaAccount" class="block text-[11px] font-bold text-slate-700 mb-1">Rekening Penerimaan VA Mandiri BLU</label>
                            <input id="bluVaAccount" name="va_mandiri_account" type="text" required
                                   value="{{ old('va_mandiri_account', $bluConfig['va_mandiri_account']) }}"
                                   class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[11.5px] font-bold text-slate-800 focus:outline-none focus:border-[#00877A] focus:bg-white">
                        </div>
                        <div>
                            <label for="bluPaymentScheme" class="block text-[11px] font-bold text-slate-700 mb-1">Kebijakan Skema Pembayaran</label>
                            <div class="relative flex items-center">
                                <input id="bluPaymentScheme" type="text" readonly tabindex="-1"
                                       value="{{ $bluConfig['payment_scheme'] }}"
                                       class="w-full pl-3 pr-9 py-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 font-bold cursor-not-allowed select-none focus:outline-none">
                                <span title="Terkunci sesuai kebijakan BLU PNJ (100% Lunas)" class="absolute right-3 text-slate-400 pointer-events-none">
                                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-slate-100">
                        <p class="text-[11px] text-slate-400 tabular-nums">
                            @if ($bluConfig['updated_at'])
                                Terakhir disinkronkan ke <code>pengaturan_sistem</code>: <strong class="text-slate-600">{{ $bluConfig['updated_at'] }}</strong>
                            @else
                                Tersinkronisasi dengan parameter standar operasional BLU PNJ.
                            @endif
                        </p>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                            Simpan Parameter BLU
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Bagian Bawah Full-Width: Status Integrasi Pihak Ketiga (API) (Persis Lampiran 10) --}}
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] p-5">
        <div class="flex items-center gap-2">
            <svg width="18" height="18" class="w-[18px] h-[18px] text-[#00877A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            <h2 class="text-[15.5px] font-extrabold text-slate-900">Status Integrasi Pihak Ketiga (API)</h2>
        </div>
        <p class="text-[12px] text-slate-500 mt-0.5">Sinkronisasi otomatis dengan infrastruktur autentikasi kampus dan payment gateway perbankan BLU.</p>

        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Kartu API 1: SSO UPT TIK PNJ --}}
            <div class="rounded-xl border border-slate-200/90 p-4 flex flex-col justify-between gap-3 bg-slate-50/40">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                            <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                        </div>
                        <div>
                            <h3 class="text-[13.5px] font-extrabold text-slate-900">API Single Sign-On (SSO) UPT TIK PNJ</h3>
                            <p class="text-[11.5px] text-slate-500 mt-1 tabular-nums">
                                Protokol: <strong class="text-slate-700">OAuth2 / SAML2</strong> &bull; Ping: <strong class="text-[#00877A]">24ms</strong>
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-bold whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Terhubung (Sync Normal)</span>
                    </span>
                </div>
                <div class="pt-2.5 border-t border-slate-200/70 flex items-center justify-between text-[11px] text-slate-500">
                    <span>Terakhir disinkronkan: 1 menit yang lalu</span>
                    <span class="font-bold text-[#00877A]">Endpoint OAuth2 Aktif</span>
                </div>
            </div>

            {{-- Kartu API 2: Payment Gateway Mandiri Kas BLU --}}
            <div class="rounded-xl border border-slate-200/90 p-4 flex flex-col justify-between gap-3 bg-slate-50/40">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-sky-50 border border-sky-200/70 text-sky-700 flex items-center justify-center shrink-0">
                            <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M3 10h18"/><path d="M5 6l7-3 7 3"/><path d="M4 10v11"/><path d="M20 10v11"/><path d="M8 14v3"/><path d="M12 14v3"/><path d="M16 14v3"/></svg>
                        </div>
                        <div>
                            <h3 class="text-[13.5px] font-extrabold text-slate-900">API Payment Gateway Mandiri Kas BLU</h3>
                            <p class="text-[11.5px] text-slate-500 mt-1">
                                Endpoint: <strong class="text-slate-700">Production v2</strong> &bull; Webhook: <strong class="text-[#00877A]">Active</strong>
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-bold whitespace-nowrap">
                        <svg width="11" height="11" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Terhubung (Webhook Aktif)</span>
                    </span>
                </div>
                <div class="pt-2.5 border-t border-slate-200/70 flex items-center justify-between text-[11px] text-slate-500">
                    <span>Logs transaksi: 100% tersinkron (100% Lunas)</span>
                    <span class="font-bold text-[#00877A]">VA Mandiri &amp; QRIS Aktif</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Tambah Pengguna Internal (Staf & Pimpinan) --}}
<div id="modalCreateStaffUser" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[500px] max-h-[92vh] overflow-y-auto p-5">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
            <div class="flex items-start gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0 mt-0.5">
                    <svg width="17" height="17" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="8.5" cy="7" r="4"></circle>
                        <line x1="20" y1="8" x2="20" y2="14"></line>
                        <line x1="23" y1="11" x2="17" y2="11"></line>
                    </svg>
                </div>
                <div>
                    <h3 class="text-[15.5px] font-extrabold text-slate-900">Tambah Pengguna Internal</h3>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Daftarkan akun staf atau pimpinan internal Politeknik Negeri Jakarta ke PNJ Prime.</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('modalCreateStaffUser')" aria-label="Tutup modal tambah pengguna"
                    class="p-1 text-slate-400 hover:text-slate-700">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.rtpu.pengaturan.users.store') }}" class="mt-4 space-y-3 text-[12px]">
            @csrf
            <input type="hidden" name="_form_context" value="create_staff">

            <div>
                <label for="newStaffName" class="block text-[11.5px] font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input id="newStaffName" name="name" type="text" required maxlength="150"
                       value="{{ old('_form_context') === 'create_staff' ? old('name') : '' }}"
                       placeholder="Contoh: Siska Kumala, S.E."
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>

            <div>
                <label for="newStaffEmail" class="block text-[11.5px] font-bold text-slate-700 mb-1">Email Institusi (@pnj.ac.id) <span class="text-rose-500">*</span></label>
                <input id="newStaffEmail" name="email" type="email" required maxlength="150"
                       value="{{ old('_form_context') === 'create_staff' ? old('email') : '' }}"
                       placeholder="nama.pegawai@pnj.ac.id"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="newStaffNip" class="block text-[11.5px] font-bold text-slate-700 mb-1">NIP Pegawai (18 Digit, Opsional)</label>
                    <input id="newStaffNip" name="nim_nip" type="text" maxlength="18" pattern="[0-9]{18}"
                           value="{{ old('_form_context') === 'create_staff' ? old('nim_nip') : '' }}"
                           placeholder="198509202010121003"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11.5px] tabular-nums text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                </div>

                <div>
                    <label for="newStaffPhone" class="block text-[11.5px] font-bold text-slate-700 mb-1">No. HP / WhatsApp <span class="text-rose-500">*</span></label>
                    <input id="newStaffPhone" name="phone" type="text" required maxlength="20"
                           value="{{ old('_form_context') === 'create_staff' ? old('phone') : '' }}"
                           placeholder="0812xxxxxxxx"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11.5px] tabular-nums text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="newStaffRole" class="block text-[11.5px] font-bold text-slate-700 mb-1">Peran / Role Internal <span class="text-rose-500">*</span></label>
                    <select id="newStaffRole" name="role" required
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                        <option value="">-- Pilih Peran --</option>
                        <option value="admin_rtpu" {{ old('_form_context') === 'create_staff' && old('role') === 'admin_rtpu' ? 'selected' : '' }}>Admin RTPU (Akses Penuh)</option>
                        <option value="admin_p3m" {{ old('_form_context') === 'create_staff' && old('role') === 'admin_p3m' ? 'selected' : '' }}>Tim Kurasi P3M</option>
                        <option value="pimpinan_rtpu" {{ old('_form_context') === 'create_staff' && old('role') === 'pimpinan_rtpu' ? 'selected' : '' }}>Pimpinan BLU / RTPU</option>
                        <option value="direktur" {{ old('_form_context') === 'create_staff' && old('role') === 'direktur' ? 'selected' : '' }}>Direktur PNJ</option>
                    </select>
                </div>

                <div>
                    <label for="newStaffUnit" class="block text-[11.5px] font-bold text-slate-700 mb-1">Unit Kerja (Opsional)</label>
                    <input id="newStaffUnit" name="prodi_unit" type="text" maxlength="120"
                           value="{{ old('_form_context') === 'create_staff' ? old('prodi_unit') : '' }}"
                           placeholder="Contoh: UPA-RTPU PNJ"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="newStaffPassword" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kata Sandi Awal (Min. 8) <span class="text-rose-500">*</span></label>
                    <input id="newStaffPassword" name="password" type="password" required minlength="8" autocomplete="new-password"
                           placeholder="Minimal 8 karakter"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                </div>

                <div>
                    <label for="newStaffPasswordConfirm" class="block text-[11.5px] font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                    <input id="newStaffPasswordConfirm" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                           placeholder="Ulangi kata sandi"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                </div>
            </div>

            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalCreateStaffUser')"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95">
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Ubah Kata Sandi Admin RTPU --}}
<div id="modalChangePassword" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[440px] p-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-[15.5px] font-extrabold text-slate-900">Ubah Kata Sandi Akun Admin</h3>
            <button type="button" onclick="closeModal('modalChangePassword')" class="p-1 text-slate-400 hover:text-slate-700">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.rtpu.pengaturan.password') }}" class="mt-4 space-y-3.5 text-[12.5px]">
            @csrf
            <div>
                <label for="currentPasswordInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kata Sandi Saat Ini <span class="text-rose-500">*</span></label>
                <input id="currentPasswordInput" name="current_password" type="password" required autocomplete="current-password"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>
            <div>
                <label for="newPasswordInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kata Sandi Baru (Min. 8 Karakter) <span class="text-rose-500">*</span></label>
                <input id="newPasswordInput" name="password" type="password" required minlength="8" autocomplete="new-password"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>
            <div>
                <label for="confirmPasswordInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span></label>
                <input id="confirmPasswordInput" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalChangePassword')" class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm">Simpan Kata Sandi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openCreateStaffModal() {
        document.getElementById('modalCreateStaffUser').classList.remove('hidden');
    }

    function openChangePasswordModal() {
        document.getElementById('modalChangePassword').classList.remove('hidden');
    }

    function copyTextField(inputId, btn) {
        const el = document.getElementById(inputId);
        if (!el) return;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(el.value).then(function () {
                const orig = btn.textContent;
                btn.textContent = 'Disalin!';
                setTimeout(function () { btn.textContent = orig; }, 1400);
            });
        }
    }

    @if ($errors->any() && old('_form_context') === 'create_staff')
        document.addEventListener('DOMContentLoaded', function () {
            openCreateStaffModal();
        });
    @endif
</script>
@endpush
