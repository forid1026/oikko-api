<?php
namespace App\Http\Requests\Admin;

use App\Models\BlogSchema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BlogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'            => ['required', 'string', 'max:255'],
            'slug'             => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blogs', 'slug')->ignore($this->route('blog'))],
            'blog_category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'excerpt'          => ['nullable', 'string', 'max:1000'],
            'content'          => ['nullable', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_keywords'    => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string'],
            'alter_txt'        => ['nullable', 'string', 'max:255'],
            'is_published'     => ['nullable', 'boolean'],
            'published_at'     => ['nullable', 'date'],
            'featured_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'create_another'   => ['nullable'],
            'schemas'          => ['nullable', 'array', 'max:10'],
            'schemas.*'        => ['nullable', 'string', 'max:100000', function ($attr, $value, $fail) {
                if (trim((string) $value) !== '' && BlogSchema::decode($value) === null) {
                    $fail('Each schema must be valid JSON-LD (JSON, optionally inside a <script type="application/ld+json"> tag).');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'The slug may only contain lowercase letters, numbers and hyphens.',
        ];
    }
}
