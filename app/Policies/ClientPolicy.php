<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Daftar semua mitra (hanya admin)
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Admin boleh melihat semua mitra; Client hanya boleh melihat profil usahanya sendiri.
     */
    public function view(User $user, Client $client): bool
    {
        return $user->isAdmin() || $this->isOwner($user, $client);
    }

    /**
     * Pendaftaran mitra bersifat publik, jadi tidak dicek lewat policy
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Client $client): bool
    {
        return $this->view($user, $client);
    }

    /**
     * Admin boleh menghapus mitra manapun; Client hanya boleh menghapus akunnya sendiri.
     */
    public function delete(User $user, Client $client): bool
    {
        return $this->view($user, $client);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Client $client): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Client $client): bool
    {
        return false;
    }

    private function isOwner(User $user, Client $client): bool
    {
        return $user->role === 'client'
            && $user->client !== null
            && (int) $user->client->id === (int) $client->id;
    }
}
