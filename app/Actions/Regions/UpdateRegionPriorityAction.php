<?php

namespace App\Actions\Regions;

use App\Models\Region;

/**
 * Perbarui status prioritas 3T satu wilayah dari halaman admin (FR-02):
 * tingkat prioritas (is_3t_tier) dan kategori tertinggal/terdepan/terluar sekaligus.
 */
class UpdateRegionPriorityAction
{
    /**
     * @param  array{is_3t_tier: int, is_tertinggal: bool, is_terdepan: bool, is_terluar: bool}  $data
     * @return bool false bila wilayah tidak ditemukan
     */
    public function execute(int $regionId, array $data): bool
    {
        return Region::query()->whereKey($regionId)->update([
            'is_3t_tier' => (int) $data['is_3t_tier'],
            'is_tertinggal' => (bool) $data['is_tertinggal'],
            'is_terdepan' => (bool) $data['is_terdepan'],
            'is_terluar' => (bool) $data['is_terluar'],
        ]) > 0;
    }
}
