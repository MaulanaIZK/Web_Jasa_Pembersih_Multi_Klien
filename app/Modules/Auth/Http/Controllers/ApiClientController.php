<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use App\Modules\Auth\Http\Requests\StoreClientApiRequest;
use App\Modules\Auth\Http\Requests\UpdateClientApiRequest;
use App\Modules\Auth\Http\Resources\ClientResource;
use App\Modules\Auth\Services\AvatarStore;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ApiClientController extends Controller
{
    use AuthorizesRequests;

    private const STATUSES = ['pending', 'active', 'suspended', 'rejected'];

    /**
     * READ (daftar) - GET /api/clients  [khusus admin]
     * Query opsional: ?status=pending&q=bersih&per_page=10
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Client::class);

        $status = $request->query('status');
        $keyword = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        $clients = Client::with('user')
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($keyword !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('business_name', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%")
            ))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return ClientResource::collection($clients)
            ->additional(['status' => 'success', 'message' => 'Daftar mitra berhasil diambil.'])
            ->response();
    }

    /**
     * CREATE - POST /api/clients  [publik, tanpa token]
     * Mitra baru berstatus "pending" sampai diverifikasi admin.
     */
    public function store(StoreClientApiRequest $request, AvatarStore $avatars): JsonResponse
    {
        $data = $request->validated();

        try {
            $client = DB::transaction(function () use ($data, $request, $avatars): Client {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'], // di-hash otomatis oleh cast "hashed" di model User
                    'role' => 'client',
                    'status' => 'pending',
                ]);

                $client = Client::create([
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'slug' => Str::slug($data['business_name']).'-'.Str::lower(Str::random(5)),
                    'phone' => $data['phone'],
                    'ktp_number' => $data['ktp_number'] ?? null,
                    'business_name' => $data['business_name'],
                    'bank_name' => $data['bank_name'],
                    'bank_account_number' => $data['bank_account_number'],
                    'bank_account_holder' => $data['bank_account_holder'],
                    'description' => $data['description'] ?? null,
                    'service_area' => $data['service_area'],
                    'status' => 'pending',
                ]);

                if ($request->hasFile('avatar')) {
                    $client->update([
                        'avatar_path' => $avatars->store($request->file('avatar'), $client->id),
                    ]);
                }

                return $client;
            });
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        return (new ClientResource($client->load('user')))
            ->withPrivate()
            ->additional([
                'status' => 'success',
                'message' => 'Pendaftaran mitra berhasil. Akun menunggu verifikasi admin sebelum bisa login.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * READ (detail) - GET /api/clients/{client}  [admin atau pemilik akun]
     */
    public function show(Client $client): JsonResponse
    {
        $this->authorize('view', $client);

        return (new ClientResource($client->load('user')))
            ->additional(['status' => 'success', 'message' => 'Detail mitra berhasil diambil.'])
            ->response();
    }

    /**
     * UPDATE - PUT/PATCH /api/clients/{client}  [admin atau pemilik akun]
     * Semua field bersifat opsional (hanya yang dikirim yang diubah).
     * Hanya admin yang boleh mengubah "status".
     */
    public function update(UpdateClientApiRequest $request, Client $client, AvatarStore $avatars): JsonResponse
    {
        $this->authorize('update', $client);

        $data = $request->validated();
        $oldPath = $client->avatar_path;

        try {
            $newPath = $request->hasFile('avatar')
                ? $avatars->store($request->file('avatar'), $client->id)
                : null;
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        DB::transaction(function () use ($request, $client, $data, $newPath): void {
            $userChanges = Arr::only($data, ['name', 'email']);
            $clientChanges = Arr::only($data, [
                'name', 'business_name', 'phone', 'service_area', 'description',
                'bank_name', 'bank_account_number', 'bank_account_holder',
            ]);

            if ($newPath !== null) {
                $clientChanges['avatar_path'] = $newPath;
            }

            // Verifikasi / penolakan / suspend oleh admin
            if ($request->user()->isAdmin() && isset($data['status'])) {
                $clientChanges['status'] = $data['status'];
                $clientChanges['rejection_reason'] = $data['status'] === 'rejected'
                    ? ($data['rejection_reason'] ?? null)
                    : null;
                $clientChanges['reviewed_at'] = now();
                $userChanges['status'] = $data['status'];
            }

            if ($userChanges !== []) {
                $client->user->update($userChanges);
            }

            if ($clientChanges !== []) {
                $client->update($clientChanges);
            }
        });

        // Hapus foto lama hanya setelah data baru berhasil tersimpan.
        if ($newPath !== null) {
            $avatars->delete($oldPath);
        }

        return (new ClientResource($client->fresh('user')))
            ->additional(['status' => 'success', 'message' => 'Data mitra berhasil diperbarui.'])
            ->response();
    }

    /**
     * DELETE - DELETE /api/clients/{client}  [admin atau pemilik akun]
     * Menghapus profil mitra beserta akun loginnya dan semua token API-nya.
     */
    public function destroy(Client $client): JsonResponse
    {
        $this->authorize('delete', $client);

        $avatarPath = $client->avatar_path;
        $user = $client->user;

        try {
            DB::transaction(function () use ($client, $user): void {
                $user?->tokens()->delete();
                $client->delete();
                $user?->delete();
            });
        } catch (QueryException $e) {
            // Mis. mitra masih punya pesanan yang terhubung (foreign key menahan penghapusan)
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Mitra tidak dapat dihapus karena masih memiliki data terkait (mis. pesanan).',
            ], 409);
        }

        if ($avatarPath !== null) {
            app(AvatarStore::class)->delete($avatarPath);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Data mitra berhasil dihapus.',
        ], 200);
    }
}