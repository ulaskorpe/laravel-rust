<?php

namespace App\Http\Requests;

use App\Enums\WebsiteStatus;
use App\Models\WebSite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'company_id' => ['required', 'integer'],
                'domain' => ['required', 'string', 'max:255', Rule::unique('web_sites', 'domain')],
                'languages' => ['nullable', 'array', 'min:1'],
                'languages.*' => ['string', Rule::in(WebSite::LANGUAGES)],
                'allowed_users' => ['nullable', 'array'],
                'allowed_users.*' => ['integer', 'distinct'],
            ];
        }

        return [
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => ['string', Rule::in(WebSite::LANGUAGES)],
            'allowed_users' => ['sometimes', 'array'],
            'allowed_users.*' => ['integer', 'distinct'],
            'contact_information' => ['nullable', 'array'],
            'status' => ['required', Rule::enum(WebsiteStatus::class)],
            'contact_information.phone' => ['nullable', 'string', 'max:50'],
            'contact_information.email' => ['nullable', 'email', 'max:255'],
            'contact_information.address' => ['nullable', 'string', 'max:500'],
            'contact_information.latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:contact_information.longitude'],
            'contact_information.longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:contact_information.latitude'],
            'social_media_links' => ['nullable', 'array'],
            'social_media_links.*.url' => ['nullable', 'string', 'max:255'],
            'social_media_links.*.active' => ['nullable', 'boolean'],
            'seo_information' => ['nullable', 'array'],
            'seo_information.*.title' => ['nullable', 'string', 'max:255'],
            'seo_information.*.keywords' => ['nullable', 'string', 'max:500'],
            'seo_information.*.description' => ['nullable', 'string', 'max:1000'],
            'suspended_data' => ['nullable', 'array'],
            'suspended_data.title.TR' => ['nullable', 'string', 'max:255'],
            'suspended_data.title.EN' => ['nullable', 'string', 'max:255'],
            'suspended_data.text.TR' => ['nullable', 'string', 'max:2000'],
            'suspended_data.text.EN' => ['nullable', 'string', 'max:2000'],
            'site_settings' => ['sometimes', 'array'],
            'site_settings.allow_comments' => ['sometimes', 'boolean'],
            'site_settings.thumbs' => ['nullable', 'array'],
            'site_settings.thumbs.*.name' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/', Rule::notIn(['default'])],
            'site_settings.thumbs.*.width' => ['required', 'integer', 'min:1', 'max:4000'],
            'site_settings.thumbs.*.height' => ['required', 'integer', 'min:1', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contact_information.email' => 'email',
            'contact_information.latitude' => 'latitude',
            'contact_information.longitude' => 'longitude',
            'status' => 'status',
        ];
    }
}
