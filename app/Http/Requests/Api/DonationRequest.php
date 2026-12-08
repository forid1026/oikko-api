<?php

namespace App\Http\Requests\Api;

use App\Models\PaymentMethod;
use Illuminate\Validation\Rule;

class DonationRequest extends PublicFormRequest
{
    protected function prepareForValidation(): void
    {
        // "৫০০", "1,500", "৳ 2 000" -> 500, 1500, 2000 (same as parseAmount() on the website)
        $amount = preg_replace('/[,\s৳]/u', '', $this->latinDigits((string) $this->input('amount')));
        $this->merge(['amount' => $amount, 'trx_id' => trim((string) $this->input('trx_id'))]);
    }

    public function rules(): array
    {
        $methods = PaymentMethod::where('is_active', true)->pluck('key')->push('bank')->all();

        return [
            'fund'    => ['nullable', 'string', Rule::exists('funds', 'slug')->where('is_active', true)],
            'amount'  => ['required', 'regex:/^\d{1,9}$/', 'integer', 'min:1'],
            'method'  => ['required', 'string', Rule::in($methods)],
            'trx_id'  => ['required', 'string', 'min:4', 'max:100'],
            'name'    => ['nullable', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:150', $this->contactRule()],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.*' => 'কত টাকা পাঠিয়েছেন, লিখুন।',
            'trx_id.*' => 'ট্রানজেকশন আইডি বা ব্যাংকের রেফারেন্স লিখুন।',
            'method.*' => 'কোন মাধ্যমে পাঠিয়েছেন, বেছে নিন।',
            'fund.*'   => 'তহবিলটি পাওয়া যায়নি।',
            'contact.required' => 'সঠিক মোবাইল নম্বর বা ইমেইল লিখুন।',
        ];
    }
}
