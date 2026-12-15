@extends('pimpinan.layouts.rtpu')

@section('title', 'Otorisasi SK Tarif & HPP')

@section('content')
<div class="space-y-4">
    {{-- Header Halaman --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-extrabold text-slate-900 tracking-tight">Otorisasi SK Tarif &amp; HPP Produk</h1>
            <p class="text-[12px] text-slate-500">
                Pengesahan tarif komersial B2B/B2C, rincian HPP per unit, dan penerbitan SK Tarif resmi PNJ Prime.
            </p>
        </div>

        <form method="GET" action="{{ route('pimpinan.sk-tarif') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            <select name="unit_id" onchange="this.form.submit()"
                    class="h-9 px-3 rounded-lg border border-slate-200 bg-white text-[12px] font-semibold text-slate-700 focus:outline-none focus:border-[#00877A]">
                <option value="">Semua Unit / Jurusan Pengusul</option>
                @foreach ($units as $u)
                    <option value="{{ $u->id }}" {{ (string) $selectedUnitId === (string) $u->id ? 'selected' : '' }}>
                        {{ $u->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Strip Metrik Ringkas --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 tabular-nums">
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Menunggu Pengesahan</p>
            <p class="mt-1 text-[22px] font-extrabold text-amber-600 leading-none">{{ $tabCounts['menunggu'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">SK Terbit / Tayang</p>
            <p class="mt-1 text-[22px] font-extrabold text-[#00877A] leading-none">{{ $tabCounts['tayang'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Dikembalikan Revisi</p>
            <p class="mt-1 text-[22px] font-extrabold text-rose-600 leading-none">{{ $tabCounts['revisi'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-3">
            <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Rerata Margin Katalog</p>
            <p class="mt-1 text-[22px] font-extrabold text-slate-900 leading-none">+{{ number_format($avgMarginPct, 1) }}%</p>
        </div>
    </section>

    {{-- Kartu Tabel Otorisasi SK Tarif --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        {{-- Tabs Status --}}
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1 -mb-px text-[12.5px]">
                @php
                    $tabs = [
                        'menunggu' => ['label' => 'Menunggu Pengesahan', 'count' => $tabCounts['menunggu']],
                        'tayang' => ['label' => 'SK Terbit / Tayang', 'count' => $tabCounts['tayang']],
                        'revisi' => ['label' => 'Dikembalikan Revisi', 'count' => $tabCounts['revisi']],
                    ];
                @endphp
                @foreach ($tabs as $key => $info)
                    <a href="{{ route('pimpinan.sk-tarif', array_filter(['tab' => $key, 'unit_id' => $selectedUnitId, 'q' => $search])) }}"
                       class="px-3.5 py-2.5 border-b-2 font-bold transition-colors flex items-center gap-1.5 {{ $activeTab === $key ? 'border-[#00877A] text-[#00877A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        <span>{{ $info['label'] }}</span>
                        <span class="tabular-nums px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === $key ? 'bg-[#E6F7F5] text-[#00877A]' : 'bg-slate-100 text-slate-600' }}">
                            {{ $info['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <span class="text-[11px] text-slate-500 pb-2">
                Skema Royalti Resmi: <strong>70% Inovator / 15% Kas RTPU / 15% Lab</strong>
            </span>
        </div>

        {{-- Tabel Produk --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[12px]">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="text-left px-4 py-2.5">Produk &amp; Kategori</th>
                        <th class="text-left px-3 py-2.5">Unit Pengusul &amp; Skor Kurasi</th>
                        <th class="text-right px-3 py-2.5">HPP / Unit</th>
                        <th class="text-right px-3 py-2.5">Harga Katalog (B2B / B2C)</th>
                        <th class="text-center px-3 py-2.5">Status / No. SK</th>
                        <th class="text-right px-4 py-2.5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    @forelse ($products as $prod)
                        @php
                            $pl = $productPayloads[$prod->id];
                        @endphp
                        <tr data-searchable="true" data-search-text="{{ $prod->code }} {{ $prod->name }} {{ $pl['unit_name'] }} {{ $pl['sk_number'] }}"
                            class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono text-[10.5px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">{{ $prod->code }}</span>
                                    <span class="text-[10.5px] font-semibold text-slate-500">{{ $pl['category_name'] }} &bull; {{ $pl['order_type_label'] }}</span>
                                </div>
                                <p class="font-bold text-slate-900 mt-0.5 leading-snug">{{ $prod->name }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-semibold text-slate-800">{{ $pl['unit_name'] }}</p>
                                <p class="text-[10.5px] font-bold text-[#00877A]">Skor RTPU: {{ $pl['curation_score'] }}/100 ({{ $pl['curation_grade'] }})</p>
                            </td>
                            <td class="px-3 py-3 text-right font-bold text-slate-700 whitespace-nowrap">
                                Rp {{ number_format($pl['hpp'], 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <p class="font-extrabold text-slate-900">B2B: Rp {{ number_format($pl['price_b2b'], 0, ',', '.') }}</p>
                                <p class="text-[10.5px] text-slate-500">
                                    B2C: Rp {{ number_format($pl['price_b2c'], 0, ',', '.') }}
                                    <span class="text-emerald-700 font-bold ml-1">(+{{ number_format($pl['margin_pct'], 1) }}%)</span>
                                </p>
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                @if ($prod->status === 'tayang')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                        SK Terbit
                                    </span>
                                    <p class="font-mono text-[9.5px] text-slate-500 mt-0.5">{{ $pl['sk_number'] }}</p>
                                @elseif ($prod->status === 'menunggu_sk_pimpinan')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#E6F7F5] border border-[#00877A]/25 text-[#006E63] text-[10px] font-bold">
                                        Siap Disahkan
                                    </span>
                                @elseif ($prod->status === 'menunggu_kurasi_rtpu')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">
                                        Tahap Kurasi RTPU
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">
                                        {{ $pl['status_label'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($prod->status === 'tayang')
                                        <a href="{{ route('pimpinan.sk-tarif.print', $prod) }}" target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-[#00877A] bg-white hover:bg-[#F0FDFA] text-[#00877A] text-[11px] font-bold transition-colors">
                                            <svg width="13" height="13" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                                <rect x="6" y="14" width="12" height="8"></rect>
                                            </svg>
                                            <span>Cetak SK Tarif</span>
                                        </a>
                                        <button type="button" onclick="openSkTarifModal({{ $prod->id }})"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[11px] font-bold">
                                            Ubah Tarif
                                        </button>
                                    @else
                                        <button type="button" onclick="openSkTarifModal({{ $prod->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[11.5px] font-bold shadow-xs transition-colors">
                                            <span>Tinjau &amp; Sahkan</span>
                                            <svg width="12" height="12" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                                <polyline points="9 18 15 12 9 6"></polyline>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <p class="text-[13px] font-bold text-slate-700">Tidak Ada Data Produk pada Tab Ini</p>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">Silakan periksa tab status lain atau reset filter unit pengusul.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('modals')
    @include('pimpinan.partials.modal-sk-tarif')
@endpush

@push('scripts')
<script>
    window.PIMPINAN_SK_PAYLOADS = @json($productPayloads);
</script>
@endpush
