<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Shared bits for the website forms: Bangla digits -> English, and the "email or phone" rule from app/utils/amount.ts. */
abstract class PublicFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function latinDigits(?string $v): string
    {
        return strtr(trim((string) $v), array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], array_map('strval', range(0, 9))));
    }

    /** Email, or a 10–15 digit phone number (spaces and dashes allowed), same as isContact() on the website. */
    protected function contactRule(): \Closure
    {
        return function (string $attr, mixed $value, \Closure $fail) {
            $s = $this->latinDigits((string) $value);
            $ok = filter_var($s, FILTER_VALIDATE_EMAIL) || preg_match('/^\+?\d{10,15}$/', preg_replace('/[\s-]/u', '', $s));
            if (! $ok) {
                $fail('সঠিক মোবাইল নম্বর বা ইমেইল লিখুন।');
            }
        };
    }
}
