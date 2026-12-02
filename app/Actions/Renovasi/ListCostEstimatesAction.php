<?php

namespace App\Actions\Renovasi;

use App\Models\CostEstimate;
use App\Models\FacilityCategory;
use App\Models\RepairProject;

class ListCostEstimatesAction
{
    public const STANDARD_GROUPS = [
        'I. PEKERJAAN PERSIAPAN & PEMBONGKARAN',
        'II. PEKERJAAN STRUKTUR RANGKA ATAP & DINDING (SNI)',
        'III. PEKERJAAN SANITASI MCK & AIR BERSIH',
        'IV. FINISHING & KELISTRIKAN RUANG KELAS',
    ];

    public function execute(?string $projectIdentifier, array $filters): array
    {
        $search = $filters['search'] ?? null;
        $group = $filters['group'] ?? null;
        $status = $filters['status'] ?? null;

        $allProjects = RepairProject::with(['school.region', 'vendor'])
            ->latest('id')
            ->get();

        $project = null;
        if ($projectIdentifier) {
            $projectQuery = RepairProject::with([
                'school.region',
                'damageReport.category',
                'vendor',
                'milestones',
                'costEstimates.facilityCategory',
            ]);

            $project = is_numeric($projectIdentifier)
                ? $projectQuery->where('id', (int) $projectIdentifier)->first()
                : $projectQuery->where('project_code', $projectIdentifier)->first();
        }

        if (! $project && $allProjects->isNotEmpty()) {
            $project = RepairProject::with([
                'school.region',
                'damageReport.category',
                'vendor',
                'milestones',
                'costEstimates.facilityCategory',
            ])->find($allProjects->first()->id);
        }

        $filteredItems = collect();
        $allProjectItems = collect();
        $groupedItems = collect();
        $availableGroups = collect(self::STANDARD_GROUPS);
        $auditLogs = collect();

        $plafonBudget = 0.0;
        $approvedTotal = 0.0;
        $inputTotal = 0.0;
        $remainingBudget = 0.0;
        $usagePct = 0.0;
        $approvedCount = 0;
        $pendingCount = 0;
        $rejectedCount = 0;
        $totalItemCount = 0;
        $compliancePct = 0.0;

        if ($project) {
            $allProjectItems = $project->costEstimates;
            $filteredItems = CostEstimate::with('facilityCategory')
                ->where('project_id', $project->id)
                ->search($search)
                ->filterGroup($group)
                ->filterStatus($status)
                ->orderBy('category_group')
                ->orderBy('item_code')
                ->orderBy('id')
                ->get();

            $groupedItems = $filteredItems->groupBy(fn (CostEstimate $item) => $item->category_group ?: 'LAIN-LAIN')
                ->map(function ($items, $groupName) {
                    return [
                        'name' => $groupName,
                        'count' => $items->count(),
                        'subtotal' => (float) $items->sum('total_price'),
                        'items' => $items,
                    ];
                });

            $availableGroups = $allProjectItems->pluck('category_group')
                ->filter()
                ->merge(self::STANDARD_GROUPS)
                ->unique()
                ->values();

            $plafonBudget = (float) $project->budget_allocated;
            $approvedItems = $allProjectItems->filter(fn (CostEstimate $i) => $i->normalized_status === 'Approved');
            $pendingItems = $allProjectItems->filter(fn (CostEstimate $i) => $i->normalized_status === 'Pending');
            $rejectedItems = $allProjectItems->filter(fn (CostEstimate $i) => $i->normalized_status === 'Rejected');

            $approvedTotal = (float) $approvedItems->sum('total_price');
            $inputTotal = (float) $allProjectItems->sum('total_price');
            $remainingBudget = $plafonBudget - $inputTotal;
            $usagePct = $plafonBudget > 0 ? round(($inputTotal / $plafonBudget) * 100, 1) : 0.0;

            $approvedCount = $approvedItems->count();
            $pendingCount = $pendingItems->count();
            $rejectedCount = $rejectedItems->count();
            $totalItemCount = $allProjectItems->count();
            $compliancePct = $totalItemCount > 0 ? round(($approvedCount / $totalItemCount) * 100, 1) : 0.0;

            $auditLogs = $allProjectItems
                ->sortByDesc('updated_at')
                ->take(5)
                ->values();
        }

        $isFullyApproved = $totalItemCount > 0 && $pendingCount === 0 && $rejectedCount === 0;
        $authStatusTitle = $isFullyApproved
            ? 'Terverifikasi PPK'
            : ($rejectedCount > 0 ? 'Perlu Revisi RAB' : 'Dalam Telaah PPK');

        $kpis = [
            'approved_budget' => [
                'val' => 'Rp ' . number_format($approvedTotal > 0 ? $approvedTotal : $plafonBudget, 0, ',', '.'),
                'sub' => $plafonBudget > 0 && $approvedTotal <= $plafonBudget
                    ? 'Sesuai Plafon Pagu Proyek'
                    : 'Melebihi Plafon Awal',
                'pct' => $plafonBudget > 0 ? min(100, round(($approvedTotal / $plafonBudget) * 100, 1)) : 100,
            ],
            'input_total' => [
                'val' => 'Rp ' . number_format($inputTotal, 0, ',', '.'),
                'count_label' => "{$totalItemCount} Line Items terdaftar",
                'remaining_label' => $remainingBudget >= 0
                    ? 'Sisa: Rp ' . number_format($remainingBudget, 0, ',', '.')
                    : 'Selisih: +Rp ' . number_format(abs($remainingBudget), 0, ',', '.'),
                'over_budget' => $remainingBudget < 0,
                'pct' => min(100, max(0, $usagePct)),
            ],
            'compliance' => [
                'val' => $compliancePct . '%',
                'sub' => "{$approvedCount} dari {$totalItemCount} Item Disetujui",
                'badge' => $isFullyApproved ? 'Toleransi Terpenuhi' : "{$pendingCount} Menunggu Telaah",
            ],
            'authorization' => [
                'val' => $authStatusTitle,
                'sub' => $project ? ($project->lpjk_surveyor) : 'Belum Ada Proyek',
                'badge' => $isFullyApproved ? 'Siap Otorisasi Escrow' : 'Perlu Kunci RAB',
                'ready' => $isFullyApproved,
            ],
        ];

        $categories = FacilityCategory::where('is_enabled', true)
            ->orderByDesc('urgency_weight')
            ->orderBy('name')
            ->get();

        $totalRabItemsGlobal = CostEstimate::count();

        return compact(
            'project',
            'allProjects',
            'groupedItems',
            'filteredItems',
            'availableGroups',
            'categories',
            'kpis',
            'auditLogs',
            'plafonBudget',
            'approvedTotal',
            'inputTotal',
            'remainingBudget',
            'usagePct',
            'approvedCount',
            'pendingCount',
            'rejectedCount',
            'totalItemCount',
            'isFullyApproved',
            'totalRabItemsGlobal',
            'search',
            'group',
            'status'
        );
    }
}
