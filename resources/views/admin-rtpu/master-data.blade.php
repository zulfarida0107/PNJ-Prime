@extends('admin-rtpu.layouts.app')

@section('title', 'Manajemen Master Data')

@section('content')
<div class="space-y-5">
    {{-- Breadcrumb, Header & 3 Counter Ringkas (Frame 09) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500 mb-1">
                <a href="{{ route('admin.rtpu.dashboard') }}" class="inline-flex items-center gap-1 hover:text-[#00877A]">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Beranda</span>
                </a>
                <span class="text-slate-300">/</span>
                <span>Pengaturan Sistem</span>
                <span class="text-slate-300">/</span>
                <span class="text-[#00877A]">Master Data</span>
            </nav>
            <h1 class="text-[22px] font-extrabold text-slate-900 tracking-tight leading-snug">
                Manajemen Master Data
            </h1>
            <p class="text-[13px] text-slate-500 mt-0.5">
                Kelola referensi unit pengelola, klasifikasi kategori produk komersialisasi, dan pemetaan sub-kategori riset Politeknik Negeri Jakarta.
            </p>
        </div>

        {{-- 3 Counter Ringkas (tabular-nums) --}}
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] px-4 py-3 flex items-center divide-x divide-slate-100 shrink-0 tabular-nums">
            <div class="pr-4 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#F0FDFA] text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                </div>
                <div>
                    <p class="text-[17px] font-extrabold text-slate-900 leading-none">{{ $counters['units'] }}</p>
                    <p class="text-[10.5px] font-semibold text-slate-500 mt-0.5">Unit Aktif</p>
                </div>
            </div>
            <div class="px-4 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                </div>
                <div>
                    <p class="text-[17px] font-extrabold text-slate-900 leading-none">{{ $counters['categories'] }}</p>
                    <p class="text-[10.5px] font-semibold text-slate-500 mt-0.5">Kategori Induk</p>
                </div>
            </div>
            <div class="pl-4 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                </div>
                <div>
                    <p class="text-[17px] font-extrabold text-slate-900 leading-none">{{ $counters['sub_categories'] }}</p>
                    <p class="text-[10.5px] font-semibold text-slate-500 mt-0.5">Sub-Kategori</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Navigasi Cepat 3 Bagian Master Data --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 text-[12px] tabular-nums">
            <button type="button" data-md-tab="semua" onclick="switchMasterTab('semua')"
                    class="md-tab-btn px-3.5 py-1.5 rounded-lg font-semibold transition-all active:scale-95 bg-[#00877A] text-white shadow-xs">
                Semua Master Data
            </button>
            <button type="button" data-md-tab="units" onclick="switchMasterTab('units')"
                    class="md-tab-btn px-3.5 py-1.5 rounded-lg font-semibold transition-all active:scale-95 bg-white border border-slate-200 text-slate-600 hover:bg-slate-50">
                Unit Pengelola ({{ $counters['units'] }})
            </button>
            <button type="button" data-md-tab="categories" onclick="switchMasterTab('categories')"
                    class="md-tab-btn px-3.5 py-1.5 rounded-lg font-semibold transition-all active:scale-95 bg-white border border-slate-200 text-slate-600 hover:bg-slate-50">
                Kategori Produk ({{ $counters['categories'] }})
            </button>
            <button type="button" data-md-tab="sub_categories" onclick="switchMasterTab('sub_categories')"
                    class="md-tab-btn px-3.5 py-1.5 rounded-lg font-semibold transition-all active:scale-95 bg-white border border-slate-200 text-slate-600 hover:bg-slate-50">
                Sub-Kategori ({{ $counters['sub_categories'] }})
            </button>
        </div>

        <span class="text-[11.5px] text-slate-500 tabular-nums">
            Terhubung langsung ke <strong class="text-slate-700">{{ $counters['products'] }} Produk &amp; Fasilitas</strong> aktif di PostgreSQL
        </span>
    </div>

    {{-- =====================================================================
         SECTION 1: MASTER UNIT PENGELOLA (`units`)
         ===================================================================== --}}
    <section id="sectionUnits" class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h.01"/><path d="M9 13h.01"/><path d="M9 17h.01"/></svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[15px] font-extrabold text-slate-900">Master Unit Pengelola</h2>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-extrabold uppercase tabular-nums">{{ $units->count() }} Unit Terdaftar</span>
                    </div>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Daftar jurusan akademik dan pusat riset penanggung jawab produk inovasi PNJ.</p>
                </div>
            </div>

            <button type="button" onclick="openUnitModal('create')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95 shrink-0">
                <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Tambah Unit Baru</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[12.5px] border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[10.5px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="w-[14%] px-5 py-3 text-left">KODE UNIT</th>
                        <th class="w-[44%] px-3 py-3 text-left">NAMA UNIT / JURUSAN</th>
                        <th class="w-[14%] px-3 py-3 text-center">STATUS</th>
                        <th class="w-[16%] px-3 py-3 text-left">PRODUK TERKAIT</th>
                        <th class="w-[12%] px-5 py-3 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($units as $unit)
                        @php
                            $uPayload = [
                                'id' => $unit->id,
                                'code' => $unit->code,
                                'name' => $unit->name,
                                'products_count' => $unit->products_count,
                                'update_url' => route('admin.rtpu.master-data.units.update', $unit),
                                'destroy_url' => route('admin.rtpu.master-data.units.destroy', $unit),
                            ];
                            $searchBlob = strtolower($unit->code . ' ' . $unit->name);
                        @endphp
                        <tr data-searchable="true" data-search-text="{{ $searchBlob }}" class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-5 py-3 align-middle">
                                <span class="font-mono font-extrabold text-[#00877A] text-[12px] tabular-nums">{{ $unit->code }}</span>
                            </td>
                            <td class="px-3 py-3 align-middle">
                                <p class="font-bold text-slate-900">{{ $unit->name }}</p>
                                <p class="text-[11px] text-slate-400">ID Referensi #{{ $unit->id }} &bull; Politeknik Negeri Jakarta</p>
                            </td>
                            <td class="px-3 py-3 align-middle text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold uppercase">Aktif</span>
                            </td>
                            <td class="px-3 py-3 align-middle tabular-nums">
                                <span class="font-extrabold text-slate-900">{{ $unit->products_count }}</span>
                                <span class="text-slate-500">Produk &amp; Fasilitas</span>
                            </td>
                            <td class="px-5 py-3 align-middle text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button" onclick='openUnitModal("edit", @json($uPayload))'
                                            title="Edit Unit"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00877A] hover:bg-[#F0FDFA] transition-colors active:scale-95">
                                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <button type="button" onclick='openMasterDeleteModal("Unit Pengelola", @json($uPayload))'
                                            title="Hapus Unit"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors active:scale-95">
                                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada unit pengelola terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- =====================================================================
         SECTION 2: MASTER KATEGORI PRODUK (`categories`)
         ===================================================================== --}}
    <section id="sectionCategories" class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-sky-50 border border-sky-200/70 text-sky-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[15px] font-extrabold text-slate-900">Master Kategori Produk</h2>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-extrabold uppercase tabular-nums">{{ $categories->count() }} Kategori Utama</span>
                    </div>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Klasifikasi pilar komersialisasi untuk pengelolaan katalog dan tarif resmi BLU PNJ.</p>
                </div>
            </div>

            <button type="button" onclick="openCategoryModal('create')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-[#00877A] bg-white hover:bg-[#F0FDFA] text-[#00877A] text-[12px] font-bold transition-all active:scale-95 shrink-0">
                <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Tambah Kategori Baru</span>
            </button>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            @forelse ($categories as $cat)
                @php
                    $cPayload = [
                        'id' => $cat->id,
                        'code' => $cat->code,
                        'name' => $cat->name,
                        'sub_categories_count' => $cat->sub_categories_count,
                        'products_count' => $cat->products_count,
                        'update_url' => route('admin.rtpu.master-data.categories.update', $cat),
                        'destroy_url' => route('admin.rtpu.master-data.categories.destroy', $cat),
                    ];
                    $descMap = [
                        'BRG' => 'Produk fisik, prototipe riset industri, hasil fabrikasi, mesin tepat guna, dan modul elektronika.',
                        'JSA' => 'Layanan pengujian material, sertifikasi kelayakan, riset terapan, dan konsultasi teknis industri.',
                        'LAB' => 'Reservasi ruang laboratorium terakreditasi, workshop presisi CNC, dan fasilitas pengujian kampus.',
                    ];
                    $catDesc = $descMap[$cat->code] ?? 'Kategori komersialisasi produk & layanan riset Politeknik Negeri Jakarta.';
                    $searchBlob = strtolower($cat->code . ' ' . $cat->name);
                @endphp
                <div data-searchable="true" data-search-text="{{ $searchBlob }}" class="rounded-xl border border-slate-200/90 bg-white p-4 flex flex-col justify-between hover:border-[#00877A]/50 hover:shadow-sm transition-all">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-9 h-9 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-[#00877A] flex items-center justify-center">
                                <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[9.5px] font-extrabold uppercase">Aktif</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 font-mono text-[10px] font-bold">KAT-{{ $cat->code }}</span>
                            </div>
                        </div>

                        <h3 class="text-[15.5px] font-extrabold text-slate-900 mt-3">{{ $cat->name }}</h3>
                        <p class="text-[11.5px] text-slate-500 mt-1 leading-relaxed">{{ $catDesc }}</p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between text-[11.5px] tabular-nums">
                            <span class="text-slate-400 font-bold uppercase text-[10px]">Portofolio</span>
                            <span class="font-extrabold text-slate-800">{{ $cat->sub_categories_count }} Sub-Kategori &bull; {{ $cat->products_count }} Produk</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick='openCategoryModal("edit", @json($cPayload))'
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-[#F0FDFA] border border-slate-200 hover:border-[#99F6E4] text-slate-700 hover:text-[#00877A] text-[11.5px] font-bold transition-colors active:scale-95">
                                <svg width="13" height="13" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                <span>Kelola Kategori</span>
                            </button>
                            <button type="button" onclick='openMasterDeleteModal("Kategori Produk", @json($cPayload))'
                                    title="Hapus Kategori"
                                    class="p-1.5 rounded-lg border border-slate-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200 transition-colors active:scale-95">
                                <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="md:col-span-3 py-6 text-center text-slate-500 text-[12.5px]">Belum ada kategori produk terdaftar.</div>
            @endforelse
        </div>
    </section>

    {{-- =====================================================================
         SECTION 3: MASTER SUB-KATEGORI PRODUK (`sub_categories`)
         ===================================================================== --}}
    <section id="sectionSubCategories" class="bg-white rounded-xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-indigo-50 border border-indigo-200/70 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 10 20 15 15 20"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/></svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[15px] font-extrabold text-slate-900">Master Sub-Kategori Produk</h2>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-extrabold uppercase tabular-nums">{{ $subCategories->count() }} Entri</span>
                    </div>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Hierarki klasifikasi granular yang memetakan sub-kategori terhadap kategori induk produk PNJ.</p>
                </div>
            </div>

            <button type="button" onclick="openSubCategoryModal('create')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm transition-all active:scale-95 shrink-0">
                <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Tambah Sub-Kategori Baru</span>
            </button>
        </div>

        {{-- Toolbar Filter Kategori Induk & Search --}}
        <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2.5 text-[12px]">
            <form method="GET" action="{{ route('admin.rtpu.master-data') }}" class="flex items-center gap-2">
                <label for="subCategoryFilterSelect" class="text-[11.5px] font-semibold text-slate-500">Filter Kategori:</label>
                <select id="subCategoryFilterSelect" name="category_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold focus:outline-none focus:border-[#00877A]">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) $selectedCategoryId === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }} ({{ $cat->code }})</option>
                    @endforeach
                </select>
                @if ($selectedCategoryId)
                    <a href="{{ route('admin.rtpu.master-data') }}" class="text-rose-600 hover:underline font-semibold">Reset</a>
                @endif
            </form>

            <div class="relative min-w-[210px]">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input id="localSearchInput" type="text" value="{{ $search }}" autocomplete="off"
                       placeholder="Saring nama unit, kategori, sub-kategori..."
                       class="w-full pl-8 pr-3 py-1.5 text-[12px] bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[12.5px] border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[10.5px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="w-[16%] px-5 py-3 text-left">KODE</th>
                        <th class="w-[34%] px-3 py-3 text-left">NAMA SUB-KATEGORI</th>
                        <th class="w-[22%] px-3 py-3 text-left">KATEGORI INDUK</th>
                        <th class="w-[16%] px-3 py-3 text-left">PRODUK TERKAIT</th>
                        <th class="w-[12%] px-5 py-3 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($subCategories as $sc)
                        @php
                            $scPayload = [
                                'id' => $sc->id,
                                'category_id' => $sc->category_id,
                                'code' => $sc->code,
                                'name' => $sc->name,
                                'products_count' => $sc->products_count,
                                'update_url' => route('admin.rtpu.master-data.sub-categories.update', $sc),
                                'destroy_url' => route('admin.rtpu.master-data.sub-categories.destroy', $sc),
                            ];
                            $catTone = match ($sc->category?->code) {
                                'JSA' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'LAB' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                default => 'bg-sky-50 text-sky-700 border-sky-200',
                            };
                            $searchBlob = strtolower($sc->code . ' ' . $sc->name . ' ' . ($sc->category?->name ?? ''));
                        @endphp
                        <tr data-searchable="true" data-search-text="{{ $searchBlob }}" class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-5 py-3 align-middle">
                                <span class="font-mono font-extrabold text-[#00877A] text-[12px] tabular-nums">{{ $sc->code }}</span>
                            </td>
                            <td class="px-3 py-3 align-middle">
                                <p class="font-bold text-slate-900">{{ $sc->name }}</p>
                            </td>
                            <td class="px-3 py-3 align-middle">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $catTone }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                                    <span>{{ $sc->category?->name ?? 'Tanpa Induk' }}</span>
                                </span>
                            </td>
                            <td class="px-3 py-3 align-middle tabular-nums">
                                <span class="font-extrabold text-slate-900">{{ $sc->products_count }}</span>
                                <span class="text-slate-500">Produk</span>
                            </td>
                            <td class="px-5 py-3 align-middle text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button" onclick='openSubCategoryModal("edit", @json($scPayload))'
                                            title="Edit Sub-Kategori"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00877A] hover:bg-[#F0FDFA] transition-colors active:scale-95">
                                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <button type="button" onclick='openMasterDeleteModal("Sub-Kategori", @json($scPayload))'
                                            title="Hapus Sub-Kategori"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors active:scale-95">
                                        <svg width="15" height="15" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Tidak ada sub-kategori pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- =======================================================================
     MODAL TAMBAH / EDIT UNIT PENGELOLA
     ======================================================================= --}}
