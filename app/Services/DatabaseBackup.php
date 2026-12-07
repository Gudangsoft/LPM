<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Cadangan database MySQL ke berkas .sql di storage/app/backups. */
class DatabaseBackup
{
    /** @param string|null $dir folder cadangan; null = storage/app/backups (diubah hanya oleh pengujian) */
    public function __construct(private ?string $dir = null)
    {
    }

    public function path(): string
    {
        $path = $this->dir ?? storage_path('app/backups');
        if (! File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }

        return $path;
    }

    /** @return string nama berkas yang dibuat */
    public function create(): string
    {
        $database = config('database.connections.mysql.database');
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';

        $sql = "-- Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n-- Database: {$database}\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach (DB::select('SHOW TABLES') as $table) {
            $name = $table->{'Tables_in_' . $database};
            $create = DB::select("SHOW CREATE TABLE `{$name}`");

            $sql .= "-- Table structure for `{$name}`\nDROP TABLE IF EXISTS `{$name}`;\n" . $create[0]->{'Create Table'} . ";\n\n";

            $rows = DB::table($name)->get();
            if ($rows->isEmpty()) {
                continue;
            }

            $sql .= "-- Data for table `{$name}`\n";
            foreach ($rows as $row) {
                $row = (array) $row;
                $values = array_map(fn ($v) => $v === null ? 'NULL' : "'" . addslashes((string) $v) . "'", $row);
                $sql .= "INSERT INTO `{$name}` (`" . implode('`, `', array_keys($row)) . '`) VALUES (' . implode(', ', $values) . ");\n";
            }
            $sql .= "\n";
        }

        File::put($this->path() . DIRECTORY_SEPARATOR . $filename, $sql . "SET FOREIGN_KEY_CHECKS=1;\n");

        return $filename;
    }

    /** Hapus cadangan lama, sisakan $keep terbaru. @return int jumlah yang dihapus */
    public function prune(int $keep): int
    {
        $files = collect(File::files($this->path()))
            ->filter(fn ($f) => $f->getExtension() === 'sql')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        $hapus = $files->slice($keep);
        $hapus->each(fn ($f) => File::delete($f->getPathname()));

        return $hapus->count();
    }
}
