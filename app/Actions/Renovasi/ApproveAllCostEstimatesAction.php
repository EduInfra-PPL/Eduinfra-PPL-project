<?php

namespace App\Actions\Renovasi;

use App\Models\CostEstimate;
use App\Models\RepairProject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApproveAllCostEstimatesAction
{
    public function execute(RepairProject $project): array
    {
        return DB::transaction(function () use ($project) {
            $approver = Auth::user()?->name ?? 'Pejabat Pembuat Komitmen (PPK)';

            $updatedCount = CostEstimate::where('project_id', $project->id)
                ->whereNotIn('approval_status', ['Approved', 'approved'])
                ->update([
                    'approval_status' => 'Approved',
                    'approved_by' => $approver,
                    'revision_note' => 'Disetujui & dikunci melalui Finalisasi Anggaran RAB.',
                    'updated_at' => now(),
                ]);

            $totalApproved = (float) CostEstimate::where('project_id', $project->id)
                ->whereIn('approval_status', ['Approved', 'approved'])
                ->sum('total_price');

            if ($totalApproved > 0) {
                $project->update([
                    'budget_allocated' => $totalApproved,
                    'budget_spent' => round($totalApproved * ((float) $project->progress_pct / 100), 0),
                ]);
            }

            return [
                'updated_count' => $updatedCount,
                'total_approved' => $totalApproved,
            ];
        });
    }
}
