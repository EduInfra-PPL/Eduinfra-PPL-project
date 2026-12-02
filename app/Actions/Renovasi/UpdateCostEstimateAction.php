<?php

namespace App\Actions\Renovasi;

use App\Models\CostEstimate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UpdateCostEstimateAction
{
    public function execute(CostEstimate $estimate, array $data): CostEstimate
    {
        return DB::transaction(function () use ($estimate, $data) {
            $quantity = (float) $data['quantity'];
            $unitPrice = (float) $data['unit_price'];
            $multiplier = (float) ($data['index_multiplier'] ?? 1.00);
            $totalPrice = round($quantity * $unitPrice * $multiplier, 0);

            $approvalStatus = $data['approval_status'] ?? $estimate->normalized_status;
            $approvedBy = $approvalStatus === 'Approved'
                ? (Auth::user()?->name ?? $estimate->approved_by ?? 'Verifier Dinas Pendidikan')
                : null;

            $estimate->update([
                'item_code' => ! empty($data['item_code']) ? $data['item_code'] : $estimate->item_code,
                'category_group' => $data['category_group'],
                'facility_category_id' => $data['facility_category_id'] ?? $estimate->facility_category_id,
                'item_name' => $data['item_name'],
                'specs' => $data['specs'] ?? null,
                'unit' => $data['unit'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'index_multiplier' => $multiplier,
                'total_price' => $totalPrice,
                'approval_status' => $approvalStatus,
                'revision_note' => ($data['revision_note'] ?? null) ?: 'Pembaruan volume/harga satuan baris RAB.',
                'approved_by' => $approvedBy,
            ]);

            $project = $estimate->project()->with('costEstimates')->first();
            if ($project) {
                $approvedSum = (float) $project->costEstimates
                    ->filter(fn (CostEstimate $e) => $e->normalized_status === 'Approved')
                    ->sum('total_price');

                $effectiveBudget = $approvedSum > 0 ? $approvedSum : (float) $project->budget_allocated;

                $project->update([
                    'budget_spent' => round($effectiveBudget * ((float) $project->progress_pct / 100), 0),
                ]);
            }

            return $estimate->fresh(['facilityCategory', 'project']);
        });
    }
}
