<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('butir_instrumen', function (Blueprint $table) {
            $table->string('sasaran_mutu')->nullable()->after('kriteria'); // Masukan / Proses / Luaran / Dampak
        });
    }

    public function down(): void
    {
        Schema::table('butir_instrumen', function (Blueprint $table) {
            $table->dropColumn('sasaran_mutu');
        });
    }
};
