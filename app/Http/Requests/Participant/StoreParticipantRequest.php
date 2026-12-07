<?php

namespace App\Http\Requests\Participant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[^0-9+]/', '', (string) $this->input('phone'));

        $this->merge([
            'personal_number' => Str::upper(trim((string) $this->input('personal_number'))),
            'name' => Str::squish((string) $this->input('name')),
            'position' => Str::squish((string) $this->input('position')),
            'uker_code' => Str::squish((string) $this->input('uker_code')),
            'branch_office' => Str::squish((string) $this->input('branch_office')),
            'email' => filled($this->input('email'))
                ? Str::lower(trim((string) $this->input('email')))
                : null,
            'phone' => filled($phone) ? $phone : null,
        ]);
    }

    /**
     * Tahap pertama hanya memvalidasi PN. Jika PN tidak ditemukan,
     * controller akan meminta identitas tambahan sebelum membuat peserta.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'personal_number' => ['required', 'digits:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'personal_number.required' => 'Personal Number wajib diisi.',
            'personal_number.digits' => 'Personal Number harus terdiri dari 8 digit angka.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'personal_number' => 'Personal Number',
        ];
    }
}
