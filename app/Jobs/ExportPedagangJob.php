<?php

namespace App\Jobs;

use App\Helpers\PedagangCacheHelper;
use App\Models\Pedagang;
use App\Services\XlsxExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class ExportPedagangJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ?int $pasarId,
        public string $fileName,
        public int $userId
    ) {}

    public function handle(): void
    {
        if (
            preg_match(
                '/\Apedagang_export_' . preg_quote((string) $this->userId, '/') . '_[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\.xlsx\z/',
                $this->fileName
            ) !== 1
        ) {
            throw new RuntimeException('Nama file export pedagang tidak valid.');
        }

        $query = Pedagang::with('pasar:id,nama_pasar')->orderBy('id', 'asc');
        if ($this->pasarId) {
            $query->where('pasar_id', $this->pasarId);
        }

        $headers = [
            'No',
            'Nama',
            'NIK',
            'Alamat Tinggal',
            'Nama Tempat',
            'Jenis Sarana',
            'Ukuran',
            'Tarif per meter (m2)',
            'Total tarif bulanan (Rp)',
            'Jenis Usaha',
            'Titik Kordinat',
            'Alamat Usaha',
            'Keterangan',
            'Pasar'
        ];

        $rows = [];
        $no = 1;
        $query->chunk(500, function ($pedagangs) use (&$rows, &$no) {
            foreach ($pedagangs as $item) {
                $kordinat = ($item->latitude && $item->longitude)
                    ? "{$item->latitude}, {$item->longitude}"
                    : '-';

                $rows[] = [
                    $no++,
                    $item->nama,
                    $item->nik ? "'{$item->nik}" : '-',
                    $item->alamat ?? '-',
                    $item->nama_tempat ?? '-',
                    $item->jenis_sarana ?? '-',
                    $item->ukuran ?? 0,
                    $item->tarif_per_meter ?? 0,
                    $item->tarif_bulanan ?? 0,
                    $item->jenis_usaha ?? '-',
                    $kordinat,
                    $item->alamat_usaha ?? '-',
                    $item->keterangan ?? '-',
                    $item->pasar?->nama_pasar ?? '-'
                ];
            }
        });

        $fullPath = storage_path('app/private/exports/' . $this->fileName);
        $directory = dirname($fullPath);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori export pedagang gagal dibuat.');
        }
        if (! chmod($directory, 0700)) {
            throw new RuntimeException('Direktori export pedagang gagal diamankan.');
        }
        if (! XlsxExportService::create($headers, $rows, $fullPath)) {
            if (is_file($fullPath)) {
                unlink($fullPath);
            }
            throw new RuntimeException('File export pedagang gagal dibuat.');
        }
        if (! chmod($fullPath, 0600)) {
            unlink($fullPath);
            throw new RuntimeException('File export pedagang gagal diamankan.');
        }
    }
}
