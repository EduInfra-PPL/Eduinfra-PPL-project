<?php

namespace App\Http\Requests\Renovasi;

use Illuminate\Foundation\Http\FormRequest;

class StoreCostEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('approval_status') ?: 'Pending';
        if ($this->input('submit_mode') === 'draft') {
            $status = 'Pending';
        }

        $multiplier = $this->input('index_multiplier');

        $this->merge([
            'category_group' => trim((string) ($this->input('category_group') ?: 'II. PEKERJAAN STRUKTUR RANGKA ATAP & DINDING (SNI)')),
            'unit' => trim((string) ($this->input('unit') ?: 'paket')),
            'index_multiplier' => ($multiplier !== null && $multiplier !== '') ? (float) $multiplier : 1.00,
            'approval_status' => ucfirst(strtolower((string) $status)),
        ]);
    }

    public function rules(): array
    {
        return [
            'item_code' => ['nullable', 'string', 'max:20'],
            'category_group' => ['required', 'string', 'max:150'],
            'facility_category_id' => ['nullable', 'integer', 'exists:facility_categories,id'],
            'item_name' => ['required', 'string', 'max:255'],
            'specs' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:40'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'unit_price' => ['required', 'numeric', 'min:1000', 'max:99999999999'],
            'index_multiplier' => ['required', 'numeric', 'min:0.5', 'max:3.0'],
            'approval_status' => ['required', 'in:Approved,Pending,Rejected'],
            'revision_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'item_name.required' => 'Nama item pekerjaan RAB wajib diisi.',
            'category_group.required' => 'Kelompok kategori pekerjaan wajib dipilih.',
            'quantity.required' => 'Volume pekerjaan wajib diisi.',
            'quantity.min' => 'Volume pekerjaan minimal 0,01.',
            'unit.required' => 'Satuan ukur pekerjaan wajib diisi.',
            'unit_price.required' => 'Harga satuan acuan wajib diisi.',
            'unit_price.min' => 'Harga satuan minimal Rp 1.000.',
        ];
    }
}
