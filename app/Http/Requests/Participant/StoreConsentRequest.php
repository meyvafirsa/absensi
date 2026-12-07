<?php

namespace App\Http\Requests\Participant;

use App\Rules\SignatureImage;
use Illuminate\Foundation\Http\FormRequest;

class StoreConsentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'agree' => ['accepted'],
            'signature' => ['required', 'string', new SignatureImage],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'agree.accepted' => 'Anda harus membaca dan menyetujui surat pernyataan sebelum melanjutkan.',
            'signature.required' => 'Tanda tangan peserta wajib diisi sebelum menyetujui.',
            'signature.string' => 'Tanda tangan tidak valid. Silakan gambar ulang.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'agree' => 'persetujuan',
            'signature' => 'tanda tangan',
        ];
    }
}
