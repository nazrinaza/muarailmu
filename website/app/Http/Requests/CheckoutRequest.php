<?php

namespace App\Http\Requests;

use App\Enums\Region;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CheckoutRequest extends FormRequest
{
    protected $redirectRoute = 'checkout.show';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'buyer_email' => mb_strtolower((string) $this->input('buyer_email')),
            'buyer_phone' => Phone::normalize($this->input('buyer_phone')),
            'delivery_method' => config('shop.pickup_address') ? $this->input('delivery_method', 'pos') : 'pos',
        ]);
    }

    public function rules(): array
    {
        $post = Rule::requiredIf($this->input('delivery_method') === 'pos');

        return [
            // "|" ialah pemisah dalam checksum SecurePay.
            'buyer_name' => ['required', 'string', 'max:100', 'not_regex:/\|/'],
            'buyer_email' => ['required', 'email:rfc', 'max:150', 'not_regex:/\|/'],
            'buyer_phone' => ['required', 'regex:/^\+60\d{8,10}$/'],
            'delivery_method' => ['required', 'in:pos,ambil'],
            'address_line1' => [$post, 'nullable', 'string', 'max:150'],
            'address_line2' => ['nullable', 'string', 'max:150'],
            'postcode' => [$post, 'nullable', 'digits:5'],
            'city' => [$post, 'nullable', 'string', 'max:80'],
            'state' => [$post, 'nullable', Rule::in(Region::STATES)],
            'marketing_consent' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'buyer_name.required' => 'Masukkan nama penuh.',
            'buyer_name.not_regex' => 'Nama tidak boleh mengandungi simbol |.',
            'buyer_email.*' => 'Masukkan emel yang betul, contohnya nama@contoh.com.',
            'buyer_phone.*' => 'Masukkan nombor telefon Malaysia, contohnya 012-345 6789.',
            'address_line1.required' => 'Masukkan alamat penghantaran.',
            'postcode.*' => 'Masukkan poskod 5 digit.',
            'city.required' => 'Masukkan bandar.',
            'state.*' => 'Pilih negeri.',
            '*.max' => 'Teks ini terlalu panjang.',
        ];
    }
}
