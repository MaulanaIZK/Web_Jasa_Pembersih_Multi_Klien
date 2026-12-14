<?php

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi ditangani ClientPolicy di controller
    }

    public function rules(): array
    {
        $client = $this->route('client');
        $isAdmin = $this->user()?->isAdmin() === true;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'business_name' => ['sometimes', 'required', 'string', 'max:255'],
            // Email unik, tetapi mengabaikan akun milik client yang sedang diubah
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($client->user_id)],
            'phone' => ['sometimes', 'required', 'string', 'max:20', 'regex:/^(\+?62|0)[0-9]{8,13}$/'],
            'service_area' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'bank_name' => ['sometimes', 'required', 'string', 'max:50'],
            'bank_account_number' => ['sometimes', 'required', 'string', 'max:30'],
            'bank_account_holder' => ['sometimes', 'required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Hanya admin yang boleh mengubah status mitra
            'status' => $isAdmin
                ? ['sometimes', 'required', Rule::in(['pending', 'active', 'suspended', 'rejected'])]
                : ['prohibited'],
            'rejection_reason' => $isAdmin
                ? ['required_if:status,rejected', 'nullable', 'string', 'min:5', 'max:500']
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor HP tidak valid. Contoh: 081234567890 atau +6281234567890.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
            'status.prohibited' => 'Hanya admin yang boleh mengubah status mitra.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi jika status = rejected.',
        ];
    }
}