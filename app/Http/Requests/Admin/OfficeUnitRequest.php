<?php

namespace App\Http\Requests\Admin;

use App\Models\OfficeUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OfficeUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'uker_code' => Str::upper(trim((string) $this->input('uker_code'))),
            'branch_office' => Str::squish((string) $this->input('branch_office')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var OfficeUnit|null $officeUnit */
        $officeUnit = $this->route('office_unit') ?? $this->route('officeUnit');

        return [
            'uker_code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9._\/-]+$/',
                Rule::unique('office_units', 'uker_code')->ignore($officeUnit?->id),
            ],
            'branch_office' => ['required', 'string', 'max:150'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'uker_code.required' => 'Kode Uker wajib diisi.',
            'uker_code.max' => 'Kode Uker maksimal 30 karakter.',
            'uker_code.regex' => 'Kode Uker hanya boleh berisi huruf, angka, titik, garis miring, garis bawah, atau tanda hubung.',
            'uker_code.unique' => 'Kode Uker sudah terdaftar.',
            'branch_office.required' => 'Kantor Cabang wajib diisi.',
            'branch_office.max' => 'Kantor Cabang maksimal 150 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'uker_code' => 'Kode Uker',
            'branch_office' => 'Kantor Cabang',
            'is_active' => 'status aktif',
        ];
    }
}
