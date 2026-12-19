<?php

namespace Tests\Feature;

use App\Models\DamageReport;
use App\Models\FacilityCategory;
use App\Models\ReportMedia;
use App\Models\School;
use App\Models\User;
use App\Services\Media\ExifExtractionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DamageReportTest extends TestCase
{
    use DatabaseTransactions;

    private function createAuthenticatedUser(): User
    {
        return User::factory()->create();
    }

    /**
     * Pastikan tamu (guest) yang belum login diarahkan ke halaman login (middleware auth).
     */
    public function test_guest_is_redirected_to_login_from_reports_routes(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.create'))->assertRedirect(route('login'));
        $this->post(route('reports.store'), [])->assertRedirect(route('login'));
    }

    /**
     * Uji apakah halaman daftar laporan (/reports) dapat diakses dengan sukses.
     */
    public function test_reports_index_page_can_be_rendered(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Daftar Laporan Fasilitas Sekolah');
        $response->assertSee('Total Tiket Masuk');
        $response->assertSee('Buat Laporan Kerusakan Baru');
    }

    /**
     * Uji apakah halaman formulir pelaporan (/reports/create) dapat diakses dengan sukses.
     */
    public function test_reports_create_page_can_be_rendered(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user)->get(route('reports.create'));

        $response->assertOk();
        $response->assertSee('Laporan Kerusakan Fasilitas Sekolah');
        $response->assertSee('Identifikasi Satuan Pendidikan');
        $response->assertSee('Titik Master GPS Sekolah');
        $response->assertSee('Protokol EXIF v4.2');
    }

    /**
     * Uji validasi penyimpanan laporan baru (PBI-04).
     */
    public function test_reports_store_validates_required_fields(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user)->post(route('reports.store'), []);

        $response->assertSessionHasErrors([
            'school_id',
            'category_id',
            'title',
            'description',
            'severity_level',
        ]);
    }

    /**
     * Uji penyimpanan laporan baru berhasil dan redirect ke index dengan notifikasi flash (PBI-04).
     */
    public function test_reports_store_creates_record_and_redirects(): void
    {
        $user = $this->createAuthenticatedUser();
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();

        $payload = [
            'school_id' => $school->id,
            'category_id' => $category->id,
            'title' => 'Kerusakan RKB Akibat Angin Kencang',
            'description' => 'Bagian atap dan kusen jendela ruang kelas 3 terlepas karena terpaan angin badai.',
            'severity_level' => 5,
        ];

        $response = $this->actingAs($user)->post(route('reports.store'), $payload);

        $response->assertRedirect(route('reports.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('damage_reports', [
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $user->id,
            'title' => 'Kerusakan RKB Akibat Angin Kencang',
            'severity_level' => 5,
            'status' => 'pending',
        ]);
    }

    /**
     * Uji Model DamageReport: Accessor label tingkat keparahan.
     */
    public function test_damage_report_severity_label_accessor(): void
    {
        $report = new DamageReport(['severity_level' => 5]);
        $this->assertEquals('Level 5 – Kritis', $report->severity_label);

        $report->severity_level = 3;
        $this->assertEquals('Level 3 – Sedang', $report->severity_label);

        $report->severity_level = 1;
        $this->assertEquals('Level 1 – Ringan', $report->severity_label);
    }

    /**
     * Uji Model DamageReport: Accessor label status tiket.
     */
    public function test_damage_report_status_label_accessor(): void
    {
        $report = new DamageReport(['status' => 'pending']);
        $this->assertEquals('Pending Visitasi Lapangan', $report->status_label);

        $report->status = 'verified';
        $this->assertEquals('Verified Auditor', $report->status_label);

        $report->status = 'in_repair';
        $this->assertEquals('Dalam Renovasi', $report->status_label);
    }

    /**
     * Uji definisi relasi Eloquent pada Model DamageReport, School, dan FacilityCategory.
     */
    public function test_damage_report_model_relations_defined(): void
    {
        $report = new DamageReport();

        $this->assertTrue(method_exists($report, 'school'));
        $this->assertTrue(method_exists($report, 'category'));
        $this->assertTrue(method_exists($report, 'reporter'));
        $this->assertTrue(method_exists($report, 'media'));
        $this->assertTrue(method_exists($report, 'auditLogs'));
        $this->assertTrue(method_exists($report, 'repairProjects'));
        $this->assertTrue(method_exists($report, 'repairProject'));

        $school = new School();
        $this->assertTrue(method_exists($school, 'damageReports'));

        $category = new FacilityCategory();
        $this->assertTrue(method_exists($category, 'damageReports'));
    }

    /**
     * Uji validasi berkas foto pada request pembuatan laporan (PBI-05).
     */
    public function test_reports_store_validates_photos_array_and_mimes(): void
    {
        $user = $this->createAuthenticatedUser();
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();

        // 1. Uji berkas bukan gambar (misal file text/pdf)
        $invalidFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $payloadInvalidMime = [
            'school_id' => $school->id,
            'category_id' => $category->id,
            'title' => 'Laporan Uji Format Salah',
            'description' => 'Deskripsi laporan uji format file bukan gambar.',
            'severity_level' => 3,
            'photos' => [$invalidFile],
        ];

        $responseInvalid = $this->actingAs($user)->post(route('reports.store'), $payloadInvalidMime);
        $responseInvalid->assertSessionHasErrors(['photos.0']);

        // 2. Uji batas maksimal 5 berkas foto
        $tooManyPhotos = [
            UploadedFile::fake()->image('foto1.jpg'),
            UploadedFile::fake()->image('foto2.jpg'),
            UploadedFile::fake()->image('foto3.jpg'),
            UploadedFile::fake()->image('foto4.jpg'),
            UploadedFile::fake()->image('foto5.jpg'),
            UploadedFile::fake()->image('foto6.jpg'),
        ];
        $payloadTooMany = [
            'school_id' => $school->id,
            'category_id' => $category->id,
            'title' => 'Laporan Uji Lebih Dari 5 Foto',
            'description' => 'Deskripsi laporan uji kuota unggahan melebihi batas 5 foto.',
            'severity_level' => 3,
            'photos' => $tooManyPhotos,
        ];

        $responseTooMany = $this->actingAs($user)->post(route('reports.store'), $payloadTooMany);
        $responseTooMany->assertSessionHasErrors(['photos']);
    }

    /**
     * Uji alur E2E pembuatan laporan baru beserta lampiran berkas foto bukti fisik (PBI-05).
     */
    public function test_reports_store_with_photos_creates_report_and_media_records_e2e(): void
    {
        Storage::fake('public');

        $user = $this->createAuthenticatedUser();
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();

        $photo1 = UploadedFile::fake()->image('atap_rusak.jpg', 800, 600);
        $photo2 = UploadedFile::fake()->image('plafon_ambruk.png', 800, 600);

        $payload = [
            'school_id' => $school->id,
            'category_id' => $category->id,
            'title' => 'Kerusakan Berat Ruang Kelas E2E PBI-05',
            'description' => 'Atap dan plafon ruang kelas 2 ambruk membutuhkan renovasi darurat.',
            'severity_level' => 5,
            'photos' => [$photo1, $photo2],
        ];

        $response = $this->actingAs($user)->post(route('reports.store'), $payload);

        $response->assertRedirect(route('reports.index'));
        $response->assertSessionHas('success');

        $report = DamageReport::where('title', 'Kerusakan Berat Ruang Kelas E2E PBI-05')->first();
        $this->assertNotNull($report, 'Record laporan kerusakan harus berhasil dibuat.');
        $this->assertStringStartsWith('RPT-', $report->ticket_num);

        // Verifikasi relasi media terbuat dan terhubung
        $this->assertEquals(2, $report->media()->count());

        $mediaItems = $report->media()->get();
        foreach ($mediaItems as $media) {
            $this->assertEquals($report->id, $media->report_id);
            $this->assertNotEmpty($media->media_path);
            $this->assertTrue(Storage::disk('public')->exists($media->media_path));
        }

        // Cleanup
        $report->media()->delete();
        $report->delete();
    }

    /**
     * [SCRUM-40] Uji penolakan pembuatan tiket apabila foto bukti memiliki GPS EXIF di luar radius 250m.
     */
    public function test_reports_store_blocks_photo_exceeding_geofence_250m(): void
    {
        Storage::fake('public');

        $user = $this->createAuthenticatedUser();
        $school = School::active()->first();
        $schoolCoords = $school->getCoordinatesLatLng();
        $this->assertNotNull($schoolCoords);

        $category = FacilityCategory::where('is_enabled', true)->first();

        // Simulasikan GPS EXIF foto ~1.6 km di sebelah utara koordinat sekolah (> 250m)
        $this->mock(ExifExtractionService::class, function ($mock) use ($schoolCoords): void {
            $mock->shouldReceive('extract')
                ->once()
                ->andReturn([
                    'has_gps' => true,
                    'latitude' => $schoolCoords['latitude'] + 0.015,
                    'longitude' => $schoolCoords['longitude'],
                    'camera_make' => 'MockPhone',
                    'captured_at' => null,
                ]);
        });

        $uniqueTitle = 'Tiket Ditolak Geofence SCRUM-40 ' . Str::random(6);
        $photoOutOfRadius = UploadedFile::fake()->image('foto_luar_radius.jpg', 800, 600);

        $response = $this->actingAs($user)->post(route('reports.store'), [
            'school_id' => $school->id,
            'category_id' => $category->id,
            'title' => $uniqueTitle,
            'description' => 'Pengujian penolakan tiket apabila foto ber-GPS di luar radius geofence 250 meter.',
            'severity_level' => 4,
            'submission_token' => (string) Str::uuid(),
            'photos' => [$photoOutOfRadius],
        ]);

        $response->assertSessionHasErrors(['photos']);
        $this->assertDatabaseMissing('damage_reports', [
            'title' => $uniqueTitle,
        ]);
    }

    /**
     * [SCRUM-40] Uji idempotency submission_token mencegah duplikasi tiket saat double-submit terjadi.
     */
    public function test_reports_store_prevents_duplicate_tickets_for_same_submission_token(): void
    {
        $user = $this->createAuthenticatedUser();
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();

        $token = (string) Str::uuid();
        $uniqueTitle = 'Tiket Idempoten Double Submit SCRUM-40 ' . Str::random(6);

        $payload = [
            'school_id' => $school->id,
            'category_id' => $category->id,
            'title' => $uniqueTitle,
            'description' => 'Pengujian klik Finish berulang dengan submission token yang sama agar hanya 1 tiket terbuat.',
            'severity_level' => 3,
            'submission_token' => $token,
        ];

        $firstResponse = $this->actingAs($user)->post(route('reports.store'), $payload);
        $firstResponse->assertRedirect(route('reports.index'));
        $firstResponse->assertSessionHas('success');

        $secondResponse = $this->actingAs($user)->post(route('reports.store'), $payload);
        $secondResponse->assertRedirect(route('reports.index'));
        $secondResponse->assertSessionHas('success');

        $reports = DamageReport::where('title', $uniqueTitle)->get();
        $this->assertCount(1, $reports, 'Double-submit dengan submission_token identik hanya boleh menghasilkan tepat 1 tiket.');

        Cache::forget("damage_report_submit_done:{$user->id}:{$token}");
        $reports->each->delete();
    }

    /**
     * Uji proteksi active-only pada master sekolah/kategori & isolasi submission_token antar user.
     */
    public function test_reports_store_enforces_active_master_data_and_per_user_token_scope(): void
    {
        $userA = $this->createAuthenticatedUser();
        $userB = $this->createAuthenticatedUser();
        $activeSchool = School::active()->first();
        $activeCategory = FacilityCategory::where('is_enabled', true)->first();

        $inactiveCategory = FacilityCategory::create([
            'name' => 'Kategori Nonaktif Audit',
            'sub_category' => 'Uji Hardening',
            'urgency_weight' => 2,
            'default_unit' => 'unit',
            'is_enabled' => false,
        ]);

        $this->actingAs($userA)->post(route('reports.store'), [
            'school_id' => $activeSchool->id,
            'category_id' => $inactiveCategory->id,
            'title' => 'Laporan Kategori Nonaktif',
            'description' => 'Harus ditolak karena kategori sedang dinonaktifkan admin.',
            'severity_level' => 2,
        ])->assertSessionHasErrors(['category_id']);

        $sharedToken = (string) Str::uuid();
        $titleA = 'Laporan User A ' . Str::random(5);
        $titleB = 'Laporan User B ' . Str::random(5);

        $this->actingAs($userA)->post(route('reports.store'), [
            'school_id' => $activeSchool->id,
            'category_id' => $activeCategory->id,
            'title' => $titleA,
            'description' => 'Laporan pertama dari pengguna A dengan token uji.',
            'severity_level' => 3,
            'submission_token' => $sharedToken,
        ])->assertRedirect(route('reports.index'));

        $this->actingAs($userB)->post(route('reports.store'), [
            'school_id' => $activeSchool->id,
            'category_id' => $activeCategory->id,
            'title' => $titleB,
            'description' => 'Laporan berbeda dari pengguna B walau kebetulan token sama.',
            'severity_level' => 3,
            'submission_token' => $sharedToken,
        ])->assertRedirect(route('reports.index'));

        $this->assertDatabaseHas('damage_reports', ['title' => $titleA, 'reporter_id' => $userA->id]);
        $this->assertDatabaseHas('damage_reports', ['title' => $titleB, 'reporter_id' => $userB->id]);

        Cache::forget("damage_report_submit_done:{$userA->id}:{$sharedToken}");
        Cache::forget("damage_report_submit_done:{$userB->id}:{$sharedToken}");
    }

    /**
     * Uji badge validasi EXIF GPS dinamis dan filter status rejected pada halaman index (/reports).
     */
    public function test_reports_index_renders_dynamic_exif_badges_and_rejected_filter(): void
    {
        $user = $this->createAuthenticatedUser();
        $school = School::active()->first();
        $category = FacilityCategory::where('is_enabled', true)->first();

        $reportNoPhoto = DamageReport::create([
            'ticket_num' => 'RPT-IDX-NOPHOTO-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $user->id,
            'title' => 'Index Tanpa Foto ' . Str::random(4),
            'description' => 'Pengujian badge Belum Ada Foto di halaman daftar laporan.',
            'severity_level' => 2,
            'status' => 'pending',
        ]);

        $reportValid = DamageReport::create([
            'ticket_num' => 'RPT-IDX-VALID-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $user->id,
            'title' => 'Index Valid GPS ' . Str::random(4),
            'description' => 'Pengujian badge Valid geofence di halaman daftar laporan.',
            'severity_level' => 3,
            'status' => 'pending',
        ]);
        ReportMedia::create([
            'report_id' => $reportValid->id,
            'media_path' => 'reports/media/idx_valid.jpg',
            'file_name' => 'idx_valid.jpg',
            'file_size' => 1024,
            'mime_type' => 'image/jpeg',
            'exif_lat' => -6.9147440,
            'exif_lng' => 107.6098100,
            'distance_meters' => 42,
            'is_verified_location' => true,
        ]);

        $reportNoGps = DamageReport::create([
            'ticket_num' => 'RPT-IDX-NOGPS-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $user->id,
            'title' => 'Index Tanpa GPS ' . Str::random(4),
            'description' => 'Pengujian badge Tanpa GPS di halaman daftar laporan.',
            'severity_level' => 3,
            'status' => 'pending',
        ]);
        ReportMedia::create([
            'report_id' => $reportNoGps->id,
            'media_path' => 'reports/media/idx_nogps.png',
            'file_name' => 'idx_nogps.png',
            'file_size' => 1024,
            'mime_type' => 'image/png',
            'exif_lat' => null,
            'exif_lng' => null,
            'distance_meters' => null,
            'is_verified_location' => false,
        ]);

        $reportRejected = DamageReport::create([
            'ticket_num' => 'RPT-IDX-REJECT-' . Str::random(4),
            'school_id' => $school->id,
            'category_id' => $category->id,
            'reporter_id' => $user->id,
            'title' => 'Index Rejected Flagged ' . Str::random(4),
            'description' => 'Pengujian badge Flagged dan filter status ditolak di daftar laporan.',
            'severity_level' => 4,
            'status' => 'rejected',
        ]);
        ReportMedia::create([
            'report_id' => $reportRejected->id,
            'media_path' => 'reports/media/idx_flagged.jpg',
            'file_name' => 'idx_flagged.jpg',
            'file_size' => 1024,
            'mime_type' => 'image/jpeg',
            'exif_lat' => -6.9000000,
            'exif_lng' => 107.6000000,
            'distance_meters' => 1250,
            'is_verified_location' => false,
        ]);

        $response = $this->actingAs($user)->get(route('reports.index'));
        $response->assertOk();
        $response->assertSee('Belum Ada Foto');
        $response->assertSee('Valid &le; 250m (1/1)', false);
        $response->assertSee('Tanpa GPS (1)');
        $response->assertSee('Flagged &gt;250m (1)', false);
        $response->assertSee('Laporan Ditolak');
        $response->assertSee('Rendah (Level 2)');
        $response->assertSee($reportNoPhoto->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') . ' WIB');

        $filteredResponse = $this->actingAs($user)->get(route('reports.index', ['status' => 'rejected']));
        $filteredResponse->assertOk();
        $filteredResponse->assertViewHas('reports', fn ($reports) => $reports->getCollection()->contains('id', $reportRejected->id)
            && ! $reports->getCollection()->contains('id', $reportNoPhoto->id));
        $filteredResponse->assertSee('#' . $reportRejected->ticket_num);
        $filteredResponse->assertDontSee('#' . $reportNoPhoto->ticket_num);

        $levelTwoResponse = $this->actingAs($user)->get(route('reports.index', ['severity' => 2]));
        $levelTwoResponse->assertOk();
        $levelTwoResponse->assertViewHas('reports', fn ($reports) => $reports->getCollection()->contains('id', $reportNoPhoto->id)
            && ! $reports->getCollection()->contains('id', $reportRejected->id));
        $levelTwoResponse->assertSee('#' . $reportNoPhoto->ticket_num);
        $levelTwoResponse->assertDontSee('#' . $reportRejected->ticket_num);
    }
}

