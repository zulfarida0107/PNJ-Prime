<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Eksekutif Direksi BLU — PNJ Prime</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            color: #0F172A;
            background: #E2E8F0;
            margin: 0;
            padding: 16px;
            font-size: 9.8px;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 12px auto;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            padding: 9px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
        }
        .btn {
            padding: 6px 13px;
            border-radius: 6px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #0F172A;
            font-weight: 700;
            font-size: 11.5px;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-primary { background: #00877A; border-color: #00877A; color: #FFFFFF; }
        .sheet {
            width: 210mm;
            max-width: 210mm;
            min-height: 277mm;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 10mm 12mm;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 8px;
            border-bottom: 3px double #0F172A;
            margin-bottom: 10px;
        }
        .kop-logo {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            border: 1.5px solid #00877A;
            background: #F0FDFA;
            color: #006E63;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13.5px;
            flex-shrink: 0;
        }
        .kop-logo small { font-size: 7px; letter-spacing: 0.7px; }
        .kop-text { flex: 1; text-align: center; }
        .kop-ministry { font-size: 8.8px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; margin: 0; }
        .kop-inst { font-size: 13.5px; font-weight: 800; text-transform: uppercase; color: #0F172A; margin: 1px 0; }
        .kop-unit { font-size: 9.8px; font-weight: 700; color: #00877A; margin: 0 0 2px 0; }
        .kop-addr { font-size: 8.2px; color: #475569; margin: 0; }
        .kop-spacer { width: 50px; flex-shrink: 0; }

        .hdr-meta { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 10px; gap: 10px; }
        .doc-title { font-size: 12px; font-weight: 800; text-transform: uppercase; margin: 0; color: #0F172A; }
        .doc-sub { font-size: 9px; color: #475569; margin: 2px 0 0 0; }
        .doc-meta-r { text-align: right; font-size: 8.6px; color: #475569; }
        .doc-meta-r strong { color: #0F172A; }

        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 7px; margin-bottom: 10px; }
        .kpi-box { border: 1px solid #CBD5E1; border-radius: 6px; padding: 6px 8px; background: #F8FAFC; }
        .kpi-box.accent { border-color: #00877A; background: #F0FDFA; }
        .kpi-lbl { font-size: 8px; font-weight: 700; text-transform: uppercase; color: #475569; margin: 0; }
        .kpi-val { font-size: 12px; font-weight: 800; color: #0F172A; margin: 2px 0 0 0; }
        .kpi-val.teal { color: #00877A; }
        .kpi-sub { font-size: 7.8px; color: #64748B; margin: 1px 0 0 0; }

        .section-lbl { font-size: 9px; font-weight: 800; text-transform: uppercase; color: #006E63; margin: 8px 0 5px 0; letter-spacing: 0.4px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 8.8px; }
        thead th {
            background: #0F172A;
            color: #FFFFFF;
            padding: 5px 6px;
            text-align: left;
            border: 1px solid #0F172A;
            font-size: 8.2px;
            text-transform: uppercase;
        }
        tbody td { padding: 4.5px 6px; border: 1px solid #CBD5E1; vertical-align: top; }
        tbody tr:nth-child(even) { background: #F8FAFC; }
        tfoot td { padding: 5.5px 6px; border: 1px solid #99F6E4; background: #F0FDFA; font-weight: 800; color: #0F172A; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .proj-banner {
            border: 1px solid #00877A;
            background: #F0FDFA;
            border-radius: 6px;
            padding: 7px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .sig-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px dashed #CBD5E1;
            page-break-inside: avoid;
        }
        .sig-note { max-width: 56%; font-size: 8.3px; color: #475569; }
        .sig-box { width: 225px; font-size: 9.2px; }
        .sig-space { height: 38px; }
        .sig-name { font-weight: 800; text-decoration: underline; margin: 0; }
        .sig-nip { font-size: 8.5px; color: #475569; margin: 1px 0 0 0; }

        @media print {
            body { background: #FFFFFF; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { width: auto; max-width: none; min-height: auto; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    @php
        $kpis = $analytics['kpis'];
        $printRows = $transactions->take(8);
    @endphp

    <div class="toolbar">
        <div><strong>Pratinjau Laporan Eksekutif Direksi (1 Halaman A4 Portrait)</strong></div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn" onclick="window.close()">Tutup Tab</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        <div>
            {{-- Kop Direktorat PNJ --}}
            <div class="kop">
                <div class="kop-logo">
                    <span>PNJ</span>
                    <small>DIREKSI</small>
                </div>
                <div class="kop-text">
                    <p class="kop-ministry">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p>
                    <h1 class="kop-inst">Politeknik Negeri Jakarta</h1>
                    <p class="kop-unit">Kantor Pimpinan &mdash; Direktorat Politeknik Negeri Jakarta (BLU PNJ)</p>
                    <p class="kop-addr">Jl. Prof. Dr. G.A. Siwabessy, Kampus Baru UI, Depok 16425 &bull; Telp. (021) 7270036 &bull; www.pnj.ac.id</p>
                </div>
                <div class="kop-spacer"></div>
            </div>

            <div class="hdr-meta">
                <div>
                    <h2 class="doc-title">Ringkasan Eksekutif Kinerja Hilirisasi &amp; Pendapatan BLU</h2>
                    <p class="doc-sub">Dokumen Monitoring Eksekutif Direksi (Read-Only) &bull; Sistem PNJ Prime</p>
                </div>
                <div class="doc-meta-r tabular-nums">
                    <div>Periode: <strong>{{ $periodLabel }}</strong></div>
                    <div>Cetak: <strong>{{ $printedAt->translatedFormat('d F Y, H:i') }} WIB</strong></div>
                </div>
            </div>

            {{-- 4 KPI Eksekutif --}}
            <div class="kpi-grid tabular-nums">
                <div class="kpi-box accent">
                    <p class="kpi-lbl">Pendapatan Hilirisasi</p>
                    <p class="kpi-val teal">Rp {{ number_format($kpis['realized_revenue'], 0, ',', '.') }}</p>
                    <p class="kpi-sub">Kas BLU masuk lunas</p>
                </div>
                <div class="kpi-box">
                    <p class="kpi-lbl">Total Transaksi</p>
                    <p class="kpi-val">{{ $kpis['total_transactions'] }} Transaksi</p>
                    <p class="kpi-sub">{{ $kpis['b2b_count'] }} B2B &bull; {{ $kpis['b2c_count'] }} B2C</p>
                </div>
                <div class="kpi-box">
                    <p class="kpi-lbl">Realisasi Target PNBP</p>
                    <p class="kpi-val teal">{{ number_format($kpis['target_percent'], 1) }}%</p>
                    <p class="kpi-sub">Target: Rp {{ number_format($kpis['target_pnbp'], 0, ',', '.') }}</p>
                </div>
                <div class="kpi-box">
                    <p class="kpi-lbl">Mitra Industri &amp; Produk</p>
                    <p class="kpi-val">{{ $kpis['total_mitra'] }} Mitra</p>
                    <p class="kpi-sub">{{ $kpis['verified_mitra'] }} KYC &bull; {{ $kpis['active_products'] }} Produk</p>
                </div>
            </div>

            {{-- 4 Pilar Pendapatan --}}
            <p class="section-lbl">I. Komposisi 4 Pilar Sumber Pendapatan Komersialisasi</p>
            <table class="tabular-nums">
                <thead>
                    <tr>
                        <th style="width:24px;" class="text-center">No</th>
                        <th>Pilar Komersialisasi</th>
                        <th>Unit Kontributor</th>
                        <th class="text-center" style="width:62px;">Transaksi</th>
                        <th class="text-right" style="width:95px;">Nilai (Rp)</th>
                        <th class="text-right" style="width:52px;">Porsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($analytics['pillars'] as $i => $p)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td style="font-weight:700;">{{ $p['title'] }}</td>
                            <td style="color:#475569;">{{ $p['subtitle'] }}</td>
                            <td class="text-center">{{ $p['count'] }}</td>
                            <td class="text-right" style="font-weight:700;">Rp {{ number_format($p['amount'], 0, ',', '.') }}</td>
                            <td class="text-right" style="font-weight:700; color:#00877A;">{{ number_format($p['percent'], 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Proyeksi Kas Akhir Tahun --}}
            <div class="proj-banner tabular-nums">
                <span style="font-weight:700; font-size:9.5px; color:#0F172A;">Proyeksi Penutupan Kas Akhir Tahun (Realisasi + Konversi Tagihan Aktif):</span>
                <span style="font-weight:800; font-size:12px; color:#00877A;">Rp {{ number_format($kpis['projected_year_end'], 0, ',', '.') }} (Est.)</span>
            </div>

            {{-- Ringkasan Transaksi Terkini --}}
            <p class="section-lbl">II. Ikhtisar Transaksi BLU Tercatat</p>
            <table class="tabular-nums">
                <thead>
                    <tr>
                        <th style="width:96px;">Invoice / Order</th>
                        <th>Mitra / Pemesan</th>
                        <th>Produk / Layanan</th>
                        <th class="text-right" style="width:82px;">Total BLU (Rp)</th>
                        <th class="text-center" style="width:64px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($printRows as $ord)
                        @php
                            $fin = $orderFinancials[$ord->id] ?? ['grand_total' => 0];
                            $cust = $ord->segment === 'b2b' ? ($ord->user?->company_name ?: ($ord->user?->name ?? '-')) : ($ord->user?->name ?? '-');
                            $prodName = $ord->items->first()?->product?->name ?? '-';
                            $paySt = $ord->invoice?->payment_status === 'paid' ? 'Lunas 100%' : 'Tagihan';
                        @endphp
                        <tr>
                            <td style="font-family:ui-monospace,monospace; font-weight:700;">{{ $ord->invoice?->invoice_number ?? $ord->order_code }}</td>
                            <td><strong>{{ $cust }}</strong> ({{ strtoupper($ord->segment) }})</td>
                            <td>{{ $prodName }}</td>
                            <td class="text-right" style="font-weight:700;">{{ number_format($fin['grand_total'], 0, ',', '.') }}</td>
                            <td class="text-center" style="font-weight:700; color:{{ $paySt === 'Lunas 100%' ? '#047857' : '#B45309' }};">{{ $paySt }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center" style="padding:12px; color:#64748B;">Belum ada data transaksi BLU tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right">TOTAL NILAI KONTRAK BLU TERCATAT ({{ $transactions->count() }} TRANSAKSI)</td>
                        <td class="text-right">Rp {{ number_format($kpis['total_contract_value'], 0, ',', '.') }}</td>
                        <td class="text-center">PPN Rp {{ number_format($kpis['total_ppn'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Pengesahan Direktur --}}
        <div class="sig-row">
            <div class="sig-note">
                <strong>Catatan Dokumen Eksekutif:</strong><br>
                Ringkasan ini dicetak dari Portal Eksekutif Direksi PNJ Prime (Mode Pantau Read-Only) sebagai bahan evaluasi pimpinan dan dewan pengawas BLU Politeknik Negeri Jakarta.
            </div>
            <div class="sig-box">
                <p style="margin:0;">Depok, {{ $printedAt->translatedFormat('d F Y') }}</p>
                <p style="margin:1px 0 0 0; font-weight:700;">Direktur Politeknik Negeri Jakarta</p>
                <div class="sig-space"></div>
                <p class="sig-name">{{ $direkturUser->name ?? 'Prof. Dr. Syamsurizal, S.E., M.M.' }}</p>
                <p class="sig-nip tabular-nums">NIP. {{ $direkturUser->nim_nip ?? '196807101994031001' }}</p>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 350);
        });
    </script>
</body>
</html>
