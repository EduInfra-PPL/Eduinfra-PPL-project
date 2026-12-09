<?php

namespace App\Actions\Fraud;

use App\Models\DisputeTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Mengeksekusi protokol penindakan cepat Satgas Dugaan Fraud pada tiket terpilih (PBI-15).
 */
class ExecuteFraudProtocolAction
{
    public function execute(DisputeTicket $ticket, string $actionType, User $actor, ?string $note = null): DisputeTicket
    {
        return DB::transaction(function () use ($ticket, $actionType, $actor, $note) {
            if (! $ticket->investigator_id) {
                $ticket->investigator_id = $actor->id;
            }

            [$auditAction, $defaultDetail] = match ($actionType) {
                'freeze_escrow' => $this->applyFreezeEscrow($ticket, true),
                'unfreeze_escrow' => $this->applyFreezeEscrow($ticket, false),
                'issue_sp1' => $this->applyIssueSp1($ticket),
                'dispatch_tpk' => $this->applyDispatchTpk($ticket),
                'recommend_blacklist' => $this->applyBlacklist($ticket),
                'escalate_irjen' => $this->applyEscalateIrjen($ticket),
                'resolve_ticket' => $this->applyClose($ticket, DisputeTicket::STATUS_RESOLVED, 'Terselesaikan & Dipulihkan'),
                'close_dismissed' => $this->applyClose($ticket, DisputeTicket::STATUS_DISMISSED, 'Kasus Ditutup (Gugur / Clear)'),
            };

            $detail = $note ? "{$defaultDetail} Catatan: {$note}" : $defaultDetail;
            $ticket->appendAuditEntry($actor->name, $auditAction, $detail);
            $ticket->save();

            return $ticket->fresh(['school.region', 'project.vendor', 'reporter', 'investigator']);
        });
    }

    /** @return array{0: string, 1: string} */
    private function applyFreezeEscrow(DisputeTicket $ticket, bool $freeze): array
    {
        $ticket->escrow_frozen = $freeze;
        if ($freeze) {
            $ticket->status = DisputeTicket::STATUS_UNDER_INVESTIGATION;
            $ticket->handling_stage = 'Pembekuan Escrow & Audit';
            $ticket->next_action_note = 'Saldo Escrow Dibekukan Sementara';

            return ['PROTOKOL_FREEZE_ESCROW', "Rekening escrow proyek terkait tiket {$ticket->ticket_code} dibekukan sementara."];
        }

        $ticket->next_action_note = 'Pembekuan Escrow Dicabut';

        return ['PROTOKOL_UNFREEZE_ESCROW', "Pembekuan rekening escrow tiket {$ticket->ticket_code} dicabut setelah klarifikasi."];
    }

    /** @return array{0: string, 1: string} */
    private function applyIssueSp1(DisputeTicket $ticket): array
    {
        $ticket->sp1_issued = true;
        $ticket->status = DisputeTicket::STATUS_UNDER_INVESTIGATION;
        $ticket->next_action_note = 'Surat Panggilan SP-1 Terkirim (2x24 Jam)';

        return ['PANGGILAN_KLARIFIKASI_SP1', "Surat Panggilan Klarifikasi Khusus (SP-1) diterbitkan kepada {$ticket->target_vendor_name}."];
    }

    /** @return array{0: string, 1: string} */
    private function applyDispatchTpk(DisputeTicket $ticket): array
    {
        $ticket->status = DisputeTicket::STATUS_UNDER_INVESTIGATION;
        $ticket->handling_stage = 'Audit Forensik Lapangan';
        $ticket->next_action_note = 'Tim TPK Lapangan Diterjunkan';

        return ['TERJUNKAN_TIM_TPK', "Tim TPK Lapangan diterjunkan untuk inspeksi fisik di {$ticket->target_school_name}."];
    }

    /** @return array{0: string, 1: string} */
    private function applyBlacklist(DisputeTicket $ticket): array
    {
        $ticket->blacklist_recommended = true;
        $ticket->status = DisputeTicket::STATUS_UNDER_INVESTIGATION;
        $ticket->next_action_note = 'Rekomendasi Blacklist Vendor LPJK Diajukan';

        return ['REKOMENDASI_BLACKLIST_LPJK', "Rekomendasi daftar hitam (blacklist) LPJK diajukan untuk {$ticket->target_vendor_name}."];
    }

    /** @return array{0: string, 1: string} */
    private function applyEscalateIrjen(DisputeTicket $ticket): array
    {
        $ticket->irjen_escalated = true;
        $ticket->status = DisputeTicket::STATUS_UNDER_INVESTIGATION;
        $ticket->handling_stage = 'Eskalasi ke Irjen & APH';
        $ticket->next_action_note = 'Berkas Dilimpahkan ke Irjen & Tipikor';

        return ['ESKALASI_IRJEN_APH', "Tiket {$ticket->ticket_code} dieskalasi resmi ke Inspektorat Jenderal & APH."];
    }

    /** @return array{0: string, 1: string} */
    private function applyClose(DisputeTicket $ticket, string $status, string $stage): array
    {
        $ticket->status = $status;
        $ticket->handling_stage = $stage;
        $ticket->escrow_frozen = false;
        $ticket->resolved_at = now();
        $ticket->next_action_note = 'Kasus Dinyatakan Selesai & Diarsipkan';

        return ['PENUTUPAN_KASUS', "Tiket {$ticket->ticket_code} ditutup dengan status {$status}."];
    }
}
