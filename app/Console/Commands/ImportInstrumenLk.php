<?php

namespace App\Console\Commands;

use App\Models\KerangkaInstrumen;
use App\Services\InstrumenImporter;
use Illuminate\Console\Command;

class ImportInstrumenLk extends Command
{
    protected $signature = 'instrumen:import {kerangka : Kode kerangka, mis. LAM-PTIP-D3} {file : Path berkas Excel}';

    protected $description = 'Impor butir instrumen dari LK asesmen LAM atau template Excel ke sebuah kerangka';

    public function handle(InstrumenImporter $importer): int
    {
        $kerangka = KerangkaInstrumen::where('kode', $this->argument('kerangka'))->first();
        if (! $kerangka || $kerangka->is_internal) {
            $this->error('Kerangka tidak ditemukan atau berupa instrumen internal.');

            return self::FAILURE;
        }

        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("Berkas tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $r = $importer->import($kerangka, $file);
        $this->info("{$kerangka->nama} ({$r['format']}): {$r['dibuat']} baru, {$r['diperbarui']} diperbarui, {$r['dilewati']} dilewati.");

        return self::SUCCESS;
    }
}
