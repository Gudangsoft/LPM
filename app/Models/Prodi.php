<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prodi extends Model
{
    use HasFactory;

    protected $table = 'prodi';

    protected $fillable = [
        'kode',
        'kode_siakad',
        'nama',
        'jenjang',
        'fakultas',
        'kaprodi_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the kaprodi (head of study program)
     */
    public function kaprodi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kaprodi_id');
    }

    /**
     * Get accreditations for this prodi
     */
    public function akreditasi(): HasMany
    {
        return $this->hasMany(Akreditasi::class);
    }

    /**
     * Get AMI schedules for this prodi
     */
    public function jadwalAmi(): HasMany
    {
        return $this->hasMany(JadwalAmi::class);
    }

    /**
     * Get DKPS submissions for this prodi
     */
    public function dkpsSubmissions(): HasMany
    {
        return $this->hasMany(DkpsSubmission::class);
    }

    /**
     * Get the latest accreditation
     */
    public function latestAkreditasi()
    {
        return $this->hasOne(Akreditasi::class)->latestOfMany();
    }

    /**
     * Get active accreditation
     */
    public function activeAkreditasi()
    {
        return $this->hasOne(Akreditasi::class)->where('status', 'aktif')->latestOfMany();
    }

    /**
     * Scope for active prodi
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public const JENJANG_BAWAAN = ['D3', 'D4', 'S1', 'S2', 'S3'];

    /** Jenjang bawaan + jenjang custom yang sudah dipakai prodi. Satu sumber untuk semua form/filter. */
    public static function jenjangOptions(): array
    {
        $used = static::query()->whereNotNull('jenjang')->where('jenjang', '!=', '')->distinct()->pluck('jenjang')->all();

        return array_values(array_unique(array_merge(self::JENJANG_BAWAAN, $used)));
    }

    /** Kelas CSS avatar: warna khusus untuk jenjang bawaan, netral untuk custom. */
    public function getJenjangClassAttribute(): string
    {
        return in_array($this->jenjang, self::JENJANG_BAWAAN, true) ? "jj-{$this->jenjang}" : 'jj-custom';
    }

    /**
     * Get full name with jenjang
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->jenjang} - {$this->nama}";
    }
}
