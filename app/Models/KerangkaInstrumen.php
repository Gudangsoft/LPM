<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KerangkaInstrumen extends Model
{
    use HasFactory;

    protected $table = 'kerangka_instrumen';

    protected $fillable = [
        'kode', 'nama', 'lembaga', 'jenjang', 'tipe_penilaian',
        'skala_min', 'skala_max', 'deskripsi', 'is_active', 'urutan',
    ];

    protected $casts = [
        'skala_min' => 'float',
        'skala_max' => 'float',
        'is_internal' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function butir(): HasMany
    {
        return $this->hasMany(ButirInstrumen::class);
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalAmi::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    /** Kerangka bawaan yang dipakai bila jadwal tidak memilih kerangka. */
    public static function internal(): ?self
    {
        return static::where('is_internal', true)->first();
    }

    public function isKualitatif(): bool
    {
        return $this->tipe_penilaian === 'kualitatif';
    }

    /** "1–4" / "0–100" / "Kualitatif" */
    public function getSkalaLabelAttribute(): string
    {
        if ($this->isKualitatif()) {
            return 'Kualitatif';
        }
        $fmt = fn ($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');

        return $fmt($this->skala_min) . '–' . $fmt($this->skala_max);
    }
}
