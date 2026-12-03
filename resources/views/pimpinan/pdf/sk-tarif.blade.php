<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SK Tarif {{ $payload['sk_number'] ?? $product->code }} — PNJ Prime</title>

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
            font-size: 10.5px;
            line-height: 1.45;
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
        .btn-primary {
            background: #00877A;
            border-color: #00877A;
            color: #FFFFFF;
        }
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
            padding-bottom: 9px;
            border-bottom: 3px double #0F172A;
            margin-bottom: 12px;
        }
        .kop-logo {
            width: 52px;
            height: 52px;
            border-radius: 8px;
            border: 1.5px solid #00877A;
            background: #F0FDFA;
            color: #006E63;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 14px;
            flex-shrink: 0;
        }
        .kop-logo small { font-size: 7.5px; letter-spacing: 0.7px; }
        .kop-text { flex: 1; text-align: center; }
        .kop-ministry { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; margin: 0; }
        .kop-inst { font-size: 14px; font-weight: 800; text-transform: uppercase; color: #0F172A; margin: 1px 0; }
        .kop-unit { font-size: 10px; font-weight: 700; color: #00877A; margin: 0 0 2px 0; }
        .kop-addr { font-size: 8.5px; color: #475569; margin: 0; }
        .kop-spacer { width: 52px; flex-shrink: 0; }

        .title-block { text-align: center; margin-bottom: 12px; }
        .title-main { font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; margin: 0; color: #0F172A; }
        .title-sub { font-size: 10px; font-weight: 700; color: #00877A; margin: 2px 0 0 0; }
        .title-no { font-size: 9.5px; font-weight: 600; color: #334155; margin: 2px 0 0 0; font-family: ui-monospace, monospace; }

        .section-label {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #006E63;
            border-bottom: 1px solid #CCFBF1;
            padding-bottom: 3px;
            margin: 10px 0 6px 0;
        }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .meta-table td { padding: 3.5px 6px; font-size: 10px; vertical-align: top; }
        .meta-table td.lbl { width: 165px; color: #475569; font-weight: 600; }
        .meta-table td.val { color: #0F172A; font-weight: 700; }

        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 8px; }
        .box {
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            padding: 7px 9px;
            background: #F8FAFC;
        }
        .box-teal {
            border: 1.5px solid #00877A;
            background: #F0FDFA;
        }
        .box-lbl { font-size: 8.5px; font-weight: 700; text-transform: uppercase; color: #475569; margin: 0 0 2px 0; }
        .box-val { font-size: 13px; font-weight: 800; color: #0F172A; margin: 0; }
        .box-val.teal { color: #00877A; }
        .box-sub { font-size: 8.5px; color: #64748B; margin: 2px 0 0 0; }

        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9.8px; }
        table.data th {
            background: #0F172A;
            color: #FFFFFF;
            padding: 5.5px 7px;
            text-align: left;
            border: 1px solid #0F172A;
            font-size: 9px;
            text-transform: uppercase;
        }
        table.data td { padding: 5.5px 7px; border: 1px solid #CBD5E1; }
        table.data tfoot td { background: #F0FDFA; font-weight: 800; border-color: #99F6E4; color: #0F172A; }
        .text-right { text-align: right; }

        .legal-box {
            border: 1px solid #CBD5E1;
            border-left: 3px solid #00877A;
            border-radius: 5px;
            padding: 7px 10px;
            background: #F8FAFC;
            font-size: 9.2px;
            color: #334155;
            margin-top: 6px;
        }
        .legal-box ol { margin: 3px 0 0 15px; padding: 0; }
        .legal-box li { margin-bottom: 2px; }

        .sig-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px dashed #CBD5E1;
            page-break-inside: avoid;
        }
        .sig-stamp {
            max-width: 54%;
            font-size: 8.8px;
            color: #475569;
        }
        .sig-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            background: #ECFDF5;
            border: 1px solid #6EE7B7;
            color: #047857;
            font-weight: 800;
            font-size: 8.5px;
            margin-bottom: 4px;
        }
        .sig-box { width: 225px; font-size: 9.8px; }
        .sig-space { height: 42px; display: flex; align-items: center; }
        .sig-digital {
            border: 1px dashed #00877A;
            background: #F0FDFA;
            color: #006E63;
            font-size: 8px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 4px;
        }
        .sig-name { font-weight: 800; text-decoration: underline; margin: 0; }
        .sig-nip { font-size: 9px; color: #475569; margin: 1px 0 0 0; }

        @media print {
            body { background: #FFFFFF; padding: 0; }
            .toolbar { display: none !important; }
            .sheet {
                width: auto;
                max-width: none;
                min-height: auto;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Pratinjau SK Tarif Resmi (1 Halaman A4 Portrait)</strong> &mdash; {{ $payload['sk_number'] ?? $product->code }}</div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn" onclick="window.close()">Tutup Tab</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        <div>
            {{-- Kop Surat Resmi PNJ --}}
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

            {{-- Judul SK Tarif --}}
            <div class="title-block">
                <h2 class="title-main">Surat Keputusan Penetapan Tarif &amp; HPP Produk Komersialisasi BLU</h2>
                <p class="title-sub">Keputusan Kepala Unit UPA-RTPU Politeknik Negeri Jakarta</p>
                <p class="title-no tabular-nums">Nomor: {{ $payload['sk_number'] ?? ('SK-TARIF/UPA-RTPU/PNJ/' . now()->format('Y') . '/' . str_pad((string) $product->id, 3, '0', STR_PAD_LEFT)) }}</p>
            </div>

            {{-- Bagian 1: Identitas Produk --}}
            <p class="section-label">I. Identitas Produk / Inovasi Layanan</p>
            <table class="meta-table">
                <tr>
                    <td class="lbl">Nama Produk / Layanan</td>
                    <td class="val">: {{ $product->name }}</td>
                </tr>
                <tr>
                    <td class="lbl">Kode Katalog &amp; Kategori</td>
                    <td class="val tabular-nums">: {{ $product->code }} &bull; {{ $payload['category_name'] }} ({{ $payload['order_type_label'] }})</td>
                </tr>
                <tr>
                    <td class="lbl">Unit / Jurusan Pengusul</td>
                    <td class="val">: {{ $payload['unit_name'] }} (Pengusul: {{ $payload['submitter_name'] }})</td>
                </tr>
                <tr>
                    <td class="lbl">Hasil Kurasi Admin RTPU</td>
                    <td class="val tabular-nums">: Skor {{ $payload['curation_score'] }}/100 ({{ $payload['curation_grade'] }}) &bull; Status Etalase: {{ $payload['status_label'] }}</td>
                </tr>
            </table>

            {{-- Bagian 2: Rincian HPP --}}
            <p class="section-label">II. Rincian Harga Pokok Penjualan (HPP) Per Unit</p>
            <table class="data tabular-nums">
                <thead>
                    <tr>
                        <th style="width: 34px; text-align:center;">No</th>
                        <th>Komponen Biaya HPP</th>
                        <th>Keterangan Teknis</th>
                        <th class="text-right" style="width: 120px;">Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payload['hpp_breakdown'] as $i => $row)
                        <tr>
                            <td style="text-align:center;">{{ $i + 1 }}</td>
                            <td style="font-weight:700;">{{ $row['label'] }}</td>
                            <td style="color:#475569;">{{ $row['desc'] }}</td>
                            <td class="text-right" style="font-weight:700;">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right">TOTAL HARGA POKOK PENJUALAN (HPP) PER UNIT</td>
                        <td class="text-right">Rp {{ number_format($payload['hpp'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>

            {{-- Bagian 3: Penetapan Tarif & Margin --}}
            <p class="section-label">III. Penetapan Harga Katalog Resmi &amp; Skema Royalti BLU</p>
            <div class="grid-3 tabular-nums">
                <div class="box box-teal">
                    <p class="box-lbl">Tarif Katalog B2B</p>
                    <p class="box-val teal">Rp {{ number_format($payload['price_b2b'], 0, ',', '.') }}</p>
                    <p class="box-sub">Per {{ ltrim($payload['rate_unit'], '/ ') }} &bull; Margin +{{ number_format($payload['margin_pct'], 1) }}%</p>
                </div>
                <div class="box">
                    <p class="box-lbl">Tarif Katalog B2C / Publik</p>
                    <p class="box-val">Rp {{ number_format($payload['price_b2c'], 0, ',', '.') }}</p>
                    <p class="box-sub">Berlaku pada etalase publik PNJ Prime</p>
                </div>
                <div class="box">
                    <p class="box-lbl">Margin Neto Per Unit</p>
                    <p class="box-val">Rp {{ number_format($payload['margin_rp'], 0, ',', '.') }}</p>
                    <p class="box-sub">Bebas Retribusi Ganda PP 49/2022</p>
                </div>
            </div>

            <div class="grid-3 tabular-nums">
                <div class="box">
                    <p class="box-lbl">Royalti Inovator (70%)</p>
                    <p class="box-val">Rp {{ number_format($payload['royalty_inovator'], 0, ',', '.') }}</p>
                    <p class="box-sub">Dosen / Mahasiswa Pengusul</p>
                </div>
                <div class="box">
                    <p class="box-lbl">Alokasi Kas UPA-RTPU (15%)</p>
                    <p class="box-val">Rp {{ number_format($payload['royalty_rtpu'], 0, ',', '.') }}</p>
                    <p class="box-sub">Pengembangan Hilirisasi BLU</p>
                </div>
                <div class="box">
                    <p class="box-lbl">Alokasi Lab / Jurusan (15%)</p>
                    <p class="box-val">Rp {{ number_format($payload['royalty_lab'], 0, ',', '.') }}</p>
                    <p class="box-sub">Pemeliharaan Sarana &amp; Lab</p>
                </div>
            </div>

            {{-- Bagian 4: Ketentuan --}}
            <div class="legal-box">
                <strong>Dasar Hukum &amp; Ketentuan Pengesahan:</strong>
                <ol>
                    <li>Penetapan tarif ini mengacu pada SK Direktur Politeknik Negeri Jakarta Nomor 128/2026 tentang Skema Royalti Komersialisasi BLU (70% Inovator / 15% Kas RTPU / 15% Lab) dan PP Nomor 49 Tahun 2022.</li>
                    <li>Harga yang disahkan berlaku efektif sejak tanggal ditetapkan dan langsung terintegrasi ke katalog komersial PNJ Prime untuk layanan B2B maupun B2C dengan skema pembayaran 100% Lunas.</li>
                    <li>Segala perubahan HPP atau tarif wajib melalui pengajuan revisi dan pengesahan ulang oleh Kepala Unit UPA-RTPU PNJ.</li>
                </ol>
            </div>
        </div>

        {{-- Blok Pengesahan Tanda Tangan Digital --}}
        <div class="sig-row">
            <div class="sig-stamp">
                <span class="sig-badge">TERVERIFIKASI OTORISASI DIGITAL &bull; E-OFFICE PNJ PRIME</span>
                <p style="margin:0;">
                    Dokumen SK Tarif ini diterbitkan secara elektronik melalui Portal Pimpinan RTPU PNJ Prime dan berlaku sah tanpa memerlukan tanda tangan basah.
                </p>
                <p class="tabular-nums" style="margin:3px 0 0 0; font-family: ui-monospace, monospace; font-size:8px; color:#64748B;">
                    Dicetak: {{ $printedAt->translatedFormat('d F Y, H:i') }} WIB &bull; ID Produk: #{{ $product->id }} ({{ $product->code }})
                </p>
            </div>

            <div class="sig-box">
                <p style="margin:0;">Ditetapkan di Depok, {{ $printedAt->translatedFormat('d F Y') }}</p>
                <p style="margin:1px 0 0 0; font-weight:700;">Kepala Unit UPA-RTPU PNJ</p>
                <div class="sig-space">
                    <span class="sig-digital">Ditandatangani secara elektronik (TLS 1.3)</span>
                </div>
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
