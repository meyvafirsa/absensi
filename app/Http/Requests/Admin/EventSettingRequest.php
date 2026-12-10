<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class EventSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'event_name' => Str::squish((string) $this->input('event_name')),
            'organizer' => filled($this->input('organizer')) ? Str::squish((string) $this->input('organizer')) : null,
            'event_location' => filled($this->input('event_location')) ? Str::squish((string) $this->input('event_location')) : null,
            'description' => filled($this->input('description')) ? trim((string) $this->input('description')) : null,
            'website_url' => filled($this->input('website_url')) ? trim((string) $this->input('website_url')) : null,
            'contact_email' => filled($this->input('contact_email'))
                ? Str::lower(trim((string) $this->input('contact_email')))
                : null,
            'contact_phone' => filled($this->input('contact_phone'))
                ? trim((string) $this->input('contact_phone'))
                : null,
            'letter_prefix' => filled($this->input('letter_prefix'))
                ? Str::upper(Str::squish((string) $this->input('letter_prefix')))
                : null,
            'remove_logo' => $this->boolean('remove_logo'),
            'remove_logo_left' => $this->boolean('remove_logo_left'),
            'remove_logo_right' => $this->boolean('remove_logo_right'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_name' => ['required', 'string', 'max:150'],
            'organizer' => ['nullable', 'string', 'max:150'],
            'event_date' => ['nullable', 'date'],
            'event_location' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'contact_email' => ['nullable', 'email:rfc', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{6,30}$/'],
            'letter_prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:2048'],
            'logo_left' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'mimetypes:image/png,image/jpeg', 'max:2048'],
            'logo_right' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'mimetypes:image/png,image/jpeg', 'max:2048'],
            'remove_logo' => ['boolean'],
            'remove_logo_left' => ['boolean'],
            'remove_logo_right' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_name.required' => 'Nama acara wajib diisi.',
            'event_name.max' => 'Nama acara maksimal 150 karakter.',
            'event_date.date' => 'Tanggal acara tidak valid.',
            'website_url.url' => 'Alamat website harus diawali http:// atau https://.',
            'contact_email.email' => 'Format email kontak tidak valid.',
            'contact_phone.regex' => 'Nomor kontak tidak valid.',
            'letter_prefix.max' => 'Awalan nomor Lembar Komitmen maksimal 20 karakter.',
            'letter_prefix.regex' => 'Awalan nomor Lembar Komitmen hanya boleh berisi huruf dan angka.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, atau WEBP.',
            'logo.mimetypes' => 'Berkas logo bukan gambar yang valid.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'logo_left.mimes' => 'Logo kiri harus berformat PNG atau JPG.',
            'logo_left.mimetypes' => 'Berkas logo kiri bukan gambar yang valid.',
            'logo_left.max' => 'Ukuran logo kiri maksimal 2 MB.',
            'logo_right.mimes' => 'Logo kanan harus berformat PNG atau JPG.',
            'logo_right.mimetypes' => 'Berkas logo kanan bukan gambar yang valid.',
            'logo_right.max' => 'Ukuran logo kanan maksimal 2 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'event_name' => 'nama acara',
            'organizer' => 'penyelenggara',
            'event_date' => 'tanggal acara',
            'event_location' => 'lokasi acara',
            'description' => 'deskripsi',
            'website_url' => 'alamat website',
            'contact_email' => 'email kontak',
            'contact_phone' => 'nomor kontak',
            'letter_prefix' => 'awalan nomor Lembar Komitmen',
            'logo' => 'logo',
            'logo_left' => 'logo kiri',
            'logo_right' => 'logo kanan',
        ];
    }
}
