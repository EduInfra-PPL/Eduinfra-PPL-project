<?php

namespace Tests\Feature\Renovasi;

use App\Models\CostEstimate;
use App\Models\FacilityCategory;
use App\Models\RepairProject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pbi08CostEstimateRabTest extends TestCase
{
    use DatabaseTransactions;

    private function createAuthenticatedUser(): User
    {
        return User::factory()->create();
    }

    public function test_rab_index_and_project_rab_pages_render_with_filters(): void
    {
        $user = $this->createAuthenticatedUser();
        $project = RepairProject::first();
        $this->assertNotNull($project);

        $response = $this->actingAs($user)->get(route('renovasi.rab'));
        $response->assertStatus(200);
        $response->assertSee('Rincian Anggaran Biaya (RAB)');

        $filtered = $this->actingAs($user)->get(route('renovasi.projects.rab', [
            'id' => $project->project_code,
            'status' => 'approved',
        ]));
        $filtered->assertStatus(200);
        $filtered->assertSee($project->project_code);
    }

    public function test_store_cost_estimate_calculates_total_with_multiplier_and_persists(): void
    {
        $user = $this->createAuthenticatedUser();
        $project = RepairProject::first();
        $category = FacilityCategory::first();
        $this->assertNotNull($project);

        $response = $this->actingAs($user)->post(route('renovasi.rab.store', $project->project_code), [
            'category_group' => 'II. PEKERJAAN STRUKTUR RANGKA ATAP & DINDING (SNI)',
            'facility_category_id' => $category?->id,
            'item_name' => 'Pemasangan Talang Air Galvalume Anti Korosi',
            'specs' => 'Ketebalan 0.40mm SNI untuk ruang kelas 3T.',
            'quantity' => 50,
            'unit' => 'm1',
            'unit_price' => 100000,
            'index_multiplier' => 1.10,
            'approval_status' => 'Approved',
            'revision_note' => 'Input baris RAB pengujian PBI-08.',
        ]);

        $response->assertRedirect(route('renovasi.projects.rab', $project->project_code));

        $estimate = CostEstimate::where('project_id', $project->id)
            ->where('item_name', 'Pemasangan Talang Air Galvalume Anti Korosi')
            ->first();

        $this->assertNotNull($estimate);
        // 50 * 100.000 * 1.10 = 5.500.000
        $this->assertEquals(5500000.0, (float) $estimate->total_price);
        $this->assertEquals('Approved', $estimate->approval_status);
        $this->assertEquals($user->name, $estimate->approved_by);

        // Verify Domain 4 compatibility query still sums Approved cost_estimates cleanly
        $approvedSum = (float) DB::table('cost_estimates')
            ->where('project_id', $project->id)
            ->whereIn('approval_status', ['Approved', 'approved'])
            ->sum('total_price');
        $this->assertGreaterThanOrEqual(5500000.0, $approvedSum);
    }

    public function test_update_and_delete_cost_estimate_recalculate_totals(): void
    {
        $user = $this->createAuthenticatedUser();
        $project = RepairProject::with('costEstimates')->first();
        $this->assertNotNull($project);

        $estimate = $project->costEstimates->first();
        $this->assertNotNull($estimate);

        $updateResponse = $this->actingAs($user)->put(route('renovasi.rab.update', $estimate->id), [
            'item_code' => $estimate->item_code,
            'category_group' => $estimate->category_group ?: 'I. PEKERJAAN PERSIAPAN & PEMBONGKARAN',
            'facility_category_id' => $estimate->facility_category_id,
            'item_name' => 'Revisi Item Pekerjaan RAB SNI',
            'specs' => 'Spesifikasi terbarui sesuai HPS PUPR.',
            'quantity' => 20,
            'unit' => 'm2',
            'unit_price' => 250000,
            'index_multiplier' => 1.05,
            'approval_status' => 'Pending',
            'revision_note' => 'Koreksi volume lapangan.',
        ]);

        $updateResponse->assertRedirect(route('renovasi.projects.rab', $project->project_code));

        $estimate->refresh();
        $this->assertEquals('Revisi Item Pekerjaan RAB SNI', $estimate->item_name);
        // 20 * 250.000 * 1.05 = 5.250.000
        $this->assertEquals(5250000.0, (float) $estimate->total_price);
        $this->assertEquals('Pending', $estimate->approval_status);

        // Lock / Approve All
        $approveResponse = $this->actingAs($user)->post(route('renovasi.rab.approve-all', $project->project_code));
        $approveResponse->assertRedirect(route('renovasi.projects.rab', $project->project_code));
        $this->assertEquals('Approved', $estimate->fresh()->approval_status);

        // Delete item
        $deleteResponse = $this->actingAs($user)->delete(route('renovasi.rab.destroy', $estimate->id));
        $deleteResponse->assertRedirect(route('renovasi.projects.rab', $project->project_code));
        $this->assertDatabaseMissing('cost_estimates', ['id' => $estimate->id]);
    }
}
