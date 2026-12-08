<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class CompanyRequest extends FormRequest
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
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'customer_id' => $user instanceof User && $user->isSuperAdmin()
                ? ['required', 'integer', 'exists:customers,id']
                : ['nullable'],
        ];
    }
}
