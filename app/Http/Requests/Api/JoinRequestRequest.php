<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class JoinRequestRequest extends PublicFormRequest
{
    public function rules(): array
    {
        return [
            'type'    => ['required', 'string', Rule::exists('join_types', 'key')->where('is_active', true)],
            'name'    => ['required', 'string', 'min:2', 'max:120'],
            'contact' => ['required', 'string', 'max:150', $this->contactRule()],
            'area'    => ['required', 'string', 'min:2', 'max:150'],
            'note'    => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.*' => 'যুক্ত হওয়ার ধরন বেছে নিন।',
            'name.*' => 'আপনার নাম লিখুন।',
            'contact.required' => 'সঠিক মোবাইল নম্বর বা ইমেইল লিখুন।',
            'area.*' => 'আপনার এলাকা বা জেলার নাম লিখুন।',
        ];
    }
}
