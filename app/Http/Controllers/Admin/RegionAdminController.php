<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Regions\DeleteRegionAction;
use App\Actions\Regions\ImportRegionFileAction;
use App\Actions\Regions\InvalidGeoJsonException;
use App\Actions\Regions\RegionInUseException;
use App\Actions\Regions\UpdateRegionPriorityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Regions\SearchRegionsRequest;
use App\Http\Requests\Regions\ImportRegionFileRequest;
use App\Http\Requests\Regions\UpdateRegionPriorityRequest;
use App\Services\Regions\RegionQueryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Halaman admin batas wilayah administratif (PBI-02 / FR-02):
 * impor GeoJSON, lihat poligon di peta, ubah status prioritas 3T, hapus batas yang salah.
 */
class RegionAdminController extends Controller
{
    /** Toleransi penyederhanaan poligon peta admin (derajat, sekitar 500 m). */
    private const MAP_SIMPLIFY = 0.005;

    public function index(SearchRegionsRequest $request, RegionQueryService $regions): View
    {
        $page = $regions->paginate($request->filters(), 20)->withQueryString();
        $selected = $request->integer('id') > 0 ? $regions->findSummary($request->integer('id')) : null;
        $mapIds = collect($page->items())->pluck('id')->push($selected?->id)->filter()->unique()->values()->all();

        return view('admin.regions.index', [
            'regions' => $page,
            'filters' => $request->only(['q', 'level', 'is_3t', 'category']),
            'stats' => $regions->stats(),
            'selected' => $selected,
            'selectedSchools' => $selected ? $regions->schoolCount($selected->id) : 0,
            'mapData' => $regions->geoJson(['ids' => $mapIds], self::MAP_SIMPLIFY),
        ]);
    }

    public function import(ImportRegionFileRequest $request, ImportRegionFileAction $import): RedirectResponse
    {
        try {
            $result = $import->execute($request->file('file'));
        } catch (InvalidGeoJsonException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('admin.regions.index')
            ->with('importResult', $result)
            ->with('success', "Impor selesai: {$result['created']} wilayah baru, {$result['updated']} diperbarui, {$result['failed']} gagal.");
    }

    public function updatePriority(UpdateRegionPriorityRequest $request, int $id, UpdateRegionPriorityAction $update): RedirectResponse
    {
        if (! $update->execute($id, $request->validated())) {
            return back()->with('error', 'Wilayah tidak ditemukan.');
        }

        return redirect()->route('admin.regions.index', ['id' => $id])
            ->with('success', 'Status prioritas 3T wilayah diperbarui.');
    }

    public function destroy(int $id, DeleteRegionAction $delete): RedirectResponse
    {
        try {
            $deleted = $delete->execute($id);
        } catch (RegionInUseException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $deleted
            ? redirect()->route('admin.regions.index')->with('success', 'Batas wilayah dihapus.')
            : back()->with('error', 'Wilayah tidak ditemukan.');
    }
}
