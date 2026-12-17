<?php

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreClientApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // pendaftaran mitra bersifat publik
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+?62|0)[0-9]{8,13}$/'],
            'service_area' => ['required', 'string', 'max:255'],
            'bank_name' => ['required', 'string', 'max:50'],
            'bank_account_number' => ['required', 'string', 'max:30'],
            'bank_account_holder' => ['required', 'string', 'max:255'],
            'ktp_number' => ['nullable', 'string', 'max:32'],
            'description' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor HP tidak valid. Contoh: 081234567890 atau +6281234567890.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}