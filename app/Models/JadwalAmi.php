<?php

namespace App\Models;

use App\Models\Concerns\RecordsAuditTrail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalAmi extends Model
{
    use HasFactory;
    use RecordsAuditTrail;

    protected $table = 'jadwal_ami';

    protected $fillable = [
        'periode_ami_id',
        'prodi_id',
        'kerangka_instrumen_id',
        'tanggal_audit',
        'waktu_mulai',
        'waktu_selesai',
        'tempat',
        'status',
        'catatan',
    ];

    protected $casts = [
        'tanggal_audit' => 'date',
    ];

    /**
     * Get periode AMI
     */
    public function periodeAmi(): BelongsTo
    {
        return $this->belongsTo(PeriodeAmi::class);
    }

    /**
     * Get prodi
     */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /**
     * Get penugasan auditor
     */
    public function kerangka(): BelongsTo
    {
        return $this->belongsTo(KerangkaInstrumen::class, 'kerangka_instrumen_id');
    }

    /** Kerangka yang dipakai jadwal ini; bila belum dipilih, instrumen internal. */
    public function kerangkaAktif(): ?KerangkaInstrumen
    {
        return $this->kerangka ?? KerangkaInstrumen::internal();
    }

    /**
     * Butir aktif sesuai kerangka jadwal, dikelompokkan per Standar/Kriteria.
     * Tiap grup: object {kode, nama, butir}.
     */
    public function butirUntukAudit(): \Illuminate\Support\Collection
    {
        $kerangka = $this->kerangkaAktif();
        if (! $kerangka) {
            return collect();
        }

        return ButirInstrumen::with('standarMutu')
            ->where('kerangka_instrumen_id', $kerangka->id)
            ->where('is_active', true)
            ->get()
            ->filter(fn ($b) => ! $b->standarMutu || $b->standarMutu->is_active)
            ->sortBy(fn ($b) => sprintf('%06d-%06d-%06d', $b->standarMutu?->urutan ?? 0, $b->urutan, $b->id))
            ->groupBy(fn ($b) => $b->kelompok)
            ->map(fn ($items, $label) => (object) ['kode' => null, 'nama' => $label, 'butir' => $items->values()])
            ->values();
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(PenugasanAmi::class);
    }

    /**
     * Get temuan
     */
    public function temuan(): HasMany
    {
        return $this->hasMany(TemuanAmi::class);
    }

    public function evaluasiDiri()
    {
        return $this->hasOne(EvaluasiDiri::class);
    }

    public function auditButir(): HasMany
    {
        return $this->hasMany(AuditButir::class);
    }

    /**
     * Jadwal where $userId is one of the assigned auditors.
     */
    public function scopeAssignedToUser($query, int $userId)
    {
        return $query->whereHas('penugasan.auditor', fn ($q) => $q->where('user_id', $userId));
    }

    /**
     * Get ketua auditor
     */
    public function ketuaAuditor()
    {
        return $this->penugasan()->where('peran', 'ketua')->first()?->auditor;
    }

    /**
     * Get all assigned auditors
     */
    public function getAuditorsAttribute()
    {
        return $this->penugasan()->with('auditor.user')->get()->pluck('auditor');
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'terjadwal' => 'info',
            'berlangsung' => 'warning',
            'selesai' => 'success',
            'ditunda' => 'secondary',
            'batal' => 'danger',
            default => 'secondary',
        };
    }

    /**
     * Check if audit is upcoming
     */
    public function isUpcoming(): bool
    {
        return $this->tanggal_audit->isFuture() && $this->status === 'terjadwal';
    }

    /**
     * Scope by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for upcoming audits
     */
    public function scopeUpcoming($query)
    {
        return $query->where('tanggal_audit', '>=', now())
                     ->where('status', 'terjadwal')
                     ->orderBy('tanggal_audit');
    }

    /**
     * Scope to only records belonging to a prodi the given user heads (kaprodi_id).
     */
    public function scopeOwnedByKaprodi($query, User $user)
    {
        return $query->whereHas('prodi', fn ($q) => $q->where('kaprodi_id', $user->id));
    }

    /**
     * Get formatted time range
     */
    public function getTimeRangeAttribute(): string
    {
        return "{$this->waktu_mulai} - {$this->waktu_selesai}";
    }

    /**
     * Get total temuan count
     */
    public function getTotalTemuanAttribute(): int
    {
        return $this->temuan()->count();
    }

    /**
     * Get open temuan count
     */
    public function getOpenTemuanAttribute(): int
    {
        return $this->temuan()->where('status', 'open')->count();
    }
}
