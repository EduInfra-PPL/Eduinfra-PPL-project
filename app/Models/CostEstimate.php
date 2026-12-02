<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostEstimate extends Model
{
    use HasFactory;

    protected $table = 'cost_estimates';

    protected $fillable = [
        'project_id',
        'facility_category_id',
        'item_code',
        'category_group',
        'item_name',
        'specs',
        'unit',
        'quantity',
        'unit_price',
        'index_multiplier',
        'total_price',
        'approval_status',
        'revision_note',
        'approved_by',
        'is_completed',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'index_multiplier' => 'float',
        'total_price' => 'float',
        'is_completed' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(RepairProject::class, 'project_id');
    }

    public function facilityCategory(): BelongsTo
    {
        return $this->belongsTo(FacilityCategory::class, 'facility_category_id');
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (! $keyword) {
            return $query;
        }

        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $query->where(function (Builder $q) use ($keyword, $operator) {
            $q->where('item_code', $operator, "%{$keyword}%")
                ->orWhere('item_name', $operator, "%{$keyword}%")
                ->orWhere('specs', $operator, "%{$keyword}%")
                ->orWhere('category_group', $operator, "%{$keyword}%")
                ->orWhereHas('facilityCategory', function (Builder $cq) use ($keyword, $operator) {
                    $cq->where('name', $operator, "%{$keyword}%")
                        ->orWhere('sub_category', $operator, "%{$keyword}%");
                });
        });
    }

    public function scopeFilterGroup(Builder $query, ?string $group): Builder
    {
        if (! $group || $group === 'all') {
            return $query;
        }

        return $query->where('category_group', $group);
    }

    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        if (! $status || $status === 'all') {
            return $query;
        }

        return match (strtolower($status)) {
            'approved' => $query->whereIn('approval_status', ['Approved', 'approved']),
            'pending' => $query->whereIn('approval_status', ['Pending', 'pending', 'Draft', 'draft']),
            'rejected' => $query->whereIn('approval_status', ['Rejected', 'rejected']),
            default => $query->where('approval_status', $status),
        };
    }

    public function getNormalizedStatusAttribute(): string
    {
        return match (strtolower((string) $this->approval_status)) {
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default => 'Pending',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->normalized_status) {
            'Approved' => 'Disetujui PUPR',
            'Rejected' => 'Perlu Revisi Harga',
            default => 'Menunggu Telaah',
        };
    }

    public function getEffectiveUnitPriceAttribute(): float
    {
        $multiplier = (float) ($this->index_multiplier ?: 1.00);

        return round((float) $this->unit_price * $multiplier, 0);
    }

    public function getFormattedUnitPriceAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->unit_price, 0, ',', '.');
    }

    public function getFormattedEffectiveUnitPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->effective_unit_price, 0, ',', '.');
    }

    public function getFormattedTotalPriceAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->total_price, 0, ',', '.');
    }
}
