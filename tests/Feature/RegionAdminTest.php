<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PBI-02 / FR-02: halaman admin batas wilayah administratif.
 * Setiap tes dibungkus transaksi dan di-rollback, sehingga data di database tidak berubah.
 */
class RegionAdminTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create(['role_enum' => 'admin_dinas', 'is_verified' => true]);
    }

    /** Fitur GeoJSON persegi kecil di titik (lng, lat). */
    private function feature(string $code, string $name, float $lng, float $lat, array $props = []): array
    {
        return [
            'type' => 'Feature',
            'properties' => array_merge(['code' => $code, 'name' => $name, 'level' => 'kab'], $props),
            'geometry' => ['type' => 'Polygon', 'coordinates' => [[
                [$lng, $lat], [$lng + 0.1, $lat], [$lng + 0.1, $lat + 0.1], [$lng, $lat + 0.1], [$lng, $lat],
            ]]],
        ];
    }

    private function geoJsonFile(array $features, string $name = 'wilayah.geojson'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, json_encode(['type' => 'FeatureCollection', 'features' => $features]));
    }

    /** Buat wilayah uji lewat impor dan kembalikan id-nya. */
    private function region(string $code, string $name, float $lng = 100.0, float $lat = 0.0, array $props = []): int
    {
        $this->actingAs($this->admin())
            ->post(route('admin.regions.import'), ['file' => $this->geoJsonFile([$this->feature($code, $name, $lng, $lat, $props)])])
            ->assertRedirect(route('admin.regions.index'));

        return (int) DB::table('regions')->where('code', $code)->value('id');
    }

    // ------------------------------------------------------------- akses

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.regions.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_is_forbidden(): void
    {
        $user = User::factory()->create(['role_enum' => 'pelapor_guru', 'is_verified' => true]);

        $this->actingAs($user)->get(route('admin.regions.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.regions.import'), [])->assertForbidden();
        $this->actingAs($user)->delete(route('admin.regions.destroy', 1))->assertForbidden();
    }

    // ------------------------------------------------------------- C: impor GeoJSON

    public function test_admin_can_import_geojson_file_and_reimport_updates(): void
    {
        $file = fn () => $this->geoJsonFile([
            $this->feature('99.91', 'Uji Impor Satu', 100.0, 0.0, ['is_3t_tier' => 1]),
            $this->feature('99.92', 'Uji Impor Dua', 100.2, 0.0),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.regions.import'), ['file' => $file()])
            ->assertRedirect(route('admin.regions.index'))
            ->assertSessionHas('importResult', fn (array $r) => $r['created'] === 2 && $r['failed'] === 0);

        $this->assertTrue((bool) DB::table('regions')->where('code', '99.91')->value('is_tertinggal'));

        $this->post(route('admin.regions.import'), ['file' => $file()])
            ->assertSessionHas('importResult', fn (array $r) => $r['created'] === 0 && $r['updated'] === 2);
    }

    public function test_import_reports_invalid_features_without_stopping(): void
    {
        $bad = $this->feature('99.93', 'Uji Salah', 100.0, 0.0, ['level' => 'desa']);

        $this->actingAs($this->admin())
            ->post(route('admin.regions.import'), ['file' => $this->geoJsonFile([$bad, $this->feature('99.94', 'Uji Benar', 100.4, 0.0)])])
            ->assertSessionHas('importResult', fn (array $r) => $r['created'] === 1 && $r['failed'] === 1 && $r['errors'][0]['code'] === '99.93');

        $this->get(route('admin.regions.index'))->assertSee('Fitur yang gagal diimpor')->assertSee('99.93');
    }

    public function test_import_rejects_non_geojson_files(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.regions.import'), ['file' => UploadedFile::fake()->createWithContent('rusak.geojson', '{bukan json')])
            ->assertSessionHasErrors(['file' => 'Berkas bukan JSON yang valid.']);

        $this->post(route('admin.regions.import'), ['file' => UploadedFile::fake()->createWithContent('titik.json', '{"type":"Point","coordinates":[1,2]}')])
            ->assertSessionHasErrors('file');

        $this->post(route('admin.regions.import'), ['file' => UploadedFile::fake()->createWithContent('wilayah.csv', 'a,b')])
            ->assertSessionHasErrors('file');

        $this->post(route('admin.regions.import'), [])->assertSessionHasErrors('file');
    }

    // ------------------------------------------------------------- R: daftar & poligon di peta

    public function test_admin_sees_region_list_map_data_and_detail(): void
    {
        $id = $this->region('99.95', 'Uji Kabupaten Peta', 100.0, 0.0, ['is_terluar' => true]);

        $response = $this->get(route('admin.regions.index', ['q' => 'Uji Kabupaten Peta', 'id' => $id]))
            ->assertOk()
            ->assertSee('Batas Wilayah Administratif')
            ->assertSee('99.95')
            ->assertSee('Detail Wilayah')
            ->assertSee('Terluar')
            ->assertSee('id="region-boundary-map"', false);

        $mapData = $response->viewData('mapData');
        $this->assertSame('FeatureCollection', $mapData['type']);
        $this->assertSame([$id], array_column(array_column($mapData['features'], 'properties'), 'id'));
        $this->assertTrue($mapData['features'][0]['properties']['is_3t']);

        $this->get(route('admin.regions.index', ['q' => 'Uji Kabupaten Peta', 'is_3t' => '0']))
            ->assertOk()->assertDontSee('99.95');
    }

    // ------------------------------------------------------------- U: status prioritas 3T

    public function test_admin_can_update_3t_priority(): void
    {
        $id = $this->region('99.96', 'Uji Prioritas');

        $this->patch(route('admin.regions.priority', $id), [
            'is_3t_tier' => 2, 'is_tertinggal' => '0', 'is_terdepan' => '1', 'is_terluar' => '0',
        ])->assertRedirect(route('admin.regions.index', ['id' => $id]))->assertSessionHas('success');

        $row = DB::table('regions')->where('id', $id)->first();
        $this->assertSame(2, (int) $row->is_3t_tier);
        $this->assertTrue((bool) $row->is_terdepan);
        $this->assertTrue((bool) $row->is_3t);

        $this->patch(route('admin.regions.priority', $id), [
            'is_3t_tier' => 0, 'is_tertinggal' => '0', 'is_terdepan' => '0', 'is_terluar' => '0',
        ]);
        $this->assertFalse((bool) DB::table('regions')->where('id', $id)->value('is_3t'));

        $this->patch(route('admin.regions.priority', $id), ['is_3t_tier' => 3])
            ->assertSessionHasErrors(['is_3t_tier', 'is_tertinggal']);
    }

    // ------------------------------------------------------------- D: hapus batas

    public function test_admin_can_delete_unused_region(): void
    {
        $id = $this->region('99.97', 'Uji Hapus');

        $this->delete(route('admin.regions.destroy', $id))
            ->assertRedirect(route('admin.regions.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('regions', ['id' => $id]);

        $this->delete(route('admin.regions.destroy', $id))->assertSessionHas('error', 'Wilayah tidak ditemukan.');
    }

    public function test_region_used_by_school_cannot_be_deleted(): void
    {
        $id = $this->region('99.98', 'Uji Dipakai', 100.0, 0.0);
        DB::insert(
            "INSERT INTO schools (region_id, npsn, name, educational_level, coordinates, source)
             VALUES (?, '97999998', 'SD Uji Wilayah', 'SD', ST_SetSRID(ST_MakePoint(100.05, 0.05), 4326)::geography, 'manual')",
            [$id]
        );

        $this->get(route('admin.regions.index', ['id' => $id]))->assertSee('masih dipakai 1 sekolah');

        $this->delete(route('admin.regions.destroy', $id))
            ->assertSessionHas('error', 'Wilayah masih dipakai oleh sekolah dan tidak dapat dihapus.');
        $this->assertDatabaseHas('regions', ['id' => $id]);
    }
}
