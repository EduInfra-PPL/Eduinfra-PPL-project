<?php

namespace App\Actions\Reports;

use App\Models\DamageReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateDamageReportAction
{
    public function __construct(
        protected ?ProcessReportMediaAction $mediaAction = null
    ) {}

    /**
     * Eksekusi penyimpanan laporan kerusakan baru dengan nomor tiket unik.
     * Dilengkapi idempotency lock (anti double-submit) & DB::transaction (AGENT_RULE.md).
     *
     * @param array<string, mixed> $data
     */
    public function execute(array $data): DamageReport
    {
        $token = $data['submission_token'] ?? null;

        if (! empty($token)) {
            $actorScope = auth()->id() ?? ($data['reporter_id'] ?? 'guest');
            $doneKey = "damage_report_submit_done:{$actorScope}:{$token}";

            if ($existingId = Cache::get($doneKey)) {
                $existing = DamageReport::find($existingId);
                if ($existing) {
                    return $existing;
                }
            }

            return Cache::lock("damage_report_submit_lock:{$actorScope}:{$token}", 30)
                ->block(15, function () use ($data, $doneKey): DamageReport {
                    if ($existingId = Cache::get($doneKey)) {
                        $existing = DamageReport::find($existingId);
                        if ($existing) {
                            return $existing;
                        }
                    }

                    $report = $this->createReportInTransaction($data);
                    Cache::put($doneKey, $report->id, now()->addMinutes(5));

                    return $report;
                });
        }

        return $this->createReportInTransaction($data);
    }

    /**
     * Jalankan transaksi atomik pembuatan tiket laporan dan pemrosesan media.
     *
     * @param array<string, mixed> $data
     */
    protected function createReportInTransaction(array $data): DamageReport
    {
        $createdMediaPaths = [];

        try {
            return DB::transaction(function () use ($data, &$createdMediaPaths) {
                if (DB::getDriverName() === 'pgsql') {
                    DB::statement('SELECT pg_advisory_xact_lock(20260401)');
                }

                $year = date('Y');
                $ticketNum = $this->generateUniqueTicketNumber($year);

                $report = DamageReport::create([
                    'ticket_num' => $ticketNum,
                    'school_id' => $data['school_id'],
                    'category_id' => $data['category_id'],
                    'reporter_id' => auth()->id() ?? $data['reporter_id'] ?? null,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'severity_level' => (int) $data['severity_level'],
                    'status' => 'pending',
                ]);

                // Jika terdapat berkas foto bukti fisik yang dilampirkan (PBI-05)
                if (! empty($data['photos']) && is_array($data['photos'])) {
                    $mediaAction = $this->mediaAction ?? app(ProcessReportMediaAction::class);

                    foreach ($data['photos'] as $photo) {
                        if ($photo instanceof UploadedFile) {
                            $media = $mediaAction->execute($report, $photo);
                            $createdMediaPaths[] = $media->media_path;
                        }
                    }
                }

                return $report;
            });
        } catch (\Throwable $e) {
            if ($createdMediaPaths !== []) {
                Storage::disk('public')->delete($createdMediaPaths);
            }
            throw $e;
        }
    }

    /**
     * Generate format nomor tiket standar: RPT-YYYY-XXXX (contoh: RPT-2026-0892).
     * Memakai MAX(id) + 1 di bawah advisory lock agar bebas bentrok & penimpaan saat race condition.
     */
    protected function generateUniqueTicketNumber(string $year): string
    {
        $sequence = ((int) (DamageReport::max('id') ?? 0)) + 1;

        do {
            $suffix = str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $candidate = "RPT-{$year}-{$suffix}";
            $sequence++;
        } while (DamageReport::where('ticket_num', $candidate)->exists());

        return $candidate;
    }
}

