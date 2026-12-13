<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengujian HIGH-02 (SCRUM-43):
 * 1. Pencarian dinamis sekolah di /reports/create melalui /api/v1/schools (tanpa limit 1000).
 * 2. Penandaan & penyaringan entri OSM non-sekolah di /admin/sekolah.
 */
class ReportSchoolSearchTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::query()->where('role_enum', UserRole::AdminDinas->value)->first()
            ?? User::factory()->create([
                'role_enum' => UserRole::AdminDinas->value,
                'is_verified' => true,
            ]);
    }

    public function test_reports_create_uses_dynamic_api_school_search_instead_of_static_select(): void
    {
        $response = $this->actingAs($this->adminUser())->get(route('reports.create'));

        $response->assertOk();
        $response->assertSee('id="schoolSearchInput"', false);
        $response->assertSee('/api/v1/schools', false);
        $response->assertDontSee('<select', false);
    }

    public function test_api_v1_schools_can_find_school_outside_first_1000_alphabetical_rows(): void
    {
        $regionId = DB::table('regions')->value('id');
        if (! $regionId) {
            $regionId = DB::table('regions')->insertGetId([
                'code' => '99.99',
                'name' => 'Kabupaten Uji 3T',
                'level' => 'kab',
                'is_3t_tier' => 1,
                'is_3t' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Buat sekolah berawalan ZZZ (pasti berada di luar 1.000 baris alfabetis pertama)
        $uniqueNpsn = '99887766';
        $uniqueName = 'ZZZ SDN Uji Pencarian Dinamis 43';

        DB::insert(
            "INSERT INTO schools (region_id, npsn, name, educational_level, coordinates, address, source, is_active, created_at, updated_at)
             VALUES (?, ?, ?, 'SD', ST_SetSRID(ST_MakePoint(110.3695, -7.7956), 4326)::geography, 'Alamat Uji ZZZ', 'dapodik', true, NOW(), NOW())",
            [$regionId, $uniqueNpsn, $uniqueName]
        );

        $response = $this->getJson('/api/v1/schools?q=ZZZ+SDN+Uji&per_page=20');

        $response->assertOk();
        $response->assertJsonFragment([
            'npsn' => $uniqueNpsn,
            'name' => $uniqueName,
            'educational_level' => 'SD',
        ]);
    }

    public function test_admin_schools_marks_and_filters_suspected_non_school_osm_entries(): void
    {
        $regionId = DB::table('regions')->value('id');
        if (! $regionId) {
            $regionId = DB::table('regions')->insertGetId([
                'code' => '99.98',
                'name' => 'Kabupaten Uji OSM',
                'level' => 'kab',
                'is_3t_tier' => 0,
                'is_3t' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::insert(
            "INSERT INTO schools (region_id, npsn, name, educational_level, coordinates, address, source, is_active, created_at, updated_at)
             VALUES (?, '99665544', 'Akademi Uji Non Sekolah OSM 43', 'SMA', ST_SetSRID(ST_MakePoint(107.6191, -6.9175), 4326)::geography, 'Jl. Uji', 'osm', true, NOW(), NOW())",
            [$regionId]
        );
        DB::insert(
            "INSERT INTO schools (region_id, npsn, name, educational_level, coordinates, address, source, is_active, created_at, updated_at)
             VALUES (?, '99776655', 'SDN Formal Uji 43', 'SD', ST_SetSRID(ST_MakePoint(107.6191, -6.9175), 4326)::geography, 'Jl. Formal', 'dapodik', true, NOW(), NOW())",
            [$regionId]
        );

        $admin = $this->adminUser();

        $nonSchoolRes = $this->actingAs($admin)->get(route('admin.schools.index', [
            'q' => 'Uji Non Sekolah OSM 43',
            'osm_quality' => 'non_school_osm',
        ]));
        $nonSchoolRes->assertOk();
        $nonSchoolRes->assertSee('Akademi Uji Non Sekolah OSM 43');
        $nonSchoolRes->assertSee('Indikasi Non-Sekolah (OSM)');

        $formalRes = $this->actingAs($admin)->get(route('admin.schools.index', [
            'q' => 'Uji Non Sekolah OSM 43',
            'osm_quality' => 'formal',
        ]));
        $formalRes->assertOk();
        $formalRes->assertDontSee('Akademi Uji Non Sekolah OSM 43');
    }
}
