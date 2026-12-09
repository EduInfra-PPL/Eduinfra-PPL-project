<?php

namespace App\Actions\Fraud;

use App\Actions\Fraud\Concerns\StoresFraudEvidence;
use App\Models\DisputeTicket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Memperbarui status investigasi, penugasan auditor, putusan, dan lampiran bukti lanjutan (PBI-15).
 */
class UpdateDisputeTicketAction
{
    use StoresFraudEvidence;

    /**
     * @param array<string, mixed> $validated
     * @param array<int, UploadedFile> $files
     */
    public function execute(DisputeTicket $ticket, array $validated, User $actor, array $files = []): DisputeTicket
    {
        return DB::transaction(function () use ($ticket, $validated, $actor, $files) {
            $oldStatus = $ticket->status;
            $newStatus = $validated['status'];

            $existingFiles = is_array($ticket->evidence_files) ? $ticket->evidence_files : [];
            $newFiles = $this->storeEvidenceFiles($files, $ticket->ticket_code);
            $mergedFiles = array_merge($existingFiles, $newFiles);

            $isClosing = in_array($newStatus, [DisputeTicket::STATUS_RESOLVED, DisputeTicket::STATUS_DISMISSED], true);

            $ticket->fill([
                'status' => $newStatus,
                'investigator_id' => $validated['investigator_id'] ?? $ticket->investigator_id ?? $actor->id,
                'handling_stage' => $validated['handling_stage'] ?? $ticket->handling_stage,
                'assigned_team' => $validated['assigned_team'] ?? $ticket->assigned_team,
                'next_action_note' => $validated['next_action_note'] ?? $ticket->next_action_note,
                'verdict' => $validated['verdict'] ?? $ticket->verdict,
                'escrow_frozen' => array_key_exists('freeze_escrow', $validated) ? (bool) $validated['freeze_escrow'] : $ticket->escrow_frozen,
                'sp1_issued' => array_key_exists('sp1_issued', $validated) ? (bool) $validated['sp1_issued'] : $ticket->sp1_issued,
                'blacklist_recommended' => array_key_exists('blacklist_recommended', $validated) ? (bool) $validated['blacklist_recommended'] : $ticket->blacklist_recommended,
                'irjen_escalated' => array_key_exists('irjen_escalated', $validated) ? (bool) $validated['irjen_escalated'] : $ticket->irjen_escalated,
                'evidence_files' => $mergedFiles,
                'resolved_at' => $isClosing ? ($ticket->resolved_at ?? now()) : null,
            ]);

            if (count($newFiles) > 0) {
                $ticket->evidence_summary = count($mergedFiles).' Berkas Bukti Digital Terverifikasi';
            }

            $detail = "Status diperbarui dari {$oldStatus} ke {$newStatus}.";
            if (! empty($validated['verdict'])) {
                $detail .= ' Catatan putusan: '.$validated['verdict'];
            }

            $ticket->appendAuditEntry($actor->name, 'TINDAK_LANJUT_INVESTIGASI', $detail);
            $ticket->save();

            return $ticket->fresh(['school.region', 'project.vendor', 'reporter', 'investigator']);
        });
    }
}
