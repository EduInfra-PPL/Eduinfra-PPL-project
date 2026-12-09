<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Model DisputeTicket - Tabel dispute_tickets (Domain 5 — Entitas 15 PRD / PBI-15).
 * Mengelola tiket pengaduan dugaan fraud, bukti forensik digital, status investigasi,
 * dan protokol penindakan darurat (freeze escrow, SP-1, blacklist, eskalasi Irjen).
 */
class DisputeTicket extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'Open';
    public const STATUS_UNDER_INVESTIGATION = 'Under_Investigation';
    public const STATUS_RESOLVED = 'Resolved';
    public const STATUS_DISMISSED = 'Dismissed';

    public const STATUSES = [
        self::STATUS_OPEN => 'Terbuka (Open)',
        self::STATUS_UNDER_INVESTIGATION => 'Dalam Investigasi',
        self::STATUS_RESOLVED => 'Selesai (Resolved)',
        self::STATUS_DISMISSED => 'Ditutup / Gugur (Dismissed)',
    ];

    public const RISK_KRITIS = 'kritis';
    public const RISK_TINGGI = 'tinggi';
    public const RISK_SEDANG = 'sedang';

    public const RISK_LEVELS = [
        self::RISK_KRITIS => 'Kritis',
        self::RISK_TINGGI => 'Tinggi',
        self::RISK_SEDANG => 'Sedang',
    ];

    public const VIOLATION_TYPES = [
        'deviasi_sni' => [
            'label' => 'Deviasi Mutu Material SNI (Sub-standard)',
            'desc' => 'Penurunan spesifikasi material konstruksi atau ketebalan di bawah standar SNI.',
        ],
        'markup_rab' => [
            'label' => 'Mark-up Volume Fisik & Selisih RAB',
            'desc' => 'Volume pekerjaan terpasang lebih rendah dari tagihan termin atau RAB definitif.',
        ],
        'fake_gps' => [
            'label' => 'Fake GPS & EXIF Timestamp Spoofing',
            'desc' => 'Manipulasi koordinat foto dokumentasi di luar radius geofence sekolah (> 250m).',
        ],
        'termin_tanpa_bast' => [
            'label' => 'Pengajuan Termin Tanpa BAST Sah',
            'desc' => 'Penagihan termin dana bantuan tanpa Berita Acara Serah Terima bertanda tangan sah.',
        ],
        'konflik_kepentingan' => [
            'label' => 'Konflik Kepentingan & Subkontraktor Ilegal',
            'desc' => 'Pengalihan paket fisik ke pihak ketiga tanpa izin Pejabat Pembuat Komitmen (PPK).',
        ],
    ];

    protected $table = 'dispute_tickets';

    protected $fillable = [
        'ticket_code',
        'reference_type',
        'reference_id',
        'school_id',
        'project_id',
        'region_id',
        'reporter_id',
        'reporter_label',
        'investigator_id',
        'assigned_team',
        'target_school_name',
        'target_region_name',
        'target_vendor_name',
        'project_value',
        'potential_loss_amount',
        'risk_level',
        'anomaly_score',
        'risk_note',
        'violation_types',
        'indication_title',
        'claim_detail',
        'evidence_summary',
        'evidence_files',
        'integrity_hash',
        'status',
        'handling_stage',
        'next_action_note',
        'verdict',
        'escrow_frozen',
        'sp1_issued',
        'blacklist_recommended',
        'irjen_escalated',
        'audit_trail',
        'resolved_at',
    ];

    protected $casts = [
        'project_value' => 'integer',
        'potential_loss_amount' => 'integer',
        'anomaly_score' => 'integer',
        'violation_types' => 'array',
        'evidence_files' => 'array',
        'audit_trail' => 'array',
        'escrow_frozen' => 'boolean',
        'sp1_issued' => 'boolean',
        'blacklist_recommended' => 'boolean',
        'irjen_escalated' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI ELOQUENT
    |--------------------------------------------------------------------------
    */

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(RepairProject::class, 'project_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function investigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'investigator_id');
    }

    /*
    |--------------------------------------------------------------------------
    | ELOQUENT LOCAL SCOPES (FILTER & PENCARIAN KONSOL PBI-15)
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_OPEN,
            self::STATUS_UNDER_INVESTIGATION,
        ]);
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (! $keyword || trim($keyword) === '') {
            return $query;
        }

        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = '%'.trim($keyword).'%';

        return $query->where(function (Builder $q) use ($term, $operator) {
            $q->where('ticket_code', $operator, $term)
                ->orWhere('indication_title', $operator, $term)
                ->orWhere('claim_detail', $operator, $term)
                ->orWhere('target_school_name', $operator, $term)
                ->orWhere('target_vendor_name', $operator, $term)
                ->orWhere('target_region_name', $operator, $term)
                ->orWhere('reporter_label', $operator, $term);
        });
    }

    public function scopeFilterRisk(Builder $query, ?string $risk): Builder
    {
        if (! $risk || $risk === 'all') {
            return $query;
        }

        return $query->where('risk_level', $risk);
    }

    public function scopeFilterCategory(Builder $query, ?string $category): Builder
    {
        if (! $category || $category === 'all') {
            return $query;
        }

        return $query->whereJsonContains('violation_types', $category);
    }

    public function scopeFilterRegion(Builder $query, ?string $region): Builder
    {
        if (! $region || $region === 'all') {
            return $query;
        }

        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $query->where('target_region_name', $operator, '%'.trim($region).'%');
    }

    public function scopeFilterSegment(Builder $query, ?string $segment): Builder
    {
        return match ($segment) {
            'urgent' => $query->active()->where('risk_level', self::RISK_KRITIS),
            'forensic' => $query->active()->where(function (Builder $q) {
                $q->where('handling_stage', 'like', '%Audit Forensik%')
                    ->orWhere('status', self::STATUS_UNDER_INVESTIGATION);
            }),
            'closed' => $query->whereIn('status', [self::STATUS_RESOLVED, self::STATUS_DISMISSED]),
            default => $query,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER INTEGRITAS & AUDIT TRAIL
    |--------------------------------------------------------------------------
    */

    public static function nextTicketCode(): string
    {
        $year = date('Y');
        $prefix = "FRD-{$year}-";

        $codes = static::query()
            ->where('ticket_code', 'like', "{$prefix}%")
            ->pluck('ticket_code');

        $maxNumber = 0;
        foreach ($codes as $code) {
            if (preg_match('/(\d+)$/', (string) $code, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        do {
            $maxNumber++;
            $candidate = sprintf('%s%03d', $prefix, $maxNumber);
        } while (static::query()->where('ticket_code', $candidate)->exists());

        return $candidate;
    }

    public function computeIntegrityHash(): string
    {
        $payload = json_encode([
            'ticket_code' => $this->ticket_code,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'risk_level' => $this->risk_level,
            'indication_title' => $this->indication_title,
            'claim_detail' => $this->claim_detail,
            'status' => $this->status,
            'escrow_frozen' => $this->escrow_frozen,
            'audit_trail_count' => is_array($this->audit_trail) ? count($this->audit_trail) : 0,
        ]);

        return hash('sha256', (string) $payload);
    }

    public function appendAuditEntry(string $actor, string $action, string $detail): void
    {
        $trail = is_array($this->audit_trail) ? $this->audit_trail : [];
        $timestamp = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB';

        $entryHash = hash('sha256', "{$this->ticket_code}|{$timestamp}|{$actor}|{$action}|{$detail}");

        array_unshift($trail, [
            'timestamp' => $timestamp,
            'actor' => $actor,
            'action' => $action,
            'detail' => $detail,
            'sha256' => substr($entryHash, 0, 16),
        ]);

        $this->audit_trail = $trail;
        $this->integrity_hash = $this->computeIntegrityHash();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getRiskLabelAttribute(): string
    {
        return strtoupper(self::RISK_LEVELS[$this->risk_level] ?? $this->risk_level);
    }
}