<div id="modalMasterUnit" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[440px] p-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 id="unitModalTitle" class="text-[15.5px] font-extrabold text-slate-900">Tambah Unit Pengelola</h3>
            <button type="button" onclick="closeModal('modalMasterUnit')" class="p-1 text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <form id="unitModalForm" method="POST" action="{{ route('admin.rtpu.master-data.units.store') }}" class="mt-4 space-y-3.5 text-[12.5px]">
            @csrf
            <input type="hidden" name="_method" id="unitModalMethod" value="POST">

            <div>
                <label for="unitCodeInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kode Unit <span class="text-rose-500">*</span></label>
                <input id="unitCodeInput" name="code" type="text" required maxlength="20" placeholder="Contoh: TIK, MESIN, AKUNTANSI"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>
            <div>
                <label for="unitNameInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Nama Unit / Jurusan <span class="text-rose-500">*</span></label>
                <input id="unitNameInput" name="name" type="text" required maxlength="120" placeholder="Contoh: Teknik Grafika dan Penerbitan"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalMasterUnit')" class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold">Batal</button>
                <button type="submit" id="unitModalSubmit" class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm">Simpan Unit</button>
            </div>
        </form>
    </div>
</div>

{{-- =======================================================================
     MODAL TAMBAH / EDIT KATEGORI PRODUK
     ======================================================================= --}}
