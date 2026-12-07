<?php

namespace App\Http\Requests\Admin;

use App\Models\Participant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminParticipantRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Participant|null $participant */
        $participant = $this->route('participant');

        return [
            'personal_number' => [
                'required',
                'digits:8',
                Rule::unique('participants', 'personal_number')->ignore($participant?->id),
            ],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'position' => ['required', 'string', 'min:2', 'max:100'],
            'uker_code' => ['required', 'string', 'min:2', 'max:100'],
            'branch_office' => ['required', 'string', 'min:2', 'max:150'],
            'email' => [
                'nullable',
                'email:rfc',
                'max:150',
                Rule::unique('participants', 'email')->ignore($participant?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9]{6,30}$/'],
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
            'personal_number.unique' => 'Personal Number sudah terdaftar.',
            'name.required' => 'Nama peserta wajib diisi.',
            'position.required' => 'Jabatan wajib diisi.',
            'uker_code.required' => 'Unit Kerja wajib diisi.',
            'branch_office.required' => 'Branch Office wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh peserta lain.',
            'phone.regex' => 'Nomor HP tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'personal_number' => 'Personal Number',
            'name' => 'Nama Peserta',
            'position' => 'Jabatan',
            'uker_code' => 'Unit Kerja',
            'branch_office' => 'Branch Office',
            'email' => 'Email',
            'phone' => 'Nomor HP',
        ];
    }
}
