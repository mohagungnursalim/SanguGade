<?php

namespace App\Jobs;

use App\Helpers\PedagangCacheHelper;
use App\Imports\PedagangImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Throwable;

class ImportPedagangJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // Timeout 10 menit untuk data ribuan

    public function __construct(
        public string $filePath,
        public string $fileExtension,
        public ?int $userPasarId,
        public bool $isAdmin
    ) {}

    public function handle(): void
    {
        $disk = Storage::disk('local');

        if (!$disk->exists($this->filePath)) {
            throw new RuntimeException('File terenkripsi untuk import pedagang tidak ditemukan.');
        }

        if (! in_array($this->fileExtension, ['xlsx', 'xls', 'csv'], true)) {
            throw new RuntimeException('Ekstensi file import pedagang tidak valid.');
        }

        $temporaryPath = null;
        try {
            $contents = Crypt::decryptString($disk->get($this->filePath));
            $temporaryPath = tempnam(sys_get_temp_dir(), 'pedagang-import-');
            if ($temporaryPath === false) {
                throw new RuntimeException('File sementara import pedagang gagal dibuat.');
            }

            $importPath = $temporaryPath . '.' . $this->fileExtension;
            if (! rename($temporaryPath, $importPath)) {
                throw new RuntimeException('File sementara import pedagang gagal disiapkan.');
            }
            $temporaryPath = $importPath;

            if (file_put_contents($temporaryPath, $contents, LOCK_EX) !== strlen($contents)) {
                throw new RuntimeException('File sementara import pedagang gagal ditulis.');
            }

            Excel::import(
                new PedagangImport($this->userPasarId, $this->isAdmin),
                $temporaryPath
            );

            $disk->delete($this->filePath);
            PedagangCacheHelper::refreshAll();
            Log::info('ImportPedagangJob: File import pedagang selesai diproses.');
        } catch (Throwable $exception) {
            Log::error('ImportPedagangJob: Import pedagang gagal.', [
                'exception' => $exception::class,
            ]);
            throw $exception;
        } finally {
            if ($temporaryPath !== null && is_file($temporaryPath) && ! unlink($temporaryPath)) {
                Log::critical('ImportPedagangJob: File sementara plaintext gagal dihapus.');
                throw new RuntimeException('File sementara import pedagang gagal dibersihkan.');
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        Storage::disk('local')->delete($this->filePath);
        Log::error('ImportPedagangJob: Import pedagang gagal setelah seluruh percobaan.');
    }
}
