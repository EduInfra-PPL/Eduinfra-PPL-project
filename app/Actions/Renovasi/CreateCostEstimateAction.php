<?php

namespace App\Actions\Renovasi;

use App\Models\CostEstimate;
use App\Models\RepairProject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateCostEstimateAction
{
    public function execute(RepairProject $project, array $data): CostEstimate
    {
        return DB::transaction(function () use ($project, $data) {
            $quantity = (float) $data['quantity'];
            $unitPrice = (float) $data['unit_price'];
            $multiplier = (float) ($data['index_multiplier'] ?? 1.00);
            $totalPrice = round($quantity * $unitPrice * $multiplier, 0);

            $itemCode = trim((string) ($data['item_code'] ?? ''));
            if ($itemCode === '') {
                $itemCode = $this->generateItemCode($project, $data['category_group']);
            }

            $approvalStatus = $data['approval_status'] ?? 'Pending';
            $approvedBy = $approvalStatus === 'Approved'
                ? (Auth::user()?->name ?? 'Verifier Dinas Pendidikan')
                : null;

            $estimate = CostEstimate::create([
                'project_id' => $project->id,
                'facility_category_id' => $data['facility_category_id'] ?? null,
                'item_code' => $itemCode,
                'category_group' => $data['category_group'],
                'item_name' => $data['item_name'],
                'specs' => $data['specs'] ?? null,
                'unit' => $data['unit'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'index_multiplier' => $multiplier,
                'total_price' => $totalPrice,
                'approval_status' => $approvalStatus,
                'revision_note' => ($data['revision_note'] ?? null) ?: 'Penambahan baris item anggaran RAB baru.',
                'approved_by' => $approvedBy,
                'is_completed' => false,
            ]);

            $this->syncProjectBudget($project);

            return $estimate->fresh('facilityCategory');
        });
    }

    private function generateItemCode(RepairProject $project, string $categoryGroup): string
    {
        $prefix = '1';
        if (str_starts_with($categoryGroup, 'II.')) {
            $prefix = '2';
        } elseif (str_starts_with($categoryGroup, 'III.')) {
            $prefix = '3';
        } elseif (str_starts_with($categoryGroup, 'IV.')) {
            $prefix = '4';
        } elseif (str_starts_with($categoryGroup, 'V.')) {
            $prefix = '5';
        }

        $countInGroup = CostEstimate::where('project_id', $project->id)
            ->where('category_group', $categoryGroup)
            ->count();

        return $prefix . '.' . ($countInGroup + 1);
    }

    private function syncProjectBudget(RepairProject $project): void
    {
        $project->load('costEstimates');
        $approvedSum = (float) $project->costEstimates
            ->filter(fn (CostEstimate $e) => $e->normalized_status === 'Approved')
            ->sum('total_price');

        $effectiveBudget = $approvedSum > 0 ? $approvedSum : (float) $project->budget_allocated;

        $updatePayload = [
            'budget_spent' => round($effectiveBudget * ((float) $project->progress_pct / 100), 0),
        ];

        if ((float) $project->budget_allocated <= 0 && $approvedSum > 0) {
            $updatePayload['budget_allocated'] = $approvedSum;
        }

        $project->update($updatePayload);
    }
}
