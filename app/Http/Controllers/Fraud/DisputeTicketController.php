<?php

namespace App\Http\Controllers\Fraud;

use App\Actions\Fraud\CloseDisputeTicketAction;
use App\Actions\Fraud\CreateDisputeTicketAction;
use App\Actions\Fraud\ExecuteFraudProtocolAction;
use App\Actions\Fraud\GetFraudReportFormContextAction;
use App\Actions\Fraud\ListDisputeTicketsAction;
use App\Actions\Fraud\UpdateDisputeTicketAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Fraud\ExecuteFraudProtocolRequest;
use App\Http\Requests\Fraud\StoreDisputeTicketRequest;
use App\Http\Requests\Fraud\UpdateDisputeTicketRequest;
use App\Models\DisputeTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller DisputeTicket (Domain 5 — Entitas 15 PRD / PBI-15 Investigasi Dugaan Fraud).
 * Mematuhi prinsip Strict Thin Controller (AGENT_RULE.md).
 */
class DisputeTicketController extends Controller
{
    public function index(Request $request, ListDisputeTicketsAction $action): View
    {
        $data = $action->execute($request->only(['segment', 'risk', 'category', 'region', 'fraud_q']));

        return view('fraud.index', $data);
    }

    public function create(GetFraudReportFormContextAction $action): View
    {
        return view('fraud.create', $action->execute());
    }

    public function store(StoreDisputeTicketRequest $request, CreateDisputeTicketAction $action): RedirectResponse
    {
        $ticket = $action->execute(
            $request->validated(),
            $request->user(),
            $request->file('evidence_files', [])
        );

        $targetRoute = $request->user()->canPerformFieldAudit()
            ? route('fraud.index')
            : route('dashboard');

        return redirect($targetRoute)
            ->with('status', "Tiket investigasi #{$ticket->ticket_code} berhasil diterbitkan & tercatat pada audit trail BSrE.");
    }

    public function show(Request $request, DisputeTicket $ticket): View|JsonResponse
    {
        $ticket->load(['school.region', 'project.vendor', 'reporter', 'investigator']);

        if ($request->wantsJson()) {
            return response()->json(['data' => $ticket]);
        }

        return view('fraud.show', ['ticket' => $ticket]);
    }

    public function update(
        UpdateDisputeTicketRequest $request,
        DisputeTicket $ticket,
        UpdateDisputeTicketAction $action
    ): RedirectResponse {
        $updated = $action->execute(
            $ticket,
            $request->validated(),
            $request->user(),
            $request->file('new_evidence_files', [])
        );

        return redirect()->back()
            ->with('status', "Tindak lanjut tiket #{$updated->ticket_code} berhasil diperbarui ({$updated->status_label}).");
    }

    public function executeProtocol(
        ExecuteFraudProtocolRequest $request,
        DisputeTicket $ticket,
        ExecuteFraudProtocolAction $action
    ): RedirectResponse {
        $updated = $action->execute(
            $ticket,
            $request->validated('action_type'),
            $request->user(),
            $request->validated('note')
        );

        return redirect()->back()
            ->with('status', "Protokol penindakan cepat berhasil dijalankan pada tiket #{$updated->ticket_code}.");
    }

    public function destroy(
        Request $request,
        DisputeTicket $ticket,
        CloseDisputeTicketAction $action
    ): RedirectResponse {
        $closed = $action->execute($ticket, $request->user(), $request->input('verdict'));

        return redirect()->back()
            ->with('status', "Tiket #{$closed->ticket_code} telah ditutup dan diarsipkan pada log forensik.");
    }
}
