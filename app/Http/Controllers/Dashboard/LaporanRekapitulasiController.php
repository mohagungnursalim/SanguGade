<?php

namespace App\Http\Controllers\Dashboard;

use App\Helpers\PasarsCacheHelper;
use App\Helpers\PedagangCacheHelper;
use App\Helpers\PendapatanCacheHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LaporanRekapitulasiController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $timeframe = (string) $request->query('timeframe', 'bulan');
        if (!in_array($timeframe, ['tahun', 'bulan', 'hari', 'periode'], true)) {
            $timeframe = 'bulan';
        }

        $tahun = (int) ($request->query('tahun') ?: date('Y'));
        $bulan = (int) ($request->query('bulan') ?: date('n'));
        $startDate = (string) ($request->query('start_date') ?: date('Y-m-d', strtotime('-30 days')));
        $endDate = (string) ($request->query('end_date') ?: date('Y-m-d'));

        $requestedPasarId = $request->query('pasar_id');
        $activePasarId = ($user && !$user->hasRole('admin') && $user->pasar_id)
            ? (int) $user->pasar_id
            : (!empty($requestedPasarId) ? (int) $requestedPasarId : null);

        $allPasars = PasarsCacheHelper::getAllPasar();
        $pasarTotals = PasarsCacheHelper::getGlobalTotals($activePasarId);

        $filteredSummary = PendapatanCacheHelper::getFilteredSummary(
            timeframe: $timeframe,
            pasarId: $activePasarId ? (string) $activePasarId : null,
            tahun: $tahun,
            bulan: $bulan,
            startDate: $startDate,
            endDate: $endDate
        );

        $totalPendapatan = (float) ($filteredSummary['total_retribusi'] ?? 0);
        $totalTransaksi = (int) ($filteredSummary['total_transaksi'] ?? 0);
        $pasarStats = $filteredSummary['pasar_stats'] ?? collect();

        $ringkasanPerPasar = $allPasars
            ->when($activePasarId, fn ($c) => $c->where('id', $activePasarId))
            ->map(function ($p) use ($pasarStats) {
                $stat = $pasarStats->get($p->id);
                $p->pendapatan_pasars_count = $stat ? (int) $stat->transaksi_count : 0;
                $p->pendapatan_pasars_sum_jumlah_retribusi = $stat ? (float) $stat->total_nominal : 0.0;
                return $p;
            })
            ->sortByDesc('pendapatan_pasars_sum_jumlah_retribusi')
            ->values();

        $statusPedagang = PedagangCacheHelper::getStatusPedagangStats($activePasarId);
        $jenisUsahaStats = PedagangCacheHelper::getJenisUsahaStats($activePasarId);
        $jenisSaranaStats = PedagangCacheHelper::getJenisSaranaStats($activePasarId);
        $tagihanSummary = class_exists(\App\Helpers\TagihanCacheHelper::class)
            ? \App\Helpers\TagihanCacheHelper::getPeriodeSummary($tahun, $bulan, $activePasarId)
            : null;

        $namaFilterPasar = 'Semua Pasar (Konsolidasi)';
        if ($activePasarId) {
            $selected = $allPasars->firstWhere('id', $activePasarId);
            $namaFilterPasar = $selected ? $selected->nama_pasar : 'Pasar Terpilih';
        }

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $periodeLabel = match ($timeframe) {
            'tahun' => 'Rekapitulasi Tahunan (Semua Tahun)',
            'bulan' => "Bulan {$namaBulan[$bulan]} {$tahun}",
            'hari'  => "Harian — {$namaBulan[$bulan]} {$tahun}",
            'periode' => date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate)),
        };

        $jabatanPenandatangan = ($activePasarId === null && $user && $user->hasRole('admin|opd'))
            ? 'Kepala Bidang Pasar'
            : 'Kepala Pasar';

        return view('dashboard.laporan-rekapitulasi-pdf', [
            'periodeLabel'          => $periodeLabel,
            'namaFilterPasar'       => $namaFilterPasar,
            'totalPendapatan'       => $totalPendapatan,
            'totalTransaksi'        => $totalTransaksi,
            'totalPasar'            => $activePasarId ? 1 : PasarsCacheHelper::getTotalPasar(),
            'pasarTotals'           => $pasarTotals,
            'ringkasanPerPasar'     => $ringkasanPerPasar,
            'statusPedagang'        => $statusPedagang,
            'jenisUsahaStats'       => $jenisUsahaStats,
            'jenisSaranaStats'      => $jenisSaranaStats,
            'tagihanSummary'        => $tagihanSummary,
            'tahun'                 => $tahun,
            'bulanNama'             => $namaBulan[$bulan] ?? (string) $bulan,
            'dicetakOleh'           => $user?->name ?? 'Administrator',
            'tanggalCetak'          => now()->format('d/m/Y H:i'),
            'jabatanPenandatangan'  => $jabatanPenandatangan,
        ]);
    }
}
