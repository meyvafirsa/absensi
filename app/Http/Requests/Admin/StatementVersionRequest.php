<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StatementVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'body' => str_replace(["\r\n", "\r"], "\n", trim((string) $this->input('body'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'min:20', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul Lembar Komitmen wajib diisi.',
            'title.max' => 'Judul Lembar Komitmen maksimal 200 karakter.',
            'body.required' => 'Isi Lembar Komitmen wajib diisi.',
            'body.min' => 'Isi Lembar Komitmen terlalu pendek (minimal 20 karakter).',
            'body.max' => 'Isi Lembar Komitmen maksimal 20.000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul Lembar Komitmen',
            'body' => 'isi Lembar Komitmen',
        ];
    }
}
