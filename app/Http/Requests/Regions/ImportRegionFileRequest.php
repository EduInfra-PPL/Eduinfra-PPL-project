<?php

namespace App\Http\Requests\Regions;

use Illuminate\Foundation\Http\FormRequest;

/** Unggah berkas GeoJSON batas wilayah dari halaman admin (FR-02). Isi berkas divalidasi di Action. */
class ImportRegionFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware EnsureAdminDinas
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:geojson,json', 'max:20480'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas GeoJSON yang akan diimpor.',
            'file.uploaded' => 'Berkas gagal diunggah. Ukurannya kemungkinan melebihi batas unggah server.',
            'file.extensions' => 'Berkas harus berekstensi .geojson atau .json.',
            'file.max' => 'Ukuran berkas maksimal 20 MB.',
        ];
    }
}
