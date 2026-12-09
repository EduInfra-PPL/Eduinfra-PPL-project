<?php

namespace App\Actions\Fraud\Concerns;

use Illuminate\Http\UploadedFile;

trait StoresFraudEvidence
{
    /**
     * Simpan berkas bukti digital ke storage public dan hitung hash integritas SHA-256.
     *
     * @param array<int, UploadedFile> $files
     * @return array<int, array<string, mixed>>
     */
    protected function storeEvidenceFiles(array $files, string $ticketCode): array
    {
        $stored = [];
        $folder = 'fraud-evidence/'.strtolower(str_replace('#', '', $ticketCode));

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $originalName = $file->getClientOriginalName();
            $path = $file->store($folder, 'public');
            $realPath = $file->getRealPath();
            $sha256 = ($realPath && is_file($realPath))
                ? hash_file('sha256', $realPath)
                : hash('sha256', $originalName.microtime());

            $stored[] = [
                'name' => $originalName,
                'path' => $path,
                'mime' => $file->getClientMimeType(),
                'size_kb' => round($file->getSize() / 1024, 1),
                'sha256' => substr($sha256, 0, 24),
                'uploaded_at' => now()->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB',
            ];
        }

        return $stored;
    }
}
