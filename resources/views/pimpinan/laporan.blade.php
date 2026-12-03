@extends('pimpinan.layouts.rtpu')

@section('title', 'Laporan Pendapatan BLU')

@section('content')
@php
    $kpis = $analytics['kpis'];
    $exportParams = array_filter([
        'period' => $period,
        'source' => $source,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'q' => $search,
    ]);
@endphp

<div class="space-y-4">
    {{-- Header & Aksi Ekspor --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-extrabold text-slate-900 tracking-tight">Laporan Pendapatan BLU UPA-RTPU</h1>
            <p class="text-[12px] text-slate-500">
                Rekapitulasi realisasi penerimaan PNBP, perpajakan BLU (PPN 11%, PPh 23, e-Meterai), dan sumber komersialisasi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pimpinan.laporan.export-csv', $exportParams) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-bold shadow-xs transition-colors">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="8" y1="13" x2="16" y2="13"></line>
                    <line x1="8" y1="17" x2="16" y2="17"></line>
                </svg>
                <span>Ekspor Excel/CSV</span>
            </a>
            <a href="{{ route('pimpinan.laporan.print', $exportParams) }}" target="_blank"
               class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-colors">
                <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                <span>Cetak Laporan PDF (A4)</span>
            </a>
        </div>
    </div>

    {{-- Baris Filter Periode & Sumber Pendapatan --}}
    <form method="GET" action="{{ route('pimpinan.laporan') }}"
          class="rounded-xl border border-slate-200/90 bg-white p-3.5 flex flex-wrap items-end gap-3">
        <div>
            <label for="filterPeriod" class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 mb-1">Periode</label>
            <select id="filterPeriod" name="period"
                    class="h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-[12px] font-semibold text-slate-800 focus:bg-white focus:border-[#00877A] focus:outline-none">
                <option value="semua" {{ $period === 'semua' ? 'selected' : '' }}>Seluruh Periode</option>
                <option value="2026" {{ $period === '2026' ? 'selected' : '' }}>Tahun Kalender 2026</option>
                <option value="semester_1" {{ $period === 'semester_1' ? 'selected' : '' }}>Semester I (Jan–Jun)</option>
                <option value="semester_2" {{ $period === 'semester_2' ? 'selected' : '' }}>Semester II (Jul–Des)</option>
            </select>
        </div>

        <div>
            <label for="filterSource" class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sumber Pendapatan</label>
            <select id="filterSource" name="source"
                    class="h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-[12px] font-semibold text-slate-800 focus:bg-white focus:border-[#00877A] focus:outline-none">
                <option value="semua" {{ $source === 'semua' ? 'selected' : '' }}>Semua</option>
                <option value="barang" {{ $source === 'barang' ? 'selected' : '' }}>Produk Barang</option>
                <option value="pre_order" {{ $source === 'pre_order' ? 'selected' : '' }}>Pre-Order</option>
                <option value="lab" {{ $source === 'lab' ? 'selected' : '' }}>Sewa Lab &amp; Fasilitas</option>
            </select>
        </div>

        <div>
            <label for="filterStartDate" class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 mb-1">Dari Tanggal</label>
            <input type="date" id="filterStartDate" name="start_date" value="{{ $startDate }}"
                   class="h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-[12px] text-slate-800 tabular-nums focus:bg-white focus:border-[#00877A] focus:outline-none">
        </div>

        <div>
            <label for="filterEndDate" class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sampai Tanggal</label>
            <input type="date" id="filterEndDate" name="end_date" value="{{ $endDate }}"
                   class="h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-[12px] text-slate-800 tabular-nums focus:bg-white focus:border-[#00877A] focus:outline-none">
        </div>

        <div class="flex items-center gap-2 ml-auto">
            <button type="submit" class="h-9 px-4 rounded-lg bg-[#0B192C] hover:bg-slate-800 text-white text-[12px] font-bold">
                Terapkan Filter
            </button>
            <a href="{{ route('pimpinan.laporan') }}" class="h-9 px-3 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 text-[12px] font-semibold inline-flex items-center">
                Reset
            </a>
        </div>
    </form>

    {{-- 4 KPI Rekap Finansial BLU --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5 tabular-nums">
        <div class="rounded-xl border border-slate-200/90 bg-white p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Pendapatan Lunas BLU</p>
            <p class="mt-1.5 text-[20px] font-extrabold text-[#00877A]">Rp {{ number_format($kpis['realized_revenue'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ $kpis['paid_transactions'] }} transaksi terverifikasi lunas</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Total Nilai Kontrak Aktif</p>
            <p class="mt-1.5 text-[20px] font-extrabold text-slate-900">Rp {{ number_format($kpis['total_contract_value'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ $kpis['b2b_count'] }} B2B &bull; {{ $kpis['b2c_count'] }} B2C</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Total DPP Bersih</p>
            <p class="mt-1.5 text-[20px] font-extrabold text-slate-900">Rp {{ number_format($kpis['total_dpp'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Dasar pengenaan pajak BLU</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">PPN 11% &amp; Bea e-Meterai</p>
            <p class="mt-1.5 text-[20px] font-extrabold text-slate-900">Rp {{ number_format($kpis['total_ppn'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">PPh 23: Rp {{ number_format($kpis['total_pph23'], 0, ',', '.') }} &bull; e-Meterai: Rp {{ number_format($kpis['total_emeterai'], 0, ',', '.') }}</p>
        </div>
    </section>

    {{-- Tabel Rekap Transaksi Nyata --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-[14px] font-extrabold text-slate-900">Rincian Transaksi Penerimaan BLU</h2>
            <span class="tabular-nums text-[11.5px] font-semibold text-slate-500">{{ $transactions->count() }} transaksi tercatat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[12px]">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="text-left px-4 py-2.5">Invoice / Kode</th>
                        <th class="text-left px-3 py-2.5">Pemesan / Mitra</th>
                        <th class="text-left px-3 py-2.5">Produk &amp; Sumber</th>
                        <th class="text-right px-3 py-2.5">DPP (Rp)</th>
                        <th class="text-right px-3 py-2.5">PPN &amp; Pajak</th>
                        <th class="text-right px-3 py-2.5">Total BLU (Rp)</th>
                        <th class="text-center px-3 py-2.5">Status Bayar</th>
                        <th class="text-center px-4 py-2.5">Tanggal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    @forelse ($transactions as $ord)
                        @php
                            $fin = $orderFinancials[$ord->id] ?? ['dpp_net' => 0, 'ppn_amount' => 0, 'emeterai_amount' => 0, 'grand_total' => 0];
                            $firstProd = $ord->items->first()?->product;
                            $custName = $ord->segment === 'b2b'
                                ? ($ord->user?->company_name ?: ($ord->user?->name ?? '-'))
                                : ($ord->user?->name ?? '-');
                            $sourceText = match ($ord->order_type) {
                                'ready_stock' => 'Produk Barang',
                                'pre_order' => 'Pre-Order',
                                'lab_reservation' => 'Sewa Lab & Fasilitas',
                                default => $ord->order_type,
                            };
                            $payStatus = $ord->invoice?->payment_status ?? 'unpaid';
                        @endphp
                        <tr data-searchable="true" data-search-text="{{ $ord->order_code }} {{ $ord->invoice?->invoice_number }} {{ $custName }} {{ $firstProd?->name }}"
                            class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <p class="font-mono font-bold text-slate-900">{{ $ord->invoice?->invoice_number ?? 'Belum Terbit' }}</p>
                                <p class="font-mono text-[10px] text-slate-400">{{ $ord->order_code }}</p>
                            </td>
                            <td class="px-3 py-2.5">
                                <p class="font-bold text-slate-900">{{ $custName }}</p>
                                <span class="inline-block px-1.5 py-0.2 rounded text-[9.5px] font-bold uppercase {{ $ord->segment === 'b2b' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ strtoupper($ord->segment) }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5">
                                <p class="font-semibold text-slate-800">{{ $firstProd?->name ?? '-' }}</p>
                                <p class="text-[10.5px] text-slate-500">{{ $sourceText }} &bull; {{ $firstProd?->unit?->name ?? '-' }}</p>
                            </td>
                            <td class="px-3 py-2.5 text-right font-semibold text-slate-700 whitespace-nowrap">
                                {{ number_format($fin['dpp_net'], 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-2.5 text-right text-slate-600 whitespace-nowrap">
                                <p>PPN: {{ number_format($fin['ppn_amount'], 0, ',', '.') }}</p>
                                @if ($fin['emeterai_amount'] > 0)
                                    <p class="text-[10px] text-slate-400">e-Met: {{ number_format($fin['emeterai_amount'], 0, ',', '.') }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right font-extrabold text-slate-900 whitespace-nowrap">
                                {{ number_format($fin['grand_total'], 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                @if ($payStatus === 'paid')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">Lunas 100%</span>
                                @elseif ($payStatus === 'expired' || $ord->status === 'dibatalkan')
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">Batal / Revisi</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">Menunggu Bayar</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center text-slate-600 whitespace-nowrap">
                                {{ optional($ord->created_at)->format('d/m/Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                                Tidak ada data transaksi BLU pada filter periode dan sumber pendapatan yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
