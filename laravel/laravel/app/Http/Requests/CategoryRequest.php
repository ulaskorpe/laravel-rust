<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_array($name)) {
            $this->merge([
                'name' => [
                    'tr' => trim((string) ($name['tr'] ?? '')),
                    'en' => trim((string) ($name['en'] ?? '')),
                ],
            ]);
        }

        $description = $this->input('description');

        if (is_string($description)) {
            $this->merge(['description' => trim($description)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_type_id' => ['required', 'integer'],
            'name' => ['required', 'array'],
            'name.tr' => ['nullable', 'string', 'max:255'],
            'name.en' => ['nullable', 'string', 'max:255'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'image_slots' => ['nullable', 'array'],
            'image_slots.*' => ['string', 'regex:/^(id:\d+|new:\d+|lib:\d+)$/'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
            'count' => ['required', 'integer', 'min:1', 'max:100000'],
            'parent_id' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
