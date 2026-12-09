<?php

namespace App\Http\Requests\Reports;

use App\Models\School;
use App\Services\Media\ExifExtractionService;
use App\Services\Spatial\SpatialDistanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDamageReportRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna memiliki otorisasi untuk membuat laporan.
     * Pelapor publik dan guru diizinkan secara terbuka (Tabel 15 PRD).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk penyimpanan laporan kerusakan baru (PBI-04).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['required', 'integer', Rule::exists('schools', 'id')->where('is_active', true)],
            'category_id' => ['required', 'integer', Rule::exists('facility_categories', 'id')->where('is_enabled', true)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'severity_level' => ['required', 'integer', 'min:1', 'max:5'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
            'submission_token' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * Validasi lanjutan: blokir pembuatan tiket apabila ada foto ber-GPS EXIF di luar radius 250m.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $photos = $this->file('photos');
            if (empty($photos) || ! is_array($photos)) {
                return;
            }

            $school = School::find($this->input('school_id'));
            $schoolCoords = $school?->getCoordinatesLatLng();
            if (! $schoolCoords) {
                return;
            }

            $exifService = app(ExifExtractionService::class);
            $spatialService = app(SpatialDistanceService::class);

            foreach ($photos as $photo) {
                if (! $photo instanceof UploadedFile || ! $photo->getRealPath()) {
                    continue;
                }

                $exif = $exifService->extract($photo->getRealPath());
                if (! $exif['has_gps'] || $exif['latitude'] === null || $exif['longitude'] === null) {
                    continue;
                }

                $distance = $spatialService->calculateDistance(
                    $exif['latitude'],
                    $exif['longitude'],
                    $schoolCoords['latitude'],
                    $schoolCoords['longitude']
                );

                if (! $spatialService->isWithinGeofence($distance)) {
                    $fileName = $photo->getClientOriginalName();
                    $validator->errors()->add(
                        'photos',
                        "Foto \"{$fileName}\" terdeteksi berjarak {$distance} meter dari titik sekolah (melebihi radius geofence 250m). Tiket laporan tidak dapat diterbitkan."
                    );
                }
            }
        });
    }

    /**
     * Pesan kustom kesalahan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'school_id.required' => 'Satuan pendidikan (sekolah) wajib dipilih.',
            'school_id.exists' => 'Sekolah yang dipilih tidak valid atau sedang nonaktif.',
            'category_id.required' => 'Kategori komponen fasilitas wajib dipilih.',
            'category_id.exists' => 'Kategori fasilitas yang dipilih tidak valid atau sedang dinonaktifkan.',
            'title.required' => 'Judul indikasi kerusakan wajib diisi.',
            'title.max' => 'Judul indikasi kerusakan maksimal 200 karakter.',
            'description.required' => 'Deskripsi detail kerusakan fisik wajib diisi.',
            'description.min' => 'Deskripsi detail kerusakan minimal 10 karakter.',
            'description.max' => 'Deskripsi detail kerusakan maksimal 1000 karakter.',
            'severity_level.required' => 'Tingkat urgensi kerusakan (skala 1–5) wajib dipilih.',
            'severity_level.between' => 'Tingkat urgensi kerusakan harus berada di antara skala 1 hingga 5.',
            'photos.max' => 'Maksimal 5 berkas foto bukti yang dapat diunggah sekaligus.',
            'photos.*.image' => 'Berkas bukti harus berupa gambar/foto yang valid.',
            'photos.*.mimes' => 'Format foto yang diizinkan hanya JPEG, JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran masing-masing berkas foto maksimal adalah 10 MB.',
        ];
    }
}

