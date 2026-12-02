<?php

namespace App\Actions\Renovasi;

use App\Models\CostEstimate;
use Illuminate\Support\Facades\DB;

class DeleteCostEstimateAction
{
    public function execute(CostEstimate $estimate): array
    {
        return DB::transaction(function () use ($estimate) {
            $itemName = $estimate->item_name;
            $project = $estimate->project;
            $projectCode = $project?->project_code;

            $estimate->delete();

            if ($project) {
                $project->load('costEstimates');
                $approvedSum = (float) $project->costEstimates
                    ->filter(fn (CostEstimate $e) => $e->normalized_status === 'Approved')
                    ->sum('total_price');

                $effectiveBudget = $approvedSum > 0 ? $approvedSum : (float) $project->budget_allocated;
                $project->update([
                    'budget_spent' => round($effectiveBudget * ((float) $project->progress_pct / 100), 0),
                ]);
            }

            return [
                'item_name' => $itemName,
                'project_code' => $projectCode,
            ];
        });
    }
}
