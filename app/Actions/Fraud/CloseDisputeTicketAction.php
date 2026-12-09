<?php

namespace App\Actions\Fraud;

use App\Models\DisputeTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menutup/mengarsipkan tiket investigasi selesai (Operasi D ERD: Tutup tiket selesai).
 * Jejak audit forensik tetap dipertahankan tanpa penghapusan destruktif.
 */
class CloseDisputeTicketAction
{
    public function execute(DisputeTicket $ticket, User $actor, ?string $verdict = null): DisputeTicket
    {
        return DB::transaction(function () use ($ticket, $actor, $verdict) {
            $ticket->fill([
                'status' => DisputeTicket::STATUS_DISMISSED,
                'handling_stage' => 'Kasus Ditutup & Diarsipkan',
                'escrow_frozen' => false,
                'investigator_id' => $ticket->investigator_id ?? $actor->id,
                'verdict' => $verdict ?: ($ticket->verdict ?: 'Kasus dinyatakan selesai dan diarsipkan oleh tim audit.'),
                'next_action_note' => 'Arsip Log Forensik Tersimpan',
                'resolved_at' => now(),
            ]);

            $ticket->appendAuditEntry(
                $actor->name,
                'TUTUP_TIKET_SELESAI',
                "Tiket {$ticket->ticket_code} ditutup & diarsipkan. Putusan: {$ticket->verdict}"
            );

            $ticket->save();

            return $ticket;
        });
    }
}
