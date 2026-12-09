<?php

namespace App\Http\Requests\Fraud;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExecuteFraudProtocolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->canPerformFieldAudit();
    }

    public function rules(): array
    {
        return [
            'action_type' => [
                'required',
                'string',
                Rule::in([
                    'freeze_escrow',
                    'unfreeze_escrow',
                    'issue_sp1',
                    'dispatch_tpk',
                    'recommend_blacklist',
                    'escalate_irjen',
                    'resolve_ticket',
                    'close_dismissed',
                ]),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
