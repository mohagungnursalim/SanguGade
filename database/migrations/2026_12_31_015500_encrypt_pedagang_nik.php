<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedagangs', function (Blueprint $table) {
            $table->text('nik')->nullable()->change();
        });

        DB::table('pedagangs')
            ->select(['id', 'nik'])
            ->whereNotNull('nik')
            ->where('nik', '<>', '')
            ->orderBy('id')
            ->chunk(100, function ($pedagangs): void {
                foreach ($pedagangs as $pedagang) {
                    try {
                        Crypt::decryptString($pedagang->nik);
                    } catch (DecryptException) {
                        if ($this->looksLikeEncryptedPayload($pedagang->nik)) {
                            throw new RuntimeException(
                                'NIK terlihat terenkripsi dengan APP_KEY berbeda. Pulihkan APP_KEY yang sesuai sebelum menjalankan migrasi.'
                            );
                        }

                        DB::table('pedagangs')
                            ->where('id', $pedagang->id)
                            ->update(['nik' => Crypt::encryptString($pedagang->nik)]);
                    }
                }
            });
    }

    public function down(): void
    {
        DB::table('pedagangs')
            ->select(['id', 'nik'])
            ->whereNotNull('nik')
            ->where('nik', '<>', '')
            ->orderBy('id')
            ->chunk(100, function ($pedagangs): void {
                foreach ($pedagangs as $pedagang) {
                    try {
                        $plainNik = Crypt::decryptString($pedagang->nik);
                    } catch (DecryptException) {
                        if ($this->looksLikeEncryptedPayload($pedagang->nik)) {
                            throw new RuntimeException(
                                'NIK terlihat terenkripsi dengan APP_KEY berbeda. Pulihkan APP_KEY yang sesuai sebelum membatalkan migrasi.'
                            );
                        }

                        continue;
                    }

                    DB::table('pedagangs')
                        ->where('id', $pedagang->id)
                        ->update(['nik' => $plainNik]);
                }
            });

        Schema::table('pedagangs', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->change();
        });
    }

    private function looksLikeEncryptedPayload(string $value): bool
    {
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'], $payload['mac'])
            && is_string($payload['iv'])
            && is_string($payload['value'])
            && is_string($payload['mac']);
    }
};
