<?php

namespace App\Models;

use App\Models\Concerns\RecordsAuditTrail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ButirInstrumen extends Model
{
    use HasFactory;
    use RecordsAuditTrail;

    protected $table = 'butir_instrumen';

    protected $fillable = [
        'kerangka_instrumen_id',
        'standar_mutu_id',
        'kriteria',
        'sasaran_mutu',
        'kode',
        'pertanyaan',
        'indikator',
        'bobot',
        'target',
        'jenis_bukti',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'bobot' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function standarMutu(): BelongsTo
    {
        return $this->belongsTo(StandarMutu::class);
    }

    public function kerangka(): BelongsTo
    {
        return $this->belongsTo(KerangkaInstrumen::class, 'kerangka_instrumen_id');
    }

    /** Nama kelompok butir: Standar Mutu (internal) atau Kriteria (LAM). */
    public function getKelompokAttribute(): string
    {
        if ($this->standarMutu) {
            return trim(($this->standarMutu->kode ? $this->standarMutu->kode . ' — ' : '') . $this->standarMutu->nama);
        }

        return $this->kriteria ?: 'Tanpa kriteria';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }
}
