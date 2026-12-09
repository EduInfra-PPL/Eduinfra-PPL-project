<?php

namespace App\Http\Requests\Fraud;

use App\Models\DisputeTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDisputeTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->canPerformFieldAudit();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(array_keys(DisputeTicket::STATUSES))],
            'investigator_id' => ['nullable', 'integer', 'exists:users,id'],
            'handling_stage' => ['nullable', 'string', 'max:100'],
            'assigned_team' => ['nullable', 'string', 'max:180'],
            'next_action_note' => ['nullable', 'string', 'max:220'],
            'verdict' => ['nullable', 'string', 'max:2000'],
            'freeze_escrow' => ['nullable', 'boolean'],
            'sp1_issued' => ['nullable', 'boolean'],
            'blacklist_recommended' => ['nullable', 'boolean'],
            'irjen_escalated' => ['nullable', 'boolean'],
            'new_evidence_files' => ['nullable', 'array', 'max:5'],
            'new_evidence_files.*' => ['file', 'mimes:jpg,jpeg,png,pdf,xlsx,xls,csv', 'max:10240'],
        ];
    }
}
