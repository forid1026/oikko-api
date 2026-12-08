<?php

namespace App\Http\Requests\Api;

class ContactRequest extends PublicFormRequest
{
    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'min:2', 'max:120'],
            'contact' => ['required', 'string', 'max:150', $this->contactRule()],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.*'    => 'অনুগ্রহ করে আপনার নাম লিখুন।',
            'contact.required' => 'ইমেইল বা ফোন নম্বর দিন, যেন আপনাকে উত্তর দিতে পারি।',
            'subject.*' => 'বিষয় লিখুন।',
            'message.min' => 'বার্তাটি অন্তত কয়েকটি শব্দে লিখুন।',
            'message.required' => 'বার্তাটি অন্তত কয়েকটি শব্দে লিখুন।',
            'message.max' => 'বার্তাটি ৫০০০ অক্ষরের মধ্যে লিখুন।',
        ];
    }
}
