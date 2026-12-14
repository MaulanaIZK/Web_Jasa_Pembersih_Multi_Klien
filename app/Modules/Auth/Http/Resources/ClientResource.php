<?php

namespace App\Modules\Auth\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON data Client.
 * Data sensitif (email, rekening bank, KTP) hanya tampil untuk pemilik akun atau admin.
 */
class ClientResource extends JsonResource
{
    private bool $forcePrivate = false;

    /**
     * Dipakai saat pendaftaran (belum ada token) agar pendaftar melihat datanya sendiri.
     */
    public function withPrivate(): static
    {
        $this->forcePrivate = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $private = $this->forcePrivate
            || ($viewer !== null && $viewer->can('view', $this->resource));

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'business_name' => $this->business_name,
            'phone' => $this->phone,
            'service_area' => $this->service_area,
            'description' => $this->description,
            'status' => $this->status,
            'avatar_url' => $this->avatar_path ? asset('storage/'.$this->avatar_path) : null,
            'created_at' => $this->created_at?->toIso8601String(),

            $this->mergeWhen($private, [
                'email' => $this->user?->email,
                'ktp_number' => $this->ktp_number,
                'bank_name' => $this->bank_name,
                'bank_account_number' => $this->bank_account_number,
                'bank_account_holder' => $this->bank_account_holder,
                'rejection_reason' => $this->rejection_reason,
                'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            ]),
        ];
    }
}