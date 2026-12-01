<?php

namespace App\Modules\Admin\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use App\Modules\Admin\Http\Requests\StoreClientRequest;
use App\Modules\Admin\Http\Requests\UpdateClientRequest;
use App\Modules\Admin\Http\Resources\ClientResource;
use App\Modules\Governance\Notifications\ClientReviewed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,active,suspended,rejected'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $clients = Client::with('user')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('business_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15));

        return ClientResource::collection($clients);
    }

    public function show(Client $client): ClientResource
    {
        return new ClientResource($client->load('user'));
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $data = $request->validated();

        $client = DB::transaction(function () use ($data): Client {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'client',
                'status' => 'active',
            ]);

            return Client::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['business_name']),
                'phone' => $data['phone'],
                'ktp_number' => $data['ktp_number'] ?? null,
                'business_name' => $data['business_name'],
                'bank_name' => $data['bank_name'],
                'bank_account_number' => $data['bank_account_number'],
                'bank_account_holder' => $data['bank_account_holder'],
                'description' => $data['description'] ?? null,
                'service_area' => $data['service_area'],
                'status' => 'active',
            ]);
        });

        return (new ClientResource($client->load('user')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateClientRequest $request, Client $client): ClientResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($client, $data): void {
            $client->update(Arr::except($data, ['email', 'password']));

            $userData = Arr::only($data, ['name', 'email']);
            if (isset($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }
            if ($userData !== []) {
                $client->user?->update($userData);
            }
        });

        return new ClientResource($client->refresh()->load('user'));
    }

    public function destroy(Client $client): JsonResponse
    {
        if ($client->services()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Mitra sudah memiliki layanan. Nonaktifkan saja, jangan dihapus.',
            ], 409);
        }

        DB::transaction(function () use ($client): void {
            $user = $client->user;
            $client->delete();
            $user?->delete();
        });

        return response()->json(['status' => 'success', 'message' => 'Mitra dihapus.']);
    }

    public function verify(Client $client): ClientResource
    {
        $client->update([
            'status' => 'active',
            'rejection_reason' => null,
            'reviewed_at' => now(),
        ]);
        $client->user?->update(['status' => 'active']);
        $this->beriTahu($client, true);

        return new ClientResource($client->load('user'));
    }

    public function reject(Request $request, Client $client): ClientResource
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $client->update([
            'status' => 'rejected',
            'rejection_reason' => $data['reason'],
            'reviewed_at' => now(),
        ]);
        $client->user?->update(['status' => 'rejected']);
        $this->beriTahu($client, false, $data['reason']);

        return new ClientResource($client->load('user'));
    }

    public function toggleStatus(Client $client): ClientResource
    {
        $baru = $client->status === 'active' ? 'suspended' : 'active';

        $client->update(['status' => $baru]);
        $client->user?->update(['status' => $baru]);

        return new ClientResource($client->load('user'));
    }

    private function beriTahu(Client $client, bool $disetujui, ?string $alasan = null): void
    {
        try {
            /** @var User|null $user */
            $user = $client->user;
            $user?->notify(new ClientReviewed($client, $disetujui, $alasan));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function uniqueSlug(string $nama): string
    {
        $dasar = Str::slug($nama) ?: 'mitra';
        $slug = $dasar;
        $i = 2;

        while (Client::where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }
}
