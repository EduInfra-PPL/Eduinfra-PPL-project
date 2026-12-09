<?php

namespace App\Http\Requests\Fraud;

use App\Models\DisputeTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisputeTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) ($this->user()->is_verified ?? false);
    }

    public function rules(): array
    {
        return [
            'risk_level' => ['required', 'string', Rule::in(array_keys(DisputeTicket::RISK_LEVELS))],
            'project_id' => ['nullable', 'integer', 'exists:repair_projects,id'],
            'damage_report_id' => ['nullable', 'integer', 'exists:damage_reports,id'],
            'target_school_name' => ['nullable', 'string', 'max:180'],
            'target_region_name' => ['nullable', 'string', 'max:180'],
            'target_vendor_name' => ['nullable', 'string', 'max:180'],
            'project_value' => ['nullable', 'integer', 'min:0'],
            'potential_loss_amount' => ['nullable', 'integer', 'min:0'],
            'violation_types' => ['required', 'array', 'min:1'],
            'violation_types.*' => ['string', Rule::in(array_keys(DisputeTicket::VIOLATION_TYPES))],
            'indication_title' => ['nullable', 'string', 'max:200'],
            'claim_detail' => ['required', 'string', 'min:20', 'max:5000'],
            'evidence_files' => ['nullable', 'array', 'max:5'],
            'evidence_files.*' => ['file', 'mimes:jpg,jpeg,png,pdf,xlsx,xls,csv,json,geojson,kml,mp4', 'max:10240'],
            'freeze_escrow' => ['nullable', 'boolean'],
            'issue_sp1' => ['nullable', 'boolean'],
            'recommend_blacklist' => ['nullable', 'boolean'],
            'escalate_irjen' => ['nullable', 'boolean'],
            'integrity_confirmed' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'risk_level.required' => 'Pilih tingkat risiko investigasi terlebih dahulu.',
            'violation_types.required' => 'Pilih minimal satu tipologi indikasi pelanggaran.',
            'violation_types.min' => 'Pilih minimal satu tipologi indikasi pelanggaran.',
            'claim_detail.required' => 'Uraian kronologi & fakta temuan investigasi wajib diisi.',
            'claim_detail.min' => 'Uraian kronologi minimal 20 karakter agar cukup jelas untuk tim audit.',
            'evidence_files.max' => 'Maksimal 5 berkas bukti digital per pengiriman.',
            'evidence_files.*.max' => 'Ukuran setiap berkas bukti maksimal 10 MB.',
            'integrity_confirmed.accepted' => 'Anda wajib menyetujui pernyataan sumpah integritas laporan forensik.',
        ];
    }
}
