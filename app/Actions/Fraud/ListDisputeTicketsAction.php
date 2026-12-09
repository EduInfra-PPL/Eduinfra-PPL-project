<?php

namespace App\Actions\Fraud;

use App\Enums\UserRole;
use App\Models\DisputeTicket;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Mengambil daftar tiket investigasi dugaan fraud beserta metrik KPI & filter konsol PBI-15.
 */
class ListDisputeTicketsAction
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(array $filters = [], int $perPage = 10): array
    {
        $segment = (string) ($filters['segment'] ?? 'all');
        $risk = (string) ($filters['risk'] ?? 'all');
        $category = (string) ($filters['category'] ?? 'all');
        $region = (string) ($filters['region'] ?? 'all');
        $search = $filters['fraud_q'] ?? null;

        /** @var LengthAwarePaginator $tickets */
        $tickets = DisputeTicket::query()
            ->with(['school.region', 'project.vendor', 'reporter', 'investigator'])
            ->filterSegment($segment)
            ->filterRisk($risk)
            ->filterCategory($category)
            ->filterRegion($region)
            ->search($search)
            ->orderByRaw("CASE risk_level WHEN 'kritis' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'fraud_page')
            ->withQueryString();

        $activeBase = DisputeTicket::query()->active();

        $stats = [
            'total_all' => DisputeTicket::query()->count(),
            'active_count' => (clone $activeBase)->count(),
            'urgent_count' => (clone $activeBase)->where('risk_level', DisputeTicket::RISK_KRITIS)->count(),
            'forensic_count' => (clone $activeBase)->where(function ($q) {
                $q->where('handling_stage', 'like', '%Audit Forensik%')
                    ->orWhere('status', DisputeTicket::STATUS_UNDER_INVESTIGATION);
            })->count(),
            'closed_count' => DisputeTicket::query()->whereIn('status', [
                DisputeTicket::STATUS_RESOLVED,
                DisputeTicket::STATUS_DISMISSED,
            ])->count(),
            'kritis_count' => (clone $activeBase)->where('risk_level', DisputeTicket::RISK_KRITIS)->count(),
            'tinggi_count' => (clone $activeBase)->where('risk_level', DisputeTicket::RISK_TINGGI)->count(),
            'sedang_count' => (clone $activeBase)->where('risk_level', DisputeTicket::RISK_SEDANG)->count(),
            'frozen_count' => (clone $activeBase)->where('escrow_frozen', true)->count(),
            'irjen_count' => (clone $activeBase)->where('irjen_escalated', true)->count(),
        ];

        $regions = DisputeTicket::query()
            ->whereNotNull('target_region_name')
            ->distinct()
            ->orderBy('target_region_name')
            ->pluck('target_region_name');

        /** @var Collection<int, User> $investigators */
        $investigators = User::query()
            ->where('is_verified', true)
            ->whereIn('role_enum', [UserRole::AuditorRelawan->value, UserRole::AdminDinas->value])
            ->orderBy('name')
            ->get(['id', 'name', 'role_enum']);

        $watchdogAlert = DisputeTicket::query()
            ->active()
            ->where('risk_level', DisputeTicket::RISK_KRITIS)
            ->latest('created_at')
            ->first();

        return [
            'tickets' => $tickets,
            'fraudStats' => $stats,
            'fraudRegions' => $regions,
            'investigators' => $investigators,
            'watchdogAlert' => $watchdogAlert,
            'fraudFilters' => [
                'segment' => $segment,
                'risk' => $risk,
                'category' => $category,
                'region' => $region,
                'fraud_q' => $search,
            ],
        ];
    }
}