<div id="modalMasterCategory" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[440px] p-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 id="catModalTitle" class="text-[15.5px] font-extrabold text-slate-900">Tambah Kategori Produk</h3>
            <button type="button" onclick="closeModal('modalMasterCategory')" class="p-1 text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <form id="catModalForm" method="POST" action="{{ route('admin.rtpu.master-data.categories.store') }}" class="mt-4 space-y-3.5 text-[12.5px]">
            @csrf
            <input type="hidden" name="_method" id="catModalMethod" value="POST">

            <div>
                <label for="catCodeInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kode Kategori <span class="text-rose-500">*</span></label>
                <input id="catCodeInput" name="code" type="text" required maxlength="20" placeholder="Contoh: BRG, JSA, LAB, PLT"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>
            <div>
                <label for="catNameInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                <input id="catNameInput" name="name" type="text" required maxlength="100" placeholder="Contoh: Pelatihan Industri"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalMasterCategory')" class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold">Batal</button>
                <button type="submit" id="catModalSubmit" class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

{{-- =======================================================================
     MODAL TAMBAH / EDIT SUB-KATEGORI PRODUK
     ======================================================================= --}}
<div id="modalMasterSubCategory" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-[#00877A] w-full max-w-[460px] p-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 id="subCatModalTitle" class="text-[15.5px] font-extrabold text-slate-900">Tambah Sub-Kategori Produk</h3>
            <button type="button" onclick="closeModal('modalMasterSubCategory')" class="p-1 text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <form id="subCatModalForm" method="POST" action="{{ route('admin.rtpu.master-data.sub-categories.store') }}" class="mt-4 space-y-3.5 text-[12.5px]">
            @csrf
            <input type="hidden" name="_method" id="subCatModalMethod" value="POST">

            <div>
                <label for="subCatParentSelect" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kategori Induk <span class="text-rose-500">*</span></label>
                <select id="subCatParentSelect" name="category_id" required
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
                    <option value="">-- Pilih Kategori Induk --</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="subCatCodeInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Kode Sub-Kategori <span class="text-rose-500">*</span></label>
                <input id="subCatCodeInput" name="code" type="text" required maxlength="25" placeholder="Contoh: SUB-IOT, KALIBRASI"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono uppercase text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>
            <div>
                <label for="subCatNameInput" class="block text-[11.5px] font-bold text-slate-700 mb-1">Nama Sub-Kategori <span class="text-rose-500">*</span></label>
                <input id="subCatNameInput" name="name" type="text" required maxlength="120" placeholder="Contoh: Prototipe Alat & IoT Hardware"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00877A]/15 focus:border-[#00877A]">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModal('modalMasterSubCategory')" class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold">Batal</button>
                <button type="submit" id="subCatModalSubmit" class="px-4 py-2 rounded-lg bg-[#00877A] hover:bg-[#006E63] text-white text-[12px] font-bold shadow-sm">Simpan Sub-Kategori</button>
            </div>
        </form>
    </div>
</div>

{{-- =======================================================================
     MODAL KONFIRMASI HAPUS MASTER DATA (DENGAN PROTEKSI RELASI)
     ======================================================================= --}}
<div id="modalMasterDelete" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 border-t-4 border-t-rose-500 w-full max-w-[440px] p-5">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                <svg width="20" height="20" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
            </div>
            <div class="min-w-0">
                <h3 id="masterDeleteTitle" class="text-[15.5px] font-extrabold text-slate-900">Hapus Data Master?</h3>
                <p id="masterDeleteDesc" class="text-[12.5px] text-slate-600 mt-1 leading-relaxed">-</p>
            </div>
        </div>

        <div id="masterDeleteWarning" class="hidden mt-3.5 p-3 rounded-lg bg-amber-50 border border-amber-200 text-[11.5px] text-amber-800 leading-relaxed">
            <strong>Proteksi Relasi Aktif:</strong> Entri ini masih digunakan oleh produk/sub-kategori aktif di PostgreSQL. Server akan menolak penghapusan untuk menjaga integritas data katalog.
        </div>

        <form id="masterDeleteForm" method="POST" action="" class="mt-5 flex items-center justify-end gap-2">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeModal('modalMasterDelete')" class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[12px] font-semibold">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[12px] font-bold shadow-sm">Ya, Hapus</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function switchMasterTab(tab) {
        const sUnits = document.getElementById('sectionUnits');
        const sCats = document.getElementById('sectionCategories');
        const sSubs = document.getElementById('sectionSubCategories');

        sUnits.classList.toggle('hidden', tab !== 'semua' && tab !== 'units');
        sCats.classList.toggle('hidden', tab !== 'semua' && tab !== 'categories');
        sSubs.classList.toggle('hidden', tab !== 'semua' && tab !== 'sub_categories');

        document.querySelectorAll('.md-tab-btn').forEach(function (btn) {
            const active = btn.getAttribute('data-md-tab') === tab;
            btn.className = 'md-tab-btn px-3.5 py-1.5 rounded-lg font-semibold transition-all active:scale-95 ' +
                (active ? 'bg-[#00877A] text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50');
        });
    }

    function openUnitModal(mode, data) {
        const form = document.getElementById('unitModalForm');
        const method = document.getElementById('unitModalMethod');
        if (mode === 'edit' && data) {
            document.getElementById('unitModalTitle').textContent = 'Edit Unit Pengelola';
            document.getElementById('unitModalSubmit').textContent = 'Perbarui Unit';
            form.action = data.update_url;
            method.value = 'PUT';
            document.getElementById('unitCodeInput').value = data.code;
            document.getElementById('unitNameInput').value = data.name;
        } else {
            document.getElementById('unitModalTitle').textContent = 'Tambah Unit Pengelola Baru';
            document.getElementById('unitModalSubmit').textContent = 'Simpan Unit';
            form.action = "{{ route('admin.rtpu.master-data.units.store') }}";
            method.value = 'POST';
            document.getElementById('unitCodeInput').value = '';
            document.getElementById('unitNameInput').value = '';
        }
        document.getElementById('modalMasterUnit').classList.remove('hidden');
    }

    function openCategoryModal(mode, data) {
        const form = document.getElementById('catModalForm');
        const method = document.getElementById('catModalMethod');
        if (mode === 'edit' && data) {
            document.getElementById('catModalTitle').textContent = 'Edit Kategori Produk';
            document.getElementById('catModalSubmit').textContent = 'Perbarui Kategori';
            form.action = data.update_url;
            method.value = 'PUT';
            document.getElementById('catCodeInput').value = data.code;
            document.getElementById('catNameInput').value = data.name;
        } else {
            document.getElementById('catModalTitle').textContent = 'Tambah Kategori Produk Baru';
            document.getElementById('catModalSubmit').textContent = 'Simpan Kategori';
            form.action = "{{ route('admin.rtpu.master-data.categories.store') }}";
            method.value = 'POST';
            document.getElementById('catCodeInput').value = '';
            document.getElementById('catNameInput').value = '';
        }
        document.getElementById('modalMasterCategory').classList.remove('hidden');
    }

    function openSubCategoryModal(mode, data) {
        const form = document.getElementById('subCatModalForm');
        const method = document.getElementById('subCatModalMethod');
        if (mode === 'edit' && data) {
            document.getElementById('subCatModalTitle').textContent = 'Edit Sub-Kategori Produk';
            document.getElementById('subCatModalSubmit').textContent = 'Perbarui Sub-Kategori';
            form.action = data.update_url;
            method.value = 'PUT';
            document.getElementById('subCatParentSelect').value = data.category_id || '';
            document.getElementById('subCatCodeInput').value = data.code;
            document.getElementById('subCatNameInput').value = data.name;
        } else {
            document.getElementById('subCatModalTitle').textContent = 'Tambah Sub-Kategori Baru';
            document.getElementById('subCatModalSubmit').textContent = 'Simpan Sub-Kategori';
            form.action = "{{ route('admin.rtpu.master-data.sub-categories.store') }}";
            method.value = 'POST';
            document.getElementById('subCatParentSelect').value = '';
            document.getElementById('subCatCodeInput').value = '';
            document.getElementById('subCatNameInput').value = '';
        }
        document.getElementById('modalMasterSubCategory').classList.remove('hidden');
    }

    function openMasterDeleteModal(entityLabel, data) {
        document.getElementById('masterDeleteTitle').textContent = 'Hapus ' + entityLabel + '?';
        document.getElementById('masterDeleteDesc').innerHTML = 'Anda akan menghapus <strong>' + escapeHtml(data.name) + '</strong> (<span class="font-mono">' + escapeHtml(data.code) + '</span>) secara permanen dari PostgreSQL.';
        document.getElementById('masterDeleteForm').action = data.destroy_url;

        const hasRelations = Number(data.products_count || 0) > 0 || Number(data.sub_categories_count || 0) > 0;
        document.getElementById('masterDeleteWarning').classList.toggle('hidden', !hasRelations);

        document.getElementById('modalMasterDelete').classList.remove('hidden');
    }
</script>
@endpush
