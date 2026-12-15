@extends('admin-rtpu.layouts.app')

@section('title', 'Privasi Data (UU PDP)')

@section('content')
<div class="space-y-5">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-[20px] font-extrabold tracking-tight text-slate-900">Privasi Data &amp; Penghapusan Data Pribadi</h1>
                <span class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-sky-800">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    UU PDP No. 27/2022
                </span>
            </div>
            <p class="mt-0.5 text-[12.5px] text-slate-500">
                Verifikasi permohonan penghapusan/anonimisasi data pribadi dari Pembeli B2C &amp; Mitra Industri B2B tanpa merusak integritas invoice dan audit keuangan BLU.
            </p>
        </div>

        <div class="rounded-xl border border-sky-200/80 bg-sky-50/70 px-3.5 py-2 text-[11.5px] text-sky-900">
            <span class="font-bold">Kebijakan Retensi BLU:</span> Akun dianonimkan &amp; soft-delete (tanpa hard-delete baris <code class="font-mono font-semibold">users</code>).
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Total Pengajuan</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 tabular-nums text-2xl font-extrabold text-slate-900">{{ $kpis['total'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Seluruh tiket hak subjek data</p>
        </div>

        <div class="rounded-xl border border-amber-200/80 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold tracking-wider text-amber-600 uppercase">Menunggu Verifikasi</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 tabular-nums text-2xl font-extrabold text-amber-700">{{ $kpis['pending'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Perlu tinjauan Admin RTPU</p>
        </div>

        <div class="rounded-xl border border-emerald-200/80 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold tracking-wider text-emerald-600 uppercase">Disetujui &amp; Dianonimkan</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 tabular-nums text-2xl font-extrabold text-emerald-700">{{ $kpis['approved'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Dokumen KYC dihapus &amp; akun nonaktif</p>
        </div>

        <div class="rounded-xl border border-rose-200/80 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold tracking-wider text-rose-600 uppercase">Ditolak</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="15" y1="9" x2="9" y2="15"/>
                        <line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 tabular-nums text-2xl font-extrabold text-rose-700">{{ $kpis['rejected'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Dikembalikan dengan catatan admin</p>
        </div>
    </div>

    {{-- Filter Bar & Table Container --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 px-5 py-3.5">
            {{-- Filter Status Tabs --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $tabs = [
                        'semua' => ['label' => 'Semua', 'count' => $kpis['total']],
                        'pending' => ['label' => 'Menunggu', 'count' => $kpis['pending']],
                        'approved' => ['label' => 'Disetujui', 'count' => $kpis['approved']],
                        'rejected' => ['label' => 'Ditolak', 'count' => $kpis['rejected']],
                    ];
                @endphp
                @foreach ($tabs as $key => $tab)
                    <a href="{{ route('admin.rtpu.privasi-data', array_filter(['status' => $key === 'semua' ? null : $key, 'q' => $search !== '' ? $search : null])) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[12px] font-bold transition-all {{ $statusFilter === $key ? 'bg-[#00A88F] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 hover:text-slate-900' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="tabular-nums rounded-full px-1.5 py-0.2 text-[10.5px] {{ $statusFilter === $key ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Inline Search --}}
            <form method="GET" action="{{ route('admin.rtpu.privasi-data') }}" class="flex items-center gap-2">
                @if ($statusFilter !== 'semua')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <div class="relative">
                    <input type="text"
                           name="q"
                           value="{{ $search }}"
                           placeholder="Cari nama, email, perusahaan, alasan..."
                           class="h-8.5 w-64 rounded-lg border border-slate-200 bg-slate-50 pl-3 pr-8 text-[12px] text-slate-700 outline-none focus:border-[#00877A] focus:bg-white focus:ring-2 focus:ring-[#00877A]/15">
                </div>
                <button type="submit"
                        class="h-8.5 rounded-lg bg-slate-900 px-3 text-[12px] font-semibold text-white transition-colors hover:bg-slate-800">
                    Cari
                </button>
                @if ($search !== '')
                    <a href="{{ route('admin.rtpu.privasi-data', $statusFilter !== 'semua' ? ['status' => $statusFilter] : []) }}"
                       class="text-[12px] font-semibold text-slate-500 hover:text-slate-800">Reset</a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[12.5px]">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/90 text-[10.5px] font-bold tracking-wider text-slate-500 uppercase">
                        <th class="px-5 py-3">Pemohon &amp; Akun</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Alasan Pengajuan</th>
                        <th class="px-4 py-3">Status Transaksi Aktif</th>
                        <th class="px-4 py-3">Status Pengajuan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($requests as $item)
                        @php
                            $meta = $requestMeta[$item->id];
                            $tx = $meta['tx_summary'];
                            $usr = $item->user;
                            $displayName = $usr?->company_name
                                ? ($usr->company_name . ' (' . $usr->name . ')')
                                : ($usr?->name ?? 'Pengguna Terhapus #' . $item->user_id);
                            $displayEmail = $usr?->email ?? ('deleted_' . $item->user_id . '@anonymized.local');
                        @endphp
                        <tr class="hover:bg-slate-50/60 align-top">
                            {{-- Pemohon --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-start gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $meta['is_anonymized'] ? 'bg-slate-200 text-slate-600' : 'bg-[#00A88F]/10 text-[#00877A]' }} text-[11px] font-extrabold">
                                        #{{ $item->user_id }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900">{{ $displayName }}</p>
                                        <p class="text-[11.5px] text-slate-500 break-all">{{ $displayEmail }}</p>
                                        <p class="mt-0.5 tabular-nums text-[10.5px] text-slate-400">
                                            Tiket #PDP-{{ str_pad((string) $item->id, 4, '0', STR_PAD_LEFT) }} &bull; {{ $item->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- Role --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border {{ ($usr?->role === 'mitra') ? 'border-indigo-200 bg-indigo-50 text-indigo-700' : 'border-sky-200 bg-sky-50 text-sky-700' }} px-2 py-0.5 text-[11px] font-bold">
                                    {{ $meta['role_label'] }}
                                </span>
                                @if ($item->isPending() && $meta['doc_count'] > 0)
                                    <p class="mt-1 text-[10.5px] font-medium text-slate-500">
                                        {{ $meta['doc_count'] }} berkas KYC tersimpan
                                    </p>
                                @endif
                            </td>

                            {{-- Alasan --}}
                            <td class="px-4 py-3.5 max-w-xs">
                                <p class="text-[12px] leading-relaxed text-slate-700">{{ $item->reason }}</p>
                                @if (! $item->isPending() && $item->admin_notes)
                                    <div class="mt-2 rounded-lg border border-slate-200/80 bg-slate-50 px-2.5 py-1.5 text-[11px] text-slate-600">
                                        <span class="font-bold text-slate-700">Catatan Admin:</span> {{ $item->admin_notes }}
                                    </div>
                                @endif
                            </td>

                            {{-- Transaksi Aktif --}}
                            <td class="px-4 py-3.5">
                                @if ($tx['has_active_transactions'])
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                        {{ $tx['total_active_count'] }} Transaksi / Lab Aktif
                                    </span>
                                    <p class="mt-1 text-[10.5px] text-rose-600 leading-snug">
                                        Blokir persetujuan sampai selesai:
                                        <span class="font-semibold tabular-nums">{{ implode(', ', array_slice($tx['active_order_codes'], 0, 3)) }}</span>
                                    </p>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Tidak Ada Transaksi Aktif
                                    </span>
                                    <p class="mt-1 text-[10.5px] text-slate-500 tabular-nums">
                                        Riwayat selesai/batal: {{ $tx['completed_orders_count'] }} pesanan
                                    </p>
                                @endif
                            </td>

                            {{-- Status Pengajuan --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($item->isPending())
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu
                                    </span>
                                @elseif ($item->isApproved())
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Disetujui
                                    </span>
                                    <p class="mt-1 text-[10.5px] text-slate-500">
                                        {{ $item->processor?->name ?? 'Admin RTPU' }}<br>
                                        <span class="tabular-nums">{{ $item->processed_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                                    </p>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                        Ditolak
                                    </span>
                                    <p class="mt-1 text-[10.5px] text-slate-500">
                                        {{ $item->processor?->name ?? 'Admin RTPU' }}<br>
                                        <span class="tabular-nums">{{ $item->processed_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                                    </p>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($item->isPending())
                                    <div class="inline-flex flex-col items-end gap-1.5">
                                        <button type="button"
                                                onclick="openApproveModal(this)"
                                                data-action="{{ route('admin.rtpu.privasi-data.approve', $item) }}"
                                                data-ticket="#PDP-{{ str_pad((string) $item->id, 4, '0', STR_PAD_LEFT) }}"
                                                data-name="{{ $displayName }}"
                                                data-email="{{ $displayEmail }}"
                                                data-role="{{ $meta['role_label'] }}"
                                                data-user-id="{{ $item->user_id }}"
                                                data-doc-count="{{ $meta['doc_count'] }}"
                                                data-has-active="{{ $tx['has_active_transactions'] ? '1' : '0' }}"
                                                data-active-count="{{ $tx['total_active_count'] }}"
                                                data-active-codes="{{ implode(', ', array_slice($tx['active_order_codes'], 0, 5)) }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[11.5px] font-bold transition-all active:scale-95 {{ $tx['has_active_transactions'] ? 'border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-rose-600 text-white hover:bg-rose-700 shadow-xs' }}">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                                <polyline points="22 4 12 14.01 9 11.01"/>
                                            </svg>
                                            Setujui &amp; Hapus Data
                                        </button>

                                        <button type="button"
                                                onclick="openRejectModal(this)"
                                                data-action="{{ route('admin.rtpu.privasi-data.reject', $item) }}"
                                                data-ticket="#PDP-{{ str_pad((string) $item->id, 4, '0', STR_PAD_LEFT) }}"
                                                data-name="{{ $displayName }}"
                                                data-email="{{ $displayEmail }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11.5px] font-bold text-slate-700 transition-all hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 active:scale-95">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                <circle cx="12" cy="12" r="10"/>
                                                <path d="m15 9-6 6"/>
                                                <path d="m9 9 6 6"/>
                                            </svg>
                                            Tolak Pengajuan
                                        </button>
                                    </div>
                                @else
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500">
                                        Selesai Diproses
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                        <path d="m9 12 2 2 4-4"/>
                                    </svg>
                                </div>
                                <p class="mt-3 text-sm font-bold text-slate-700">Belum ada pengajuan penghapusan data pribadi</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Permohonan hak subjek data (UU PDP) dari Pembeli B2C maupun Mitra Industri B2B akan muncul di sini.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($requests->hasPages())
            <div class="border-t border-slate-200/80 px-5 py-3">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL 1: KONFIRMASI SETUJUI & HAPUS / ANONIMKAN DATA                  --}}
{{-- ===================================================================== --}}
<div id="pdpApproveModal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 p-4 backdrop-blur-[2px]"
     role="dialog" aria-modal="true" aria-labelledby="pdpApproveModalTitle">
    <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="h-1.5 bg-rose-600"></div>
        <form id="pdpApproveForm" method="POST" action="" class="p-5">
            @csrf
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="M12 8v4"/>
                            <path d="M12 16h.01"/>
                        </svg>
                    </span>
                    <div>
                        <h3 id="pdpApproveModalTitle" class="text-base font-extrabold text-slate-900">Setujui &amp; Hapus Data Pribadi</h3>
                        <p id="pdpApproveTicket" class="text-[11.5px] font-semibold text-slate-500">#PDP-0000</p>
                    </div>
                </div>
                <button type="button" onclick="closeApproveModal()"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Tutup">
                    &times;
                </button>
            </div>

            {{-- Info Pemohon --}}
            <div class="mt-4 rounded-xl border border-slate-200/80 bg-slate-50/80 p-3.5 text-xs space-y-1">
                <p><span class="text-slate-500">Pemohon:</span> <strong id="pdpApproveName" class="text-slate-900">-</strong></p>
                <p><span class="text-slate-500">Email:</span> <span id="pdpApproveEmail" class="font-medium text-slate-700">-</span></p>
                <p><span class="text-slate-500">Role:</span> <span id="pdpApproveRole" class="font-semibold text-slate-700">-</span></p>
            </div>

            {{-- Peringatan Blokir Transaksi Aktif --}}
            <div id="pdpApproveActiveWarning" class="mt-3.5 hidden rounded-xl border border-rose-300 bg-rose-50 p-3.5 text-xs text-rose-800">
                <p class="font-extrabold">Persetujuan Diblokir — Masih Ada Transaksi / Sewa Lab Aktif!</p>
                <p class="mt-1 leading-relaxed">
                    Pemohon masih memiliki <strong id="pdpApproveActiveCount">0</strong> pesanan/sewa lab berjalan
                    (<span id="pdpApproveActiveCodes" class="font-semibold tabular-nums"></span>).
                    Sesuai prosedur BLU, persetujuan penghapusan data tidak dapat dilakukan sebelum seluruh transaksi selesai atau dibatalkan.
                </p>
            </div>

            {{-- Rincian Tindakan Anonimisasi --}}
            <div id="pdpApproveChecklist" class="mt-3.5 space-y-2 rounded-xl border border-amber-200/80 bg-amber-50/60 p-3.5 text-[11.5px] text-slate-700">
                <p class="font-bold text-amber-900">Tindakan permanen yang akan dieksekusi sistem:</p>
                <ul class="list-disc space-y-1 pl-4">
                    <li>Menghapus berkas fisik dokumen KYC/legalitas (KTP, NPWP, NIB, Akta, foto profil) dari Storage (<strong id="pdpApproveDocCount">0</strong> berkas terdeteksi).</li>
                    <li>Menganonimkan identitas menjadi <code id="pdpApproveAnonPreview" class="rounded bg-white px-1 py-0.5 font-mono text-[11px] font-bold">Pengguna Terhapus #0</code> &amp; <code id="pdpApproveEmailPreview" class="rounded bg-white px-1 py-0.5 font-mono text-[11px] font-bold">deleted_0@anonymized.local</code>.</li>
                    <li>Menonaktifkan &amp; soft-delete akun sehingga pengguna tidak dapat login lagi, sambil menjaga keutuhan riwayat invoice BLU.</li>
                </ul>
            </div>

            {{-- Catatan Opsional Admin --}}
            <div id="pdpApproveNotesWrap" class="mt-3.5">
                <label for="pdp_approve_notes" class="mb-1 block text-xs font-bold text-slate-700">Catatan Verifikasi Admin RTPU (Opsional)</label>
                <textarea id="pdp_approve_notes"
                          name="admin_notes"
                          rows="2"
                          maxlength="1000"
                          placeholder="Tambahkan catatan audit verifikasi jika diperlukan..."
                          class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-[#00877A] focus:ring-2 focus:ring-[#00877A]/15"></textarea>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-3.5">
                <button type="button" onclick="closeApproveModal()"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                        id="pdpApproveSubmitBtn"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-xs transition-all hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Ya, Setujui &amp; Anonimkan Data
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL 2: TOLAK PENGAJUAN (ADMIN NOTES WAJIB DIISI)                    --}}
{{-- ===================================================================== --}}
<div id="pdpRejectModal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 p-4 backdrop-blur-[2px]"
     role="dialog" aria-modal="true" aria-labelledby="pdpRejectModalTitle">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="h-1.5 bg-slate-800"></div>
        <form id="pdpRejectForm" method="POST" action="" class="p-5">
            @csrf
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="pdpRejectModalTitle" class="text-base font-extrabold text-slate-900">Tolak Pengajuan Penghapusan Data</h3>
                    <p id="pdpRejectTicket" class="text-[11.5px] font-semibold text-slate-500">#PDP-0000</p>
                </div>
                <button type="button" onclick="closeRejectModal()"
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Tutup">
                    &times;
                </button>
            </div>

            <div class="mt-3.5 rounded-xl border border-slate-200/80 bg-slate-50/80 p-3 text-xs space-y-0.5">
                <p><span class="text-slate-500">Pemohon:</span> <strong id="pdpRejectName" class="text-slate-900">-</strong></p>
                <p><span class="text-slate-500">Email:</span> <span id="pdpRejectEmail" class="text-slate-700">-</span></p>
            </div>

            <div class="mt-3.5">
                <label for="pdp_reject_notes" class="mb-1 block text-xs font-bold text-slate-700">
                    Alasan Penolakan (Wajib Diisi) <span class="text-rose-500">*</span>
                </label>
                <textarea id="pdp_reject_notes"
                          name="admin_notes"
                          rows="3"
                          required
                          minlength="5"
                          maxlength="1000"
                          placeholder="Contoh: Anda masih memiliki reservasi laboratorium / tagihan BLU yang belum selesai. Silakan selesaikan transaksi terlebih dahulu sebelum mengajukan ulang."
                          class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-500/15"></textarea>
                <p class="mt-1 text-[11px] text-slate-500">Alasan ini akan ditampilkan langsung kepada pemohon pada halaman Privasi Data (UU PDP).</p>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-3.5">
                <button type="button" onclick="closeRejectModal()"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                        id="pdpRejectSubmitBtn"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-bold text-white shadow-xs transition-all hover:bg-slate-800">
                    Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openApproveModal(btn) {
        const modal = document.getElementById('pdpApproveModal');
        const form = document.getElementById('pdpApproveForm');
        const hasActive = btn.dataset.hasActive === '1';
        const userId = btn.dataset.userId || '0';

        form.action = btn.dataset.action || '';
        document.getElementById('pdpApproveTicket').textContent = btn.dataset.ticket || '';
        document.getElementById('pdpApproveName').textContent = btn.dataset.name || '-';
        document.getElementById('pdpApproveEmail').textContent = btn.dataset.email || '-';
        document.getElementById('pdpApproveRole').textContent = btn.dataset.role || '-';
        document.getElementById('pdpApproveDocCount').textContent = btn.dataset.docCount || '0';
        document.getElementById('pdpApproveAnonPreview').textContent = 'Pengguna Terhapus #' + userId;
        document.getElementById('pdpApproveEmailPreview').textContent = 'deleted_' + userId + '@anonymized.local';
        document.getElementById('pdp_approve_notes').value = '';

        const warningEl = document.getElementById('pdpApproveActiveWarning');
        const checklistEl = document.getElementById('pdpApproveChecklist');
        const notesWrap = document.getElementById('pdpApproveNotesWrap');
        const submitBtn = document.getElementById('pdpApproveSubmitBtn');

        if (hasActive) {
            document.getElementById('pdpApproveActiveCount').textContent = btn.dataset.activeCount || '1';
            document.getElementById('pdpApproveActiveCodes').textContent = btn.dataset.activeCodes || '-';
            warningEl.classList.remove('hidden');
            checklistEl.classList.add('hidden');
            notesWrap.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Diblokir (Ada Transaksi Aktif)';
        } else {
            warningEl.classList.add('hidden');
            checklistEl.classList.remove('hidden');
            notesWrap.classList.remove('hidden');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Ya, Setujui & Anonimkan Data';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeApproveModal() {
        const modal = document.getElementById('pdpApproveModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openRejectModal(btn) {
        const modal = document.getElementById('pdpRejectModal');
        const form = document.getElementById('pdpRejectForm');

        form.action = btn.dataset.action || '';
        document.getElementById('pdpRejectTicket').textContent = btn.dataset.ticket || '';
        document.getElementById('pdpRejectName').textContent = btn.dataset.name || '-';
        document.getElementById('pdpRejectEmail').textContent = btn.dataset.email || '-';
        document.getElementById('pdp_reject_notes').value = '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRejectModal() {
        const modal = document.getElementById('pdpRejectModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('pdpApproveModal')?.addEventListener('click', function (e) {
        if (e.target === this) closeApproveModal();
    });
    document.getElementById('pdpRejectModal')?.addEventListener('click', function (e) {
        if (e.target === this) closeRejectModal();
    });
</script>
@endpush
