<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Automated Feature Test halaman /dashboard (SCRUM-44 CRIT-02).
 * Menggunakan DatabaseTransactions agar aman pada shared database PostgreSQL/Neon.
 */
class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    private function verifiedUser(): User
    {
        return User::query()->where('role_enum', UserRole::AdminDinas->value)->first()
            ?? User::factory()->create([
                'role_enum' => UserRole::AdminDinas->value,
                'is_verified' => true,
            ]);
    }

    /**
     * Buat fixture lengkap 1 wilayah 3T, 1 sekolah, 1 kategori, dan 1 laporan kerusakan dalam transaksi uji.
     *
     * @return array{region_id: int, school_id: int, report_id: int, school_name: string, ticket_num: string}
     */
    private function seedPriorityFixture(string $level = 'SD', int $severity = 5, string $status = 'pending', string $suffix = 'A'): array
    {
        $user = $this->verifiedUser();

        $regionId = DB::table('regions')->insertGetId([
            'code' => '98.'.$suffix.random_int(10, 99),
            'name' => "Kabupaten Uji 3T {$suffix}",
            'level' => 'kab',
            'is_3t_tier' => 1,
            'is_tertinggal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $npsn = (string) random_int(81000000, 89999999);
        $schoolName = "Sekolah Uji Prioritas {$level} {$suffix}";

        $schoolId = DB::selectOne(
            "INSERT INTO schools (region_id, npsn, name, educational_level, coordinates, address, source, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ST_SetSRID(ST_MakePoint(138.45, -4.75), 4326)::geography, 'Desa Uji 3T', 'dapodik', true, NOW(), NOW())
             RETURNING id",
            [$regionId, $npsn, $schoolName, $level]
        )->id;

        $categoryId = DB::table('facility_categories')->value('id')
            ?? DB::table('facility_categories')->insertGetId([
                'name' => 'Ruang Kelas Uji',
                'sub_category' => 'Struktur Atap',
                'urgency_weight' => 5,
                'default_unit' => 'ruang',
                'is_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $ticketNum = 'RPT-2026-T'.random_int(100, 999);
        $reportId = DB::table('damage_reports')->insertGetId([
            'ticket_num' => $ticketNum,
            'school_id' => $schoolId,
            'category_id' => $categoryId,
            'reporter_id' => $user->id,
            'title' => "Kerusakan Kritis {$level} {$suffix}",
            'description' => 'Atap bangunan rusak parah pasca cuaca ekstrem di wilayah 3T.',
            'severity_level' => $severity,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'region_id' => (int) $regionId,
            'school_id' => (int) $schoolId,
            'report_id' => (int) $reportId,
            'school_name' => $schoolName,
            'ticket_num' => $ticketNum,
        ];
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_dashboard_displays_realtime_kpi_and_priority_action_links(): void
    {
        $user = $this->verifiedUser();
        $fixture = $this->seedPriorityFixture('SD', 5, 'pending', 'K1');

        $expected3t = DB::table('schools as s')
            ->join('regions as r', 'r.id', '=', 's.region_id')
            ->where('s.is_active', true)
            ->where('r.is_3t', true)
            ->count();

        $expectedCritical = DB::table('damage_reports')->where('severity_level', '>=', 4)->count();
        $expectedPending = DB::table('damage_reports')->where('status', 'pending')->count();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewIs('dashboard');
        $response->assertViewHas('kpi', function (array $kpi) use ($expected3t, $expectedCritical, $expectedPending): bool {
            return $kpi['schools_3t'] === $expected3t
                && $kpi['critical_reports'] === $expectedCritical
                && $kpi['pending_reports'] === $expectedPending;
        });

        // Pastikan mockup statis lama sudah tidak ada dan link aksi nyata mengarah ke route aktual
        $response->assertDontSee('14,820');
        $response->assertDontSee('3,412');
        $response->assertSee($fixture['school_name']);
        $response->assertSee(route('reports.show', ['report' => $fixture['report_id']]), false);
        $response->assertSee(route('pendanaan.index'), false);
    }

    public function test_dashboard_filters_priority_schools_by_educational_level(): void
    {
        $user = $this->verifiedUser();
        $sd = $this->seedPriorityFixture('SD', 5, 'pending', 'F1');
        $sma = $this->seedPriorityFixture('SMA', 5, 'pending', 'F2');

        $resSd = $this->actingAs($user)->get(route('dashboard', ['level' => 'SD']));
        $resSd->assertOk();
        $resSd->assertViewHas('activeLevel', 'SD');
        $resSd->assertViewHas('prioritySchools', function (array $items): bool {
            return collect($items)->every(fn (array $item) => $item['educational_level'] === 'SD');
        });
        $resSd->assertSee($sd['school_name']);
        $resSd->assertDontSee($sma['school_name']);

        $resSma = $this->actingAs($user)->get(route('dashboard', ['level' => 'SMA']));
        $resSma->assertOk();
        $resSma->assertViewHas('activeLevel', 'SMA');
        $resSma->assertViewHas('prioritySchools', function (array $items): bool {
            return collect($items)->every(fn (array $item) => $item['educational_level'] === 'SMA');
        });
        $resSma->assertSee($sma['school_name']);
    }

    public function test_dashboard_renders_geojson_map_payload_layer_toggles_and_dynamic_toast(): void
    {
        $user = $this->verifiedUser();
        $fixture = $this->seedPriorityFixture('SMP', 5, 'verified', 'M1');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('id="dashboard-map-data"', false);
        $response->assertSee('data-map-layer-toggle="boundaries"', false);
        $response->assertSee('data-map-layer-toggle="heatmap"', false);
        $response->assertSee('data-map-layer-toggle="geofence"', false);
        $response->assertSee('id="dashboard-toast"', false);
        $response->assertDontSee('Papua &amp; Maluku', false);

        $response->assertViewHas('mapData', function (array $mapData) use ($fixture): bool {
            $reports = $mapData['reports']['features'] ?? [];
            $hasFixture = collect($reports)->contains(
                fn (array $f) => (int) ($f['properties']['report_id'] ?? 0) === $fixture['report_id']
                    && ($f['geometry']['type'] ?? null) === 'Point'
            );

            return ($mapData['reports']['type'] ?? null) === 'FeatureCollection'
                && ($mapData['schools_3t']['type'] ?? null) === 'FeatureCollection'
                && str_contains((string) ($mapData['regions_3t_url'] ?? ''), '/api/v1/regions/geojson')
                && $hasFixture;
        });

        $response->assertViewHas('toast', function (array $toast): bool {
            return filled($toast['region'] ?? null)
                && ($toast['report_points'] ?? 0) >= 1
                && ($toast['total_points'] ?? 0) >= 1;
        });
    }

    public function test_dashboard_json_endpoint_returns_structured_realtime_payload(): void
    {
        $user = $this->verifiedUser();
        $this->seedPriorityFixture('SD', 4, 'pending', 'J1');

        $response = $this->actingAs($user)->getJson(route('dashboard', ['level' => 'SD']));

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.activeLevel', 'SD');
        $response->assertJsonStructure([
            'success',
            'data' => [
                'activeLevel',
                'kpi' => ['schools_3t', 'critical_reports', 'csr_total', 'pending_reports'],
                'prioritySchools',
                'mapData' => ['reports', 'schools_3t', 'regions_3t_url'],
                'toast' => ['region', 'total_points', 'report_points'],
            ],
        ]);
    }

    public function test_dashboard_ignores_invalid_educational_level_query_gracefully(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->get(route('dashboard', ['level' => 'INVALID_LEVEL']));

        $response->assertOk();
        $response->assertViewHas('activeLevel', null);
    }
}
