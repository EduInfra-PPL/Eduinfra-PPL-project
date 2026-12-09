<?php

namespace App\Actions\Regions;

use Illuminate\Http\UploadedFile;
use JsonException;

/**
 * Impor batas wilayah dari berkas .geojson/.json yang diunggah admin (FR-02).
 * Berkas boleh berisi FeatureCollection atau satu Feature; tiap fitur diproses oleh ImportRegionsAction.
 */
class ImportRegionFileAction
{
    /** Batas jumlah fitur per berkas, sama dengan endpoint API impor. */
    public const MAX_FEATURES = 500;

    public function __construct(private ImportRegionsAction $import) {}

    /**
     * @return array{created: int, updated: int, failed: int, errors: array<int, array{row: int, code: mixed, message: string}>}
     *
     * @throws InvalidGeoJsonException
     */
    public function execute(UploadedFile $file): array
    {
        try {
            $data = json_decode((string) $file->get(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidGeoJsonException('Berkas bukan JSON yang valid.');
        }

        $features = match (is_array($data) ? ($data['type'] ?? null) : null) {
            'FeatureCollection' => $data['features'] ?? null,
            'Feature' => [$data],
            default => null,
        };

        if (! is_array($features) || $features === []) {
            throw new InvalidGeoJsonException('Berkas harus berupa GeoJSON FeatureCollection atau Feature dengan minimal satu fitur.');
        }
        if (count($features) > self::MAX_FEATURES) {
            throw new InvalidGeoJsonException('Satu berkas maksimal berisi '.self::MAX_FEATURES.' fitur. Pecah berkas menjadi beberapa bagian.');
        }

        return $this->import->execute(array_values($features));
    }
}
