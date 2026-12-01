<?php

namespace App\Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $client = $this->route('client');
        $userId = is_object($client) && method_exists($client, 'getAttribute') ? $client->getAttribute('user_id') : null;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['sometimes', 'string', 'min:8'],
            'business_name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'service_area' => ['sometimes', 'string', 'max:255'],
            'ktp_number' => ['nullable', 'string', 'max:32'],
            'description' => ['nullable', 'string'],
            'bank_name' => ['sometimes', 'string', 'max:255'],
            'bank_account_number' => ['sometimes', 'string', 'max:64'],
            'bank_account_holder' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
