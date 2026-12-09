<?php

namespace App\Http\Requests\Regions;

use App\Models\Region;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ubah tingkat prioritas dan kategori 3T satu wilayah dari halaman admin (FR-02). */
class UpdateRegionPriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware EnsureAdminDinas
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'is_3t_tier' => ['required', 'integer', Rule::in(Region::THREE_T_TIERS)],
            'is_tertinggal' => ['required', 'boolean'],
            'is_terdepan' => ['required', 'boolean'],
            'is_terluar' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'is_3t_tier.required' => 'Pilih tingkat prioritas 3T.',
            'is_3t_tier.in' => 'Tingkat prioritas 3T harus 0, 1, atau 2.',
        ];
    }
}
