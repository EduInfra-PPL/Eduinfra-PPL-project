<?php

namespace App\Http\Requests\Reports;

use App\Models\DamageReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDamageReportRequest extends FormRequest
{
    /**
     * Hanya pelapor asli atau Admin Dinas yang boleh mengoreksi laporan kerusakan.
     */
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report instanceof DamageReport && $report->isManageableBy($this->user());
    }

    /**
     * Aturan validasi koreksi laporan kerusakan yang masih berstatus pending (PBI-04 / PBI-06).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'required', 'integer', Rule::exists('facility_categories', 'id')->where('is_enabled', true)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'severity_level' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori fasilitas wajib dipilih.',
            'category_id.exists' => 'Kategori fasilitas yang dipilih tidak valid atau sedang dinonaktifkan.',
            'title.required' => 'Judul laporan kerusakan wajib diisi.',
            'title.max' => 'Judul laporan maksimal 200 karakter.',
            'description.required' => 'Deskripsi kerusakan wajib diisi.',
            'description.min' => 'Deskripsi kerusakan minimal 10 karakter.',
            'description.max' => 'Deskripsi kerusakan maksimal 1000 karakter.',
            'severity_level.required' => 'Tingkat keparahan (1-5) wajib dipilih.',
            'severity_level.min' => 'Skala keparahan minimal 1.',
            'severity_level.max' => 'Skala keparahan maksimal 5.',
        ];
    }
}
