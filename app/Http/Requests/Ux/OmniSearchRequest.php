<?php

namespace App\Http\Requests\Ux;

use Illuminate\Foundation\Http\FormRequest;

class OmniSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
        ];
    }

    public function keyword(): string
    {
        return trim((string) $this->validated('q', ''));
    }
}
