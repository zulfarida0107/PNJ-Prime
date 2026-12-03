@extends('pimpinan.layouts.rtpu')

@section('title', 'Approval Pre-Order & Kemitraan B2B')

@section('content')
<div class="space-y-4">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-extrabold text-slate-900 tracking-tight">Approval Pre-Order &amp; Kemitraan B2B</h1>
            <p class="text-[12px] text-slate-500">
                Persetujuan tingkat pimpinan atas kontrak Pre-Order dan kemitraan B2B yang telah lolos pemeriksaan awal Admin RTPU.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-[11.5px] tabular-nums">
            <span class="text-slate-500">Total Portofolio B2B:</span>
            <strong class="text-[#00877A]">Rp {{ number_format($totalB2bContractValue, 0, ',', '.') }}</strong>
        </div>
    </div>

    {{-- Strip KPI B2B --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 tabular-nums">
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Perlu Approval</p>
            <p class="mt-1 text-[22px] font-extrabold text-rose-600 leading-none">{{ $tabCounts['pending'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Disetujui (Izin Invoice)</p>
            <p class="mt-1 text-[22px] font-extrabold text-[#00877A] leading-none">{{ $tabCounts['approved'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Ditolak / Revisi</p>
            <p class="mt-1 text-[22px] font-extrabold text-slate-700 leading-none">{{ $tabCounts['rejected'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Nilai Antrean Approval</p>
            <p class="mt-1 text-[17px] font-extrabold text-slate-900 leading-tight">Rp {{ number_format($pendingB2bValue, 0, ',', '.') }}</p>
        </div>
    </section>

    {{-- Tabel Pengajuan B2B --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1 -mb-px text-[12.5px]">
                @php
                    $tabs = [
                        'pending' => ['label' => 'Perlu Approval', 'count' => $tabCounts['pending']],
                        'approved' => ['label' => 'Disetujui', 'count' => $tabCounts['approved']],
                        'rejected' => ['label' => 'Ditolak / Revisi', 'count' => $tabCounts['rejected']],
                    ];
                @endphp
                @foreach ($tabs as $key => $info)
                    <a href="{{ route('pimpinan.approval-b2b', array_filter(['tab' => $key, 'q' => $search])) }}"
                       class="px-3.5 py-2.5 border-b-2 font-bold transition-colors flex items-center gap-1.5 {{ $activeTab === $key ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        <span>{{ $info['label'] }}</span>
                        <span class="tabular-nums px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === $key ? 'bg-[#E6F7F5] text-[#00877A]' : 'bg-slate-100 text-slate-600' }}">
                            {{ $info['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>
            <span class="text-[11px] text-slate-500 pb-2">Skema Penagihan BLU: <strong>100% Lunas + PPN 11% + e-Meterai</strong></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[12px]">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="text-left px-4 py-2.5">Kode &amp; Entitas Mitra</th>
                        <th class="text-left px-3 py-2.5">Produk / Kustomisasi &amp; Qty</th>
                        <th class="text-right px-3 py-2.5">DPP &amp; Pajak</th>
                        <th class="text-right px-3 py-2.5">Nilai Kontrak BLU</th>
                        <th class="text-center px-3 py-2.5">Status</th>
                        <th class="text-right px-4 py-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    @forelse ($orders as $ord)
                        @php
                            $pl = $orderPayloads[$ord->id];
                            $fin = $pl['financials'];
                            $firstItem = $pl['items'][0] ?? null;
                        @endphp
                        <tr data-searchable="true" data-search-text="{{ $pl['order_code'] }} {{ $pl['company_name'] }} {{ $firstItem['name'] ?? '' }}"
                            class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono text-[10.5px] font-bold text-[#00877A]">{{ $pl['order_code'] }}</span>
                                    <span class="px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-700 text-[9.5px] font-bold uppercase">KYC {{ $pl['kyc_status'] }}</span>
                                </div>
                                <p class="font-bold text-slate-900 mt-0.5">{{ $pl['company_name'] }}</p>
                                <p class="text-[10.5px] text-slate-500">PIC: {{ $pl['pic_name'] }} &bull; NPWP: {{ $pl['npwp'] }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-bold text-slate-800">{{ $firstItem['name'] ?? '-' }}</p>
                                <p class="text-[10.5px] text-slate-500">
                                    Qty: <strong>{{ $pl['total_qty'] }}</strong> &bull; {{ $pl['order_type_label'] }} &bull; Est. {{ $pl['estimasi_hari'] }} hari
                                </p>
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <p class="font-semibold text-slate-700">DPP: Rp {{ number_format($fin['dpp_net'], 0, ',', '.') }}</p>
                                <p class="text-[10px] text-slate-500">PPN 11%: Rp {{ number_format($fin['ppn_amount'], 0, ',', '.') }} &bull; e-Meterai: Rp {{ number_format($fin['emeterai_amount'], 0, ',', '.') }}</p>
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <p class="font-extrabold text-slate-900 text-[13px]">Rp {{ number_format($fin['grand_total'], 0, ',', '.') }}</p>
                                <p class="text-[10px] font-mono text-slate-400">{{ $pl['invoice_number'] }}</p>
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                @if ($pl['approval_state'] === 'approved')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                        Disetujui
                                    </span>
                                @elseif ($pl['approval_state'] === 'rejected')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">
                                        Revisi / Ditolak
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">
                                        Perlu Approval
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" onclick="openB2bApprovalModal({{ $ord->id }})"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg {{ $pl['approval_state'] === 'pending' ? 'bg-[#00877A] hover:bg-[#006E63] text-white shadow-xs' : 'border border-slate-200 bg-white hover:bg-slate-50 text-slate-700' }} text-[11.5px] font-bold transition-colors">
                                    <span>{{ $pl['approval_state'] === 'pending' ? 'Tinjau & Putuskan' : 'Detail Kontrak' }}</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <p class="text-[13px] font-bold text-slate-700">Tidak Ada Pengajuan B2B pada Tab Ini</p>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">Pengajuan Pre-Order dan Kemitraan B2B dari Mitra Industri akan tampil di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('modals')
    @include('pimpinan.partials.modal-approval-b2b')
@endpush

@push('scripts')
<script>
    window.PIMPINAN_B2B_PAYLOADS = @json($orderPayloads);
</script>
@endpush
