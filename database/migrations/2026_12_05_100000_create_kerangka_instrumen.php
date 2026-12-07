<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kerangka_instrumen', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();               // INTERNAL, LAM-TEKNIK-D3, ...
            $table->string('nama');
            $table->string('lembaga');                      // Internal SPMI / LAM PTIP / LAM Teknik / LAMEMBA
            $table->string('jenjang')->nullable();          // D3, D4, Magister Terapan; null = semua
            $table->enum('tipe_penilaian', ['skala', 'kualitatif'])->default('skala');
            $table->decimal('skala_min', 5, 2)->default(0);
            $table->decimal('skala_max', 5, 2)->default(100);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_internal')->default(false); // kerangka bawaan: tidak boleh dihapus
            $table->boolean('is_active')->default(true);
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });

        Schema::table('butir_instrumen', function (Blueprint $table) {
            $table->foreignId('kerangka_instrumen_id')->nullable()->after('id')
                ->constrained('kerangka_instrumen')->restrictOnDelete();
            $table->string('kriteria')->nullable()->after('standar_mutu_id'); // pengelompokan butir LAM
        });

        // Butir LAM dikelompokkan lewat "kriteria", tidak lewat Standar Mutu internal.
        Schema::table('butir_instrumen', function (Blueprint $table) {
            $table->unsignedBigInteger('standar_mutu_id')->nullable()->change();
        });

        Schema::table('jadwal_ami', function (Blueprint $table) {
            $table->foreignId('kerangka_instrumen_id')->nullable()->after('prodi_id')
                ->constrained('kerangka_instrumen')->nullOnDelete();
        });

        // Hanya instrumen internal yang terpasang otomatis. Instrumen LAM ditambahkan
        // kampus sendiri lewat Kelola Kerangka > Tambah dari Preset (config/instrumen_preset.php).
        $now = now();
        $rows = [[
            'kode' => 'INTERNAL', 'nama' => 'Instrumen Internal SPMI', 'lembaga' => 'Internal SPMI',
            'jenjang' => null, 'tipe_penilaian' => 'skala', 'skala_min' => 0, 'skala_max' => 100,
            'deskripsi' => 'Instrumen audit mutu internal berdasarkan Standar Mutu perguruan tinggi.',
            'is_internal' => true, 'urutan' => 0,
        ]];

        DB::table('kerangka_instrumen')->insert(array_map(
            fn ($r) => $r + ['is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            $rows
        ));

        // Butir yang sudah ada otomatis menjadi bagian dari instrumen internal.
        $internalId = DB::table('kerangka_instrumen')->where('kode', 'INTERNAL')->value('id');
        DB::table('butir_instrumen')->update(['kerangka_instrumen_id' => $internalId]);
    }

    public function down(): void
    {
        Schema::table('jadwal_ami', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kerangka_instrumen_id');
        });

        // Butir LAM tidak punya standar_mutu_id; hapus agar kolom bisa dikembalikan ke NOT NULL.
        DB::table('butir_instrumen')->whereNull('standar_mutu_id')->delete();

        Schema::table('butir_instrumen', function (Blueprint $table) {
            $table->unsignedBigInteger('standar_mutu_id')->nullable(false)->change();
            $table->dropConstrainedForeignId('kerangka_instrumen_id');
            $table->dropColumn('kriteria');
        });

        Schema::dropIfExists('kerangka_instrumen');
    }
};
