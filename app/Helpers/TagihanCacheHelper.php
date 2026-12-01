<?php

namespace App\Helpers;

use App\Models\TagihanPedagang;
use Illuminate\Support\Facades\Cache;

class TagihanCacheHelper
{
    protected static int $ttl = 60 * 60 * 24 * 7; // 1 minggu
    protected static string $baseKey = 'cache_tagihan';

    protected static function version(): int
    {
        return (int) Cache::get(self::$baseKey . '_version', 1);
    }

    protected static function vKey(string $suffix): string
    {
        return self::$baseKey . ':v' . self::version() . ':' . $suffix;
    }

    public static function invalidate(): void
    {
        Cache::add(self::$baseKey . '_version', 1, self::$ttl);
        Cache::increment(self::$baseKey . '_version');
    }

    /**
     * Ambil ringkasan tagihan & status pembayaran per periode dan pasar (cached).
     *
     * @return array{
     *     total_tagihan: float,
     *     total_dibayar: float,
     *     total_tunggakan: float,
     *     count_lunas: int,
     *     count_sebagian: int,
     *     count_belum_bayar: int,
     *     total_data: int
     * }
     */
    public static function getPeriodeSummary(int $tahun, int $bulan, ?int $pasarId = null): array
    {
        $suffix = "summary_{$tahun}_{$bulan}_" . ($pasarId ?? 'all');

        return Cache::remember(self::vKey($suffix), self::$ttl, function () use ($tahun, $bulan, $pasarId) {
            $query = TagihanPedagang::query()
                ->where('tahun', $tahun)
                ->where('bulan', $bulan);

            if ($pasarId !== null) {
                $query->where('pasar_id', $pasarId);
            }

            $agg = $query->selectRaw("
                COALESCE(SUM(nominal_tagihan), 0) AS total_tagihan,
                COALESCE(SUM(nominal_dibayar), 0) AS total_dibayar,
                SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) AS count_lunas,
                SUM(CASE WHEN status = 'sebagian' THEN 1 ELSE 0 END) AS count_sebagian,
                SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END) AS count_belum_bayar,
                COUNT(*) AS total_data
            ")->first();

            $totalTagihan = (float) ($agg->total_tagihan ?? 0);
            $totalDibayar = (float) ($agg->total_dibayar ?? 0);

            return [
                'total_tagihan'     => $totalTagihan,
                'total_dibayar'     => $totalDibayar,
                'total_tunggakan'   => max(0.0, $totalTagihan - $totalDibayar),
                'count_lunas'       => (int) ($agg->count_lunas ?? 0),
                'count_sebagian'    => (int) ($agg->count_sebagian ?? 0),
                'count_belum_bayar' => (int) ($agg->count_belum_bayar ?? 0),
                'total_data'        => (int) ($agg->total_data ?? 0),
            ];
        });
    }

    public static function refreshAll(): void
    {
        self::invalidate();
    }
}

