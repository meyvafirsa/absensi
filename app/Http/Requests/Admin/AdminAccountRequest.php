<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $password = $this->input('password');

        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'password' => filled($password) ? (string) $password : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Admin|null $admin */
        $admin = $this->route('admin');

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => [
                'required',
                'email:rfc',
                'max:150',
                Rule::unique('admins', 'email')->ignore($admin?->id),
            ],
            'password' => [
                $admin ? 'nullable' : 'required',
                'string',
                'min:8',
                'max:255',
                'confirmed',
            ],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama admin wajib diisi.',
            'name.min' => 'Nama admin terlalu pendek.',
            'name.max' => 'Nama admin maksimal 150 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun admin lain.',
            'password.required' => 'Kata sandi wajib diisi untuk akun baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama admin',
            'email' => 'email',
            'password' => 'kata sandi',
            'is_active' => 'status aktif',
        ];
    }
}
