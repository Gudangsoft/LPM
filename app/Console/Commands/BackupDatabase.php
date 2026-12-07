<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--keep=14 : Jumlah cadangan terbaru yang disimpan}';

    protected $description = 'Buat cadangan database dan hapus cadangan lama';

    public function handle(DatabaseBackup $backup): int
    {
        if (config('database.default') !== 'mysql') {
            $this->warn('Cadangan otomatis hanya mendukung MySQL; dilewati.');

            return self::SUCCESS;
        }

        $file = $backup->create();
        $dihapus = $backup->prune(max(1, (int) $this->option('keep')));
        $this->info("Cadangan dibuat: {$file}" . ($dihapus ? " ({$dihapus} cadangan lama dihapus)" : ''));

        return self::SUCCESS;
    }
}
