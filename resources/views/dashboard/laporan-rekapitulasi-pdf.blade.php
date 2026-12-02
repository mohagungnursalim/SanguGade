<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekapitulasi Sangu Gade - {{ $periodeLabel }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            color: #111827;
            background: #f3f4f6;
            margin: 0;
            padding: 20px;
            font-size: 11px;
            line-height: 1.45;
        }

        .sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 18px 22px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        }

        .no-print {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .btn {
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary {
            background: #059669;
            color: #ffffff;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        /* Kop Dinas */
        .kop-dinas {
            text-align: center;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .kop-dinas .instansi-atas {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .kop-dinas .instansi-utama {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            margin: 2px 0;
        }

        .kop-dinas .instansi-alamat {
            font-size: 10px;
            color: #4b5563;
        }

        .doc-title {
            text-align: center;
            margin-bottom: 14px;
        }

        .doc-title h1 {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            text-decoration: underline;
        }

        .meta-grid {
            width: 100%;
            margin-bottom: 14px;
            font-size: 10.5px;
        }

        .meta-grid td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }

        .kpi-box {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 8px 10px;
            background: #f9fafb;
        }

        .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            font-weight: 700;
            color: #4b5563;
        }

        .kpi-value {
            font-size: 12.5px;
            font-weight: 800;
            color: #111827;
            margin-top: 2px;
        }

        .kpi-sub {
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }

        .section-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            color: #065f46;
            border-left: 3px solid #059669;
            padding-left: 8px;
            margin: 14px 0 8px 0;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 10px;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
        }

        table.data-table th {
            background: #ecfdf5;
            color: #065f46;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9.5px;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: 700; }

        .ttd-wrap {
            margin-top: 24px;
            display: flex;
            justify-content: flex-end;
        }

        .ttd-box {
            width: 220px;
            text-align: center;
            font-size: 10.5px;
        }

        .ttd-space {
            height: 54px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .sheet {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn btn-secondary" onclick="window.close()">Tutup</button>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        {{-- Kop Dinas Resmi --}}
        <div class="kop-dinas">
            <div class="instansi-atas">Pemerintah Daerah — Sistem Informasi Pengelolaan Pasar</div>
            <div class="instansi-utama">Dinas Perdagangan dan Pengelolaan Pasar (Sangu Gade)</div>
            <div class="instansi-alamat">Laporan Resmi Rekapitulasi Pendapatan Retribusi (SSRD) &amp; Data Pedagang Pasar</div>
        </div>

        <div class="doc-title">
            <h1>Laporan Rekapitulasi Pengelolaan Pasar</h1>
        </div>

        <table class="meta-grid">
            <tr>
                <td width="18%"><strong>Periode Laporan</strong></td>
                <td width="32%">: {{ $periodeLabel }}</td>
                <td width="18%"><strong>Tanggal Cetak</strong></td>
                <td width="32%">: {{ $tanggalCetak }}</td>
            </tr>
            <tr>
                <td><strong>Cakupan Pasar</strong></td>
                <td>: {{ $namaFilterPasar }}</td>
                <td><strong>Dicetak Oleh</strong></td>
                <td>: {{ $dicetakOleh }}</td>
            </tr>
        </table>

        {{-- 1. Metrik Utama Dashboard --}}
        <div class="kpi-grid">
            <div class="kpi-box">
                <div class="kpi-label">Total Retribusi (SSRD)</div>
                <div class="kpi-value">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ number_format($totalTransaksi) }} transaksi</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Pasar Dipantau</div>
                <div class="kpi-value">{{ $totalPasar }} Pasar</div>
                <div class="kpi-sub">{{ $namaFilterPasar }}</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Pedagang Aktif / Keluar</div>
                <div class="kpi-value">{{ number_format(array_sum($statusPedagang['aktif'] ?? [0])) }} / {{ number_format(array_sum($statusPedagang['keluar'] ?? [0])) }}</div>
                <div class="kpi-sub">Retensi keluar 30 hari</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Luas Lahan &amp; Sarana</div>
                <div class="kpi-value">{{ number_format($pasarTotals->total_luas ?? 0) }} m²</div>
                <div class="kpi-sub">{{ number_format($pasarTotals->total_baik ?? 0) }} unit kondisi baik</div>
            </div>
        </div>

        {{-- 2. Rekapitulasi Pendapatan Pasar (SSRD) --}}
        <div class="section-title">1. Rekapitulasi Pendapatan Retribusi Pasar (SSRD)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%" class="text-center">No</th>
                    <th>Nama Pasar</th>
                    <th>Kecamatan</th>
                    <th class="text-center">Operasional</th>
                    <th class="text-center">Jumlah SSRD</th>
                    <th class="text-right">Total Penerimaan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ringkasanPerPasar as $idx => $p)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-bold">{{ $p->nama_pasar }}</td>
                    <td>{{ $p->kecamatan }}</td>
                    <td class="text-center">{{ ucfirst($p->status_pasar ?? 'harian') }}</td>
                    <td class="text-center">{{ number_format($p->pendapatan_pasars_count ?? 0) }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($p->pendapatan_pasars_sum_jumlah_retribusi ?? 0, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center">Tidak ada data pendapatan pasar.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" class="text-right">Total Keseluruhan</th>
                    <th class="text-center">{{ number_format($totalTransaksi) }}</th>
                    <th class="text-right">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>

        {{-- 3. Rekapitulasi Pedagang per Pasar --}}
        <div class="section-title">2. Rekapitulasi Pedagang per Pasar (Aktif & Keluar)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%" class="text-center">No</th>
                    <th>Nama Pasar</th>
                    <th class="text-right">Pedagang Aktif</th>
                    <th class="text-right">Pedagang Keluar (≤ 30 Hari)</th>
                    <th class="text-right">Total Terdata</th>
                </tr>
            </thead>
            <tbody>
                @foreach (($statusPedagang['labels'] ?? []) as $i => $namaPasar)
                @php
                    $aktif = $statusPedagang['aktif'][$i] ?? 0;
                    $keluar = $statusPedagang['keluar'][$i] ?? 0;
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="font-bold">{{ $namaPasar }}</td>
                    <td class="text-right">{{ number_format($aktif) }}</td>
                    <td class="text-right">{{ number_format($keluar) }}</td>
                    <td class="text-right font-bold">{{ number_format($aktif + $keluar) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        {{-- 4. Ringkasan Tagihan Retribusi Periode --}}
        @if ($tagihanSummary)
        <div class="section-title">3. Ringkasan Status Tagihan Retribusi ({{ $bulanNama }} {{ $tahun }})</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-right">Total Tagihan</th>
                    <th class="text-right">Sudah Terbayar</th>
                    <th class="text-right">Total Tunggakan</th>
                    <th class="text-center">Lunas</th>
                    <th class="text-center">Sebagian</th>
                    <th class="text-center">Belum Bayar</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-right font-bold">Rp {{ number_format($tagihanSummary['total_tagihan'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($tagihanSummary['total_dibayar'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($tagihanSummary['total_tunggakan'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ $tagihanSummary['count_lunas'] }}</td>
                    <td class="text-center">{{ $tagihanSummary['count_sebagian'] }}</td>
                    <td class="text-center">{{ $tagihanSummary['count_belum_bayar'] }}</td>
                </tr>
            </tbody>
        </table>
        @endif

        {{-- Tanda Tangan --}}
        <div class="ttd-wrap">
            <div class="ttd-box">
                <div>Mengetahui,</div>
                <div class="font-bold">Kepala Dinas / Pengelola Pasar</div>
                <div class="ttd-space"></div>
                <div class="font-bold">( ___________________________ )</div>
            </div>
        </div>
    </div>
</body>
</html>
