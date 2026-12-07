<?php

namespace Tests\Feature;

use App\Services\DatabaseBackup;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupTest extends TestCase
{
    public function test_perintah_backup_dilewati_dengan_aman_pada_database_selain_mysql(): void
    {
        $this->artisan('db:backup')->expectsOutputToContain('hanya mendukung MySQL')->assertSuccessful();
    }

    public function test_pemangkasan_menyisakan_cadangan_terbaru_saja_di_folder_sementara(): void
    {
        // Folder sementara milik tes ini saja; storage/app/backups yang asli tidak pernah disentuh.
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'backup-uji-' . uniqid();
        File::ensureDirectoryExists($dir);

        $dibuat = [];
        foreach (range(1, 5) as $i) {
            $f = "{$dir}/uji_{$i}.sql";
            File::put($f, '-- uji');
            touch($f, time() - (100 - $i));   // makin besar i = makin baru
            $dibuat[$i] = $f;
        }
        File::put("{$dir}/catatan.txt", 'bukan cadangan');

        $dihapus = (new DatabaseBackup($dir))->prune(2);

        $this->assertSame(3, $dihapus);
        $this->assertFileExists($dibuat[5]);
        $this->assertFileExists($dibuat[4]);
        $this->assertFileDoesNotExist($dibuat[1]);
        $this->assertFileExists("{$dir}/catatan.txt", 'Hanya berkas .sql yang dipangkas.');

        File::deleteDirectory($dir);
    }
}
