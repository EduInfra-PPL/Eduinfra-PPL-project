<?php

namespace App\Actions\Reports;

use App\Models\DamageReport;
use App\Models\ReportMedia;
use App\Services\Media\ExifExtractionService;
use App\Services\Media\ImagePrivacyStripperService;
use App\Services\Spatial\SpatialDistanceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Action Class untuk pemrosesan berkas media bukti fisik kerusakan.
 * Membungkus alur: Ekstraksi EXIF -> Kalkulasi Geofence 250m -> Privacy Stripper -> ACID Transaction.
 * Mematuhi prinsip Single Responsibility & Strict Thin Controller (AGENT_RULE.md).
 */
class ProcessReportMediaAction
{
    public function __construct(
        protected ExifExtractionService $exifService,
        protected SpatialDistanceService $spatialService,
        protected ImagePrivacyStripperService $stripperService,
    ) {}

    /**
     * Eksekusi pemrosesan dan penyimpanan media bukti kerusakan.
     *
     * @param DamageReport $report Laporan kerusakan target
     * @param UploadedFile $file Berkas foto yang diunggah
     * @return ReportMedia Record media yang tersimpan
     */
    public function execute(DamageReport $report, UploadedFile $file): ReportMedia
    {
        if (in_array($report->status, ['in_repair', 'resolved'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Media bukti pada laporan yang sedang dalam renovasi atau sudah selesai tidak dapat ditambahkan.',
            ]);
        }

        $realPath = $file->getRealPath();
        $originalFileName = $file->getClientOriginalName();
        $fileSize = $file->getSize() ?: 0;
        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $extension = $file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg';

        // 1. Ekstraksi Metadata EXIF GPS & Tanggal Pemotretan
        $exifData = $this->exifService->extract($realPath);

        // 2. Kalkulasi Jarak Spasial terhadap Koordinat Master Sekolah
        $distanceMeters = null;
        $isVerifiedLocation = false;

        if ($exifData['has_gps'] && $exifData['latitude'] !== null && $exifData['longitude'] !== null) {
            $school = $report->school;
            $schoolCoords = $school?->getCoordinatesLatLng();

            if ($schoolCoords) {
                $distanceMeters = $this->spatialService->calculateDistance(
                    $exifData['latitude'],
                    $exifData['longitude'],
                    $schoolCoords['latitude'],
                    $schoolCoords['longitude']
                );

                $isVerifiedLocation = $this->spatialService->isWithinGeofence($distanceMeters);
            }
        }

        // 3. Nama Berkas Unik & Path Penyimpanan Publik
        $randomFileName = Str::random(40) . '.' . strtolower($extension);
        $relativeDirectory = 'reports/media';
        $relativePath = $relativeDirectory . '/' . $randomFileName;
        $absoluteDestination = Storage::disk('public')->path($relativePath);

        // 4. Privacy Stripping: Bersihkan metadata serial number kamera & IMEI sebelum disimpan
        $stripped = $this->stripperService->stripAndSave($realPath, $absoluteDestination);

        // Tolak penyimpanan jika privacy stripper gagal agar metadata perangkat mentah tidak bocor ke disk publik
        if (!$stripped || !file_exists($absoluteDestination)) {
            @unlink($absoluteDestination);

            Log::warning('ImagePrivacyStripperService gagal membersihkan metadata EXIF; unggahan foto ditolak demi privasi.', [
                'report_id' => $report->id,
                'file_name' => $originalFileName,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
            ]);

            throw ValidationException::withMessages([
                'file' => 'Berkas foto gagal diproses untuk pembersihan metadata privasi. Pastikan foto tidak rusak dan berformat JPEG, PNG, atau WebP valid.',
            ]);
        }

        // 5. Simpan Record ke Database dalam DB::transaction dengan lock baris laporan (bersihkan file jika transaksi gagal)
        try {
            return DB::transaction(function () use (
                $report,
                $relativePath,
                $originalFileName,
                $fileSize,
                $mimeType,
                $exifData,
                $distanceMeters,
                $isVerifiedLocation
            ) {
                $lockedReport = DamageReport::query()
                    ->whereKey($report->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array($lockedReport->status, ['in_repair', 'resolved'], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Media bukti pada laporan yang sedang dalam renovasi atau sudah selesai tidak dapat ditambahkan.',
                    ]);
                }

                return ReportMedia::create([
                    'report_id' => $lockedReport->id,
                    'media_path' => $relativePath,
                    'file_name' => $originalFileName,
                    'file_size' => $fileSize,
                    'mime_type' => $mimeType,
                    'exif_lat' => $exifData['latitude'],
                    'exif_lng' => $exifData['longitude'],
                    'captured_at' => $exifData['captured_at'],
                    'distance_meters' => $distanceMeters,
                    'is_verified_location' => $isVerifiedLocation,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($relativePath);
            throw $e;
        }
    }
}
