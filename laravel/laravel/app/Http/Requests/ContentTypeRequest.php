<?php

namespace App\Http\Requests;

use App\Models\ContentType;
use App\Support\PrimeIcons;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        $this->merge([
            'title' => [
                'tr' => trim((string) (is_array($title) ? ($title['tr'] ?? '') : '')),
                'en' => trim((string) (is_array($title) ? ($title['en'] ?? '') : '')),
            ],
        ]);

        if (is_array($this->input('fields'))) {
            $this->merge([
                'fields' => array_map(function (mixed $row): mixed {
                    if (! is_array($row)) {
                        return $row;
                    }

                    $row['name'] = trim((string) ($row['name'] ?? ''));
                    $row['type'] = trim((string) ($row['type'] ?? ''));

                    if (! isset($row['id']) || $row['id'] === null || $row['id'] === '') {
                        unset($row['id']);
                    }

                    return $row;
                }, $this->input('fields')),
            ]);
        }

        if (is_array($this->input('resize_array'))) {
            $this->merge([
                'resize_array' => array_map(function (mixed $row): mixed {
                    if (! is_array($row)) {
                        return $row;
                    }

                    $row['name'] = strtolower(trim((string) ($row['name'] ?? '')));

                    return $row;
                }, $this->input('resize_array')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'website_id' => ['required', 'integer'],
            'title' => ['required', 'array'],
            'title.tr' => ['required', 'string', 'max:255'],
            'title.en' => ['required', 'string', 'max:255'],
            'fields' => ['present', 'array', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_array($value)) {
                    return;
                }

                $names = [];

                foreach ($value as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $name = mb_strtolower(trim((string) ($row['name'] ?? '')));

                    if ($name === '') {
                        continue;
                    }

                    if (isset($names[$name])) {
                        $fail(__('Each content name must be unique.'));

                        return;
                    }

                    $names[$name] = true;
                }
            }],
            'fields.*.id' => ['nullable', 'uuid'],
            'fields.*.name' => ['required', 'string', 'max:255', 'distinct'],
            'fields.*.type' => ['required', 'string', Rule::in(ContentType::FIELD_TYPES)],
            'fields.*.required' => ['required', 'boolean'],
            'fields.*.sort' => ['required', 'integer', 'min:1', 'distinct'],
            'single' => ['required', 'boolean'],
            'active' => ['required', 'boolean'],
            'has_keywords' => ['required', 'boolean'],
            'has_images' => ['required', 'boolean'],
            'has_seo' => ['required', 'boolean'],
            'has_lang' => ['required', 'boolean'],
            'has_view_until' => ['required', 'boolean'],
            'has_link' => ['required', 'boolean'],
            'has_count' => ['sometimes', 'boolean'],
            'has_priority' => ['required', 'boolean'],
            'show_in_menu' => ['required', 'boolean'],
            'share_sm' => ['required', 'boolean'],
            'count' => ['exclude_unless:show_in_menu,true', 'required', 'integer', 'min:1'],
            'icon' => ['exclude_unless:show_in_menu,true', 'required', 'string', Rule::in(PrimeIcons::classes())],
            'resize_array' => ['exclude_unless:has_images,true', 'nullable', 'array'],
            'resize_array.*.name' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/', 'distinct'],
            'resize_array.*.width' => ['required', 'integer', 'min:1', 'max:4000'],
            'resize_array.*.height' => ['required', 'integer', 'min:1', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'website_id' => __('Website'),
            'title.tr' => __('Title (TR)'),
            'title.en' => __('Title (EN)'),
            'count' => __('Menu order'),
            'icon' => __('Icon'),
            'fields.*.name' => __('Content name'),
            'fields.*.type' => __('Content type'),
            'fields.*.sort' => __('Sort'),
            'resize_array.*.name' => __('Size name'),
            'resize_array.*.width' => __('Width'),
            'resize_array.*.height' => __('Height'),
        ];
    }
}
