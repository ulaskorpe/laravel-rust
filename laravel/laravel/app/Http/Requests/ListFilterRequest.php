<?php

namespace App\Http\Requests;

use App\Enums\Channel;
use App\Enums\ConversationStatus;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListFilterRequest extends FormRequest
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
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'customer_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'website_id' => ['nullable', 'integer'],
            'parent_id' => ['nullable', 'integer', 'min:0'],
            'role' => ['nullable', Rule::in([Role::Admin->value, Role::User->value])],
            'channel' => ['nullable', Rule::enum(Channel::class)],
            'status' => ['nullable', Rule::enum(ConversationStatus::class)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function perPage(int $default = 15): int
    {
        return $this->integer('per_page', $default);
    }

    public function searchTerm(): ?string
    {
        $search = trim((string) $this->input('search', ''));

        if ($search === '') {
            return null;
        }

        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
    }
}
