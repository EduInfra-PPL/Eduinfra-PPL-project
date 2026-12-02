<?php

namespace App\Http\Requests\Reports;

use App\Enums\UserRole;
use App\Models\AuditLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAuditLogRequest extends FormRequest
{
    /**
     * Hanya Auditor/Relawan dan Admin Dinas yang berwenang mencatat hasil inspeksi (PBI-06).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && in_array($user->role_enum, [
            UserRole::AuditorRelawan->value,
            UserRole::AdminDinas->value,
        ], true);
    }

    /**
     * Aturan validasi pencatatan log verifikasi audit lapangan (PBI-06 / SCRUM-32).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'inspection_date' => ['required', 'date'],
            'physical_score' => ['required', 'numeric', 'min:0', 'max:5'],
            'audit_status' => ['required', 'string', Rule::in(AuditLog::STATUSES)],
            'notes' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inspection_date.required' => 'Tanggal pelaksanaan inspeksi lapangan wajib diisi.',
            'inspection_date.date' => 'Format tanggal inspeksi tidak valid.',
            'physical_score.required' => 'Skor kondisi fisik hasil inspeksi wajib diisi.',
            'physical_score.numeric' => 'Skor kondisi fisik harus berupa angka.',
            'physical_score.min' => 'Skor kondisi fisik minimal adalah 0.0.',
            'physical_score.max' => 'Skor kondisi fisik maksimal adalah 5.0.',
            'audit_status.required' => 'Status keputusan audit wajib dipilih.',
            'audit_status.in' => 'Status audit harus berupa Approved, Needs_Review, atau Rejected.',
            'notes.required' => 'Catatan temuan inspeksi lapangan wajib diisi.',
            'notes.min' => 'Catatan temuan inspeksi minimal 10 karakter.',
            'notes.max' => 'Catatan temuan inspeksi maksimal 1000 karakter.',
        ];
    }
}
