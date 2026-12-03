<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pendapatan BLU UPA-RTPU — PNJ Prime</title>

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
        .doc-sub { font-size: 9.2px; color: #475569; margin: 2px 0 0 0; }
        .doc-meta-r { text-align: right; font-size: 8.8px; color: #475569; }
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

        .pillar-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; margin-bottom: 8px; }
        .pillar-item { border: 1px solid #E2E8F0; border-radius: 5px; padding: 5px 8px; background: #FFFFFF; display: flex; justify-content: space-between; align-items: center; }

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
        .sig-box { width: 215px; font-size: 9.2px; }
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
        $printRows = $transactions->take(10);
        $extraCount = max(0, $transactions->count() - $printRows->count());
    @endphp

    <div class="toolbar">
        <div><strong>Pratinjau Laporan Pendapatan BLU (1 Halaman A4 Portrait)</strong></div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn" onclick="window.close()">Tutup Tab</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        <div>
            {{-- Kop Surat PNJ --}}
            <div class="kop">
                <div class="kop-logo">
                    <span>PNJ</span>
                    <small>RTPU</small>
                </div>
                <div class="kop-text">
                    <p class="kop-ministry">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p>
                    <h1 class="kop-inst">Politeknik Negeri Jakarta</h1>
                    <p class="kop-unit">Unit Penunjang Akademik Rekayasa Teknologi dan Produk Unggulan (UPA-RTPU) &bull; BLU PNJ</p>
                    <p class="kop-addr">Jl. Prof. Dr. G.A. Siwabessy, Kampus Baru UI, Depok 16425 &bull; Telp. (021) 7270036 &bull; www.pnj.ac.id</p>
                </div>
                <div class="kop-spacer"></div>
            </div>

            <div class="hdr-meta">
                <div>
                    <h2 class="doc-title">Laporan Realisasi Pendapatan &amp; Transaksi BLU</h2>
                    <p class="doc-sub">Sumber: {{ $sourceLabel }} &bull; Skema Pembayaran 100% Lunas (PNJ Prime)</p>
                </div>
                <div class="doc-meta-r tabular-nums">
                    <div>Periode: <strong>{{ $periodLabel }}</strong></div>
                    <div>Cetak: <strong>{{ $printedAt->translatedFormat('d F Y, H:i') }} WIB</strong></div>
                </div>
            </div>

            {{-- 4 KPI --}}
            <div class="kpi-grid tabular-nums">
                <div class="kpi-box accent">
                    <p class="kpi-lbl">Pendapatan Lunas BLU</p>
                    <p class="kpi-val teal">Rp {{ number_format($kpis['realized_revenue'], 0, ',', '.') }}</p>
                    <p class="kpi-sub">{{ $kpis['paid_transactions'] }} transaksi lunas</p>
                </div>
                <div class="kpi-box">
                    <p class="kpi-lbl">Total Nilai Kontrak</p>
                    <p class="kpi-val">Rp {{ number_format($kpis['total_contract_value'], 0, ',', '.') }}</p>
                    <p class="kpi-sub">{{ $kpis['b2b_count'] }} B2B &bull; {{ $kpis['b2c_count'] }} B2C</p>
                </div>
                <div class="kpi-box">
                    <p class="kpi-lbl">Total DPP &amp; PPN 11%</p>
                    <p class="kpi-val">Rp {{ number_format($kpis['total_dpp'], 0, ',', '.') }}</p>
                    <p class="kpi-sub">PPN: Rp {{ number_format($kpis['total_ppn'], 0, ',', '.') }}</p>
                </div>
                <div class="kpi-box">
                    <p class="kpi-lbl">Capaian Target PNBP</p>
                    <p class="kpi-val">{{ number_format($kpis['target_percent'], 1) }}%</p>
                    <p class="kpi-sub">Target: Rp {{ number_format($kpis['target_pnbp'], 0, ',', '.') }}</p>
                </div>
            </div>

            {{-- 4 Pilar Ringkas --}}
            <p class="section-lbl">I. Distribusi 4 Pilar Pendapatan Komersialisasi</p>
            <div class="pillar-grid tabular-nums">
                @foreach ($analytics['pillars'] as $p)
                    <div class="pillar-item">
                        <span style="font-weight:700; font-size:8.6px; color:#1E293B;">{{ $p['title'] }}</span>
                        <span style="font-weight:800; font-size:9px; color:#00877A; white-space:nowrap;">Rp {{ number_format($p['amount'], 0, ',', '.') }} ({{ number_format($p['percent'], 0) }}%)</span>
                    </div>
                @endforeach
            </div>

            {{-- Tabel Transaksi --}}
            <p class="section-lbl">II. Rekapitulasi Transaksi Penerimaan BLU</p>
            <table class="tabular-nums">
                <thead>
                    <tr>
                        <th class="text-center" style="width:24px;">No</th>
                        <th style="width:98px;">Invoice / Order</th>
                        <th>Pemesan / Mitra</th>
                        <th>Produk / Layanan</th>
                        <th class="text-right" style="width:78px;">DPP (Rp)</th>
                        <th class="text-right" style="width:82px;">Total BLU (Rp)</th>
                        <th class="text-center" style="width:62px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($printRows as $idx => $ord)
                        @php
                            $fin = $orderFinancials[$ord->id] ?? ['dpp_net' => 0, 'grand_total' => 0];
                            $cust = $ord->segment === 'b2b' ? ($ord->user?->company_name ?: ($ord->user?->name ?? '-')) : ($ord->user?->name ?? '-');
                            $prodName = $ord->items->first()?->product?->name ?? '-';
                            $paySt = $ord->invoice?->payment_status === 'paid' ? 'Lunas 100%' : ($ord->status === 'dibatalkan' ? 'Batal' : 'Tagihan');
                        @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td style="font-family:ui-monospace,monospace; font-weight:700;">
                                {{ $ord->invoice?->invoice_number ?? $ord->order_code }}
                            </td>
                            <td>
                                <strong>{{ $cust }}</strong>
                                <span style="color:#64748B;"> ({{ strtoupper($ord->segment) }})</span>
                            </td>
                            <td>{{ $prodName }}</td>
                            <td class="text-right">{{ number_format($fin['dpp_net'], 0, ',', '.') }}</td>
                            <td class="text-right" style="font-weight:700;">{{ number_format($fin['grand_total'], 0, ',', '.') }}</td>
                            <td class="text-center" style="font-weight:700; color:{{ $paySt === 'Lunas 100%' ? '#047857' : '#B45309' }};">{{ $paySt }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding:14px; color:#64748B;">Belum ada data transaksi pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right">
                            TOTAL NILAI TERCATAT ({{ $transactions->count() }} TRANSAKSI{{ $extraCount > 0 ? ' — ' . $extraCount . ' baris lainnya tersedia pada ekspor CSV' : '' }})
                        </td>
                        <td class="text-right">Rp {{ number_format($kpis['total_dpp'], 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($kpis['total_contract_value'], 0, ',', '.') }}</td>
                        <td class="text-center">BLU PNJ</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Pengesahan --}}
        <div class="sig-row">
            <div class="sig-note">
                <strong>Catatan Resmi:</strong><br>
                Dokumen ini dihasilkan secara resmi oleh Portal Pimpinan Unit UPA-RTPU PNJ Prime sebagai laporan pertanggungjawaban penerimaan komersialisasi Badan Layanan Umum Politeknik Negeri Jakarta.
            </div>
            <div class="sig-box">
                <p style="margin:0;">Depok, {{ $printedAt->translatedFormat('d F Y') }}</p>
                <p style="margin:1px 0 0 0; font-weight:700;">Kepala Unit UPA-RTPU PNJ</p>
                <div class="sig-space"></div>
                <p class="sig-name">{{ $pimpinanRtpu->name ?? 'Ir. Agus Setiawan, M.Eng.' }}</p>
                <p class="sig-nip tabular-nums">NIP. {{ $pimpinanRtpu->nim_nip ?? '197503112001121001' }}</p>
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
