<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

final class RegistrationRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        return route('events.show', $this->route('slug')).'#daftar';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower((string) $this->input('email')),
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            // "|" ialah pemisah dalam checksum SecurePay.
            'name' => ['required', 'string', 'max:100', 'not_regex:/\|/'],
            'email' => ['required', 'email:rfc', 'max:150', 'not_regex:/\|/'],
            'phone' => ['required', 'regex:/^\+60\d{8,10}$/'],
            'marketing_consent' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Masukkan nama penuh.',
            'name.max' => 'Nama ini terlalu panjang.',
            'name.not_regex' => 'Nama tidak boleh mengandungi simbol |.',
            'email.*' => 'Masukkan emel yang betul, contohnya nama@contoh.com.',
            'phone.*' => 'Masukkan nombor telefon Malaysia, contohnya 012-345 6789.',
        ];
    }
}
