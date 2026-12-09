<?php

namespace Database\Seeders;

use App\Models\DisputeTicket;
use App\Models\RepairProject;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder tabel `dispute_tickets` (Domain 5 — PBI-15 Investigasi Dugaan Fraud).
 * Dijalankan manual: php artisan db:seed --class=DisputeTicketSeeder
 */
class DisputeTicketSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $auditorId = User::query()->where('role_enum', 'auditor_relawan')->value('id')
            ?? User::query()->value('id');
        $adminId = User::query()->where('role_enum', 'admin_dinas')->value('id') ?? $auditorId;
        $school = School::query()->with('region')->first();
        $project = RepairProject::query()->with(['school.region', 'vendor'])->first();

        $cases = [
            [
                'ticket_code' => 'FRD-2026-003',
                'reference_type' => $project ? RepairProject::class : 'manual',
                'reference_id' => $project?->id,
                'school_id' => $project?->school_id ?? $school?->id,
                'project_id' => $project?->id,
                'region_id' => $project?->school?->region_id ?? $school?->region_id,
                'reporter_id' => $auditorId,
                'reporter_label' => 'AI Geofence Watchdog',
                'investigator_id' => $auditorId,
                'assigned_team' => 'Tim Satgas Cyber 3T & Ditreskrimsus',
                'target_school_name' => 'SMKN 1 Nunukan',
                'target_region_name' => 'Sebatik, Kalimantan Utara (Perbatasan RI-MY)',
                'target_vendor_name' => 'CV Borneo Sarana Konstruksi',
                'project_value' => 680000000,
                'potential_loss_amount' => 272000000,
                'risk_level' => DisputeTicket::RISK_KRITIS,
                'anomaly_score' => 98,
                'risk_note' => 'Score Anomali: 98/100',
                'violation_types' => ['fake_gps', 'termin_tanpa_bast'],
                'indication_title' => 'Fake GPS EXIF Spoofing (42.4 km)',
                'claim_detail' => 'Foto termin 70% diunggah dengan geotag palsu. Koordinat BIG asli berada di pulau terluar Sebatik, namun metadata EXIF cell tower menunjukkan titik lokasi di pusat kota Tarakan sejauh 42.4 km.',
                'evidence_summary' => 'Δ Dist: 42.438 m | MockProvider: TRUE',
                'status' => DisputeTicket::STATUS_UNDER_INVESTIGATION,
                'handling_stage' => 'Eskalasi ke Irjen & APH',
                'next_action_note' => 'Surat Panggilan SP-1 Terkirim',
                'escrow_frozen' => true,
                'sp1_issued' => true,
                'blacklist_recommended' => false,
                'irjen_escalated' => true,
                'created_at' => now()->subDays(1),
            ],
            [
                'ticket_code' => 'FRD-2026-004',
                'reference_type' => $project ? RepairProject::class : 'manual',
                'reference_id' => $project?->id,
                'school_id' => $project?->school_id ?? $school?->id,
                'project_id' => $project?->id,
                'region_id' => $project?->school?->region_id ?? $school?->region_id,
                'reporter_id' => $adminId,
                'reporter_label' => 'Anonim Komite Sekolah & Guru',
                'investigator_id' => $auditorId,
                'assigned_team' => 'Auditor: Ir. Bambang & Tim BPKP Kaltim',
                'target_school_name' => 'SDN 14 Mahakam Ulu',
                'target_region_name' => 'Long Apari, Kalimantan Timur',
                'target_vendor_name' => 'CV Mahakam Karya Perkasa',
                'project_value' => 420000000,
                'potential_loss_amount' => 168000000,
                'risk_level' => DisputeTicket::RISK_KRITIS,
                'anomaly_score' => 94,
                'risk_note' => 'Risiko Keselamatan Siswa',
                'violation_types' => ['deviasi_sni', 'markup_rab'],
                'indication_title' => 'Deviasi Seng SNI & Mark-Up Volume 35%',
                'claim_detail' => 'Atap spandek SNI 0.35mm diganti seng polos tipis non-SNI 0.18mm yang mudah berkarat. Pondasi sloof menggunakan besi beton diameter 8mm banci dari spek wajib 12mm ulir.',
                'evidence_summary' => 'Uji Lab Tekstur: Beda Ketebalan -48%',
                'status' => DisputeTicket::STATUS_UNDER_INVESTIGATION,
                'handling_stage' => 'Audit Forensik BPKP',
                'next_action_note' => 'Pengambilan Sampel Fisik H+1',
                'escrow_frozen' => true,
                'sp1_issued' => false,
                'blacklist_recommended' => true,
                'irjen_escalated' => false,
                'created_at' => now()->subDays(2),
            ],
            [
                'ticket_code' => 'FRD-2026-002',
                'reference_type' => $school ? School::class : 'manual',
                'reference_id' => $school?->id,
                'school_id' => $school?->id,
                'project_id' => null,
                'region_id' => $school?->region_id,
                'reporter_id' => $auditorId,
                'reporter_label' => 'Auditor Lapangan Wilayah NTT',
                'investigator_id' => $auditorId,
                'assigned_team' => 'Fasilitator: Pokja Bantuan 3T Kemendikbud',
                'target_school_name' => 'MIS Al-Falah Alor',
                'target_region_name' => 'Pantar Barat Laut, Nusa Tenggara Timur',
                'target_vendor_name' => 'PT Nusa Indah Sarana',
                'project_value' => 510000000,
                'potential_loss_amount' => 210000000,
                'risk_level' => DisputeTicket::RISK_TINGGI,
                'anomaly_score' => 82,
                'risk_note' => 'Penahanan Dokumen',
                'violation_types' => ['termin_tanpa_bast'],
                'indication_title' => 'Pengajuan Termin Tanpa BAST Fisik (+45 Hari)',
                'claim_detail' => 'Invoice pencairan Termin 100% senilai Rp 210 Juta telah diunggah ke sistem keuangan daerah tanpa tanda tangan basah Kepala Sekolah maupun konsultan pengawas bersertifikat.',
                'evidence_summary' => 'Invoice #INV-NTT-091 | Tanda Tangan Non-BSrE',
                'status' => DisputeTicket::STATUS_OPEN,
                'handling_stage' => 'Mediasi Satgas CSR',
                'next_action_note' => 'Jadwal Sidang Klarifikasi Daring',
                'escrow_frozen' => false,
                'sp1_issued' => true,
                'blacklist_recommended' => false,
                'irjen_escalated' => false,
                'created_at' => now()->subDays(5),
            ],
            [
                'ticket_code' => 'FRD-2026-001',
                'reference_type' => 'manual',
                'reference_id' => null,
                'school_id' => $school?->id,
                'project_id' => null,
                'region_id' => $school?->region_id,
                'reporter_id' => $adminId,
                'reporter_label' => 'Satgas Pengawas Perbatasan RI-PNG',
                'investigator_id' => $auditorId,
                'assigned_team' => 'Tim Teknisi Balai Cipta Karya Papua',
                'target_school_name' => 'SD Inpres Boven Digoel',
                'target_region_name' => 'Distrik Jair, Papua Selatan',
                'target_vendor_name' => 'CV Cenderawasih Cipta',
                'project_value' => 790000000,
                'potential_loss_amount' => 115000000,
                'risk_level' => DisputeTicket::RISK_SEDANG,
                'anomaly_score' => 64,
                'risk_note' => 'Perlu Klarifikasi Ahli Kayu',
                'violation_types' => ['deviasi_sni', 'konflik_kepentingan'],
                'indication_title' => 'Keterlambatan Bahan Kayu Ulin Bersertifikat',
                'claim_detail' => 'Penggantian jenis kayu rangka penyangga dari kayu kelas I ulin menjadi kayu sengon lokal tanpa adendum persetujuan PPK. Berpotensi pelapukan dini karena cuaca lembap rawa.',
                'evidence_summary' => 'Uji Sertifikasi Kayu Legal (SVLK) | Menunggu Sampel BPKH',
                'status' => DisputeTicket::STATUS_OPEN,
                'handling_stage' => 'Audit Forensik Lapangan',
                'next_action_note' => 'Verifikasi Uji Laboratorium Kayu',
                'escrow_frozen' => false,
                'sp1_issued' => false,
                'blacklist_recommended' => false,
                'irjen_escalated' => false,
                'created_at' => now()->subDays(8),
            ],
        ];

        foreach ($cases as $data) {
            $ticket = DisputeTicket::query()->firstOrNew(['ticket_code' => $data['ticket_code']]);
            $ticket->fill($data);
            if (empty($ticket->audit_trail)) {
                $ticket->appendAuditEntry(
                    $data['reporter_label'],
                    'TIKET_DITERBITKAN',
                    "Laporan indikasi \"{$data['indication_title']}\" teregistrasi dengan tingkat risiko ".strtoupper($data['risk_level']).'.'
                );
            }
            $ticket->integrity_hash = $ticket->computeIntegrityHash();
            $ticket->save();
        }
    }
}
