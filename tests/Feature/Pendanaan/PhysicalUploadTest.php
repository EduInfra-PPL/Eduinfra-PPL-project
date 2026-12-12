<?php

namespace Tests\Feature\Pendanaan;

use App\Models\AidCampaign;
use App\Models\AidContribution;
use App\Models\CostEstimate;
use App\Models\DamageReport;
use App\Models\Disbursement;
use App\Models\FacilityCategory;
use App\Models\Region;
use App\Models\RepairProject;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji Upload Fisik Domain 4 (PBI-11 & PBI-12):
 * Memastikan file fisik PDF/bukti kontribusi tersimpan nyata di disk `public`,
 * terhubung pada tautan unduhan/pratinjau UI, dan tetap utuh saat diunduh kembali.
 */
class PhysicalUploadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_physical_pdf_uploads_for_disbursement_and_tax_invoice_persist_and_expose_links(): void
    {
        $user = User::factory()->create();

        $region = Region::query()->first() ?? Region::query()->create([
            'code' => '9997',
            'name' => 'Kab. Uji Upload Fisik',
            'level' => 'kab',
            'is_3t' => true,
            'is_tertinggal' => true,
            'is_terdepan' => false,
            'is_terluar' => false,
        ]);

        $school = School::query()->first() ?? School::query()->create([
            'region_id' => $region->id,
            'npsn' => '97'.random_int(100000, 999999),
            'name' => 'SDN Uji Upload Fisik',
            'educational_level' => 'SD',
            'address' => 'Jl. Fisik 3T',
            'is_active' => true,
        ]);

        $category = FacilityCategory::query()->first() ?? FacilityCategory::query()->create([
            'name' => 'Ruang Kelas',
            'sub_category' => 'Atap',
            'urgency_weight' => 4,
            'default_unit' => 'Ruang',
            'is_enabled' => true,
        ]);

        $report = DamageReport::query()->create([
            'ticket_num' => 'TKT-PHYS-'.random_int(10000, 99999),
            'school_id' => $school->id,
            'reporter_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Uji Upload Fisik Pencairan',
            'description' => 'Verifikasi fisik penyimpanan berkas PDF.',
            'severity_level' => 4,
            'status' => 'verified',
        ]);

        $project = RepairProject::query()->create([
            'project_code' => 'PRJ-PHYS-'.random_int(10000, 99999),
            'school_id' => $school->id,
            'report_id' => $report->id,
            'title' => 'Proyek Uji Upload Fisik',
            'target_start' => now()->toDateString(),
            'target_end' => now()->addDays(60)->toDateString(),
            'progress_pct' => 25,
            'status' => 'in_progress',
        ]);

        CostEstimate::query()->create([
            'project_id' => $project->id,
            'item_name' => 'Struktur Atap Uji',
            'quantity' => 1,
            'unit_price' => 100_000_000,
            'total_price' => 100_000_000,
            'approval_status' => 'Approved',
        ]);

        $storedPaths = [];

        try {
            $receiptContent = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";
            $receiptFile = UploadedFile::fake()->createWithContent('bap_fisik_t1.pdf', $receiptContent);

            $this->actingAs($user)->post(route('pendanaan.pencairan.store'), [
                'project_id' => $project->id,
                'stage_num' => 1,
                'receipt_file' => $receiptFile,
                'otp_code' => '654321',
            ])->assertRedirect(route('pendanaan.pencairan'));

            $disbursement = Disbursement::query()->where('project_id', $project->id)->firstOrFail();
            $storedPaths[] = $disbursement->receipt_file;

            $this->assertTrue(Storage::disk('public')->exists($disbursement->receipt_file));
            $this->assertSame($receiptContent, Storage::disk('public')->get($disbursement->receipt_file));

            // Unggah fisik e-Faktur susulan
            $taxContent = "%PDF-1.4\n%e-Faktur Fisik\n%%EOF";
            $taxFile = UploadedFile::fake()->createWithContent('efaktur_fisik_t1.pdf', $taxContent);

            $this->actingAs($user)->patch(route('pendanaan.pencairan.tax-invoice', $disbursement->id), [
                'tax_invoice_file' => $taxFile,
            ])->assertRedirect(route('pendanaan.pencairan'));

            $disbursement->refresh();
            $storedPaths[] = $disbursement->tax_invoice_file;

            $this->assertTrue(Storage::disk('public')->exists($disbursement->tax_invoice_file));
            $this->assertSame($taxContent, Storage::disk('public')->get($disbursement->tax_invoice_file));

            // Halaman pencairan menampilkan link file fisik
            $page = $this->actingAs($user)->get(route('pendanaan.pencairan'));
            $page->assertOk();
            $page->assertSee(basename($disbursement->receipt_file));
            $page->assertSee(basename($disbursement->tax_invoice_file));
        } finally {
            foreach (array_filter($storedPaths) as $path) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    public function test_physical_contribution_proof_upload_downloads_real_file_from_wall_of_donors(): void
    {
        $user = User::factory()->create();

        $region = Region::query()->first() ?? Region::query()->create([
            'code' => '9996',
            'name' => 'Kab. Uji Kontribusi Fisik',
            'level' => 'kab',
            'is_3t' => true,
            'is_tertinggal' => true,
            'is_terdepan' => false,
            'is_terluar' => false,
        ]);

        $school = School::query()->first() ?? School::query()->create([
            'region_id' => $region->id,
            'npsn' => '96'.random_int(100000, 999999),
            'name' => 'SDN Uji Kontribusi Fisik',
            'educational_level' => 'SD',
            'address' => 'Jl. CSR 3T',
            'is_active' => true,
        ]);

        $category = FacilityCategory::query()->first() ?? FacilityCategory::query()->create([
            'name' => 'Sanitasi',
            'sub_category' => 'MCK',
            'urgency_weight' => 4,
            'default_unit' => 'Unit',
            'is_enabled' => true,
        ]);

        $report = DamageReport::query()->create([
            'ticket_num' => 'TKT-CSR-'.random_int(10000, 99999),
            'school_id' => $school->id,
            'reporter_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Uji Bukti Transfer CSR',
            'description' => 'Uji simpan & unduh bukti fisik kontribusi.',
            'severity_level' => 3,
            'status' => 'verified',
        ]);

        $project = RepairProject::query()->create([
            'project_code' => 'PRJ-CSR-'.random_int(10000, 99999),
            'school_id' => $school->id,
            'report_id' => $report->id,
            'title' => 'Proyek CSR Uji Fisik',
            'target_start' => now()->toDateString(),
            'target_end' => now()->addDays(45)->toDateString(),
            'progress_pct' => 0,
            'status' => 'in_progress',
        ]);

        $campaign = AidCampaign::query()->create([
            'project_id' => $project->id,
            'title' => 'Kampanye Uji Bukti Fisik',
            'target_amount' => 50_000_000,
            'collected_amount' => 0,
            'deadline' => now()->addDays(30)->toDateString(),
            'status' => 'open',
        ]);

        $storedProof = null;

        try {
            $proofBytes = "%PDF-1.4\n%Bukti Transfer CSR Fisik\n%%EOF";
            $proofUpload = UploadedFile::fake()->createWithContent('mou_csr_fisik.pdf', $proofBytes);

            $this->actingAs($user)->post(route('pendanaan.contributions.store'), [
                'campaign_id' => $campaign->id,
                'donor_name' => 'PT Nusantara Uji Fisik',
                'donor_unit' => 'Divisi TJSL',
                'contribution_type' => 'cash',
                'amount_or_goods' => 15_000_000,
                'payment_proof' => $proofUpload,
            ])->assertRedirect(route('pendanaan.index'));

            $contribution = AidContribution::query()->where('campaign_id', $campaign->id)->firstOrFail();
            $storedProof = $contribution->payment_proof;

            $this->assertTrue(Storage::disk('public')->exists($storedProof));

            $download = $this->actingAs($user)
                ->get(route('pendanaan.wall-of-donors.document', ['code' => $contribution->transaction_code]));

            $download->assertOk();
            $this->assertSame($proofBytes, $download->streamedContent());
        } finally {
            if ($storedProof) {
                Storage::disk('public')->delete($storedProof);
            }
        }
    }
}
