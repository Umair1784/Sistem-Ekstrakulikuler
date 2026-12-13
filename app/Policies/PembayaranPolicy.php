<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PembayaranPolicy
{
    public function viewAny(User $user, Tagihan $tagihan): bool
    {
        return Gate::forUser($user)->allows('view', $tagihan);
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function verify(User $user, Pembayaran $pembayaran): bool
    {
        return $user->role === 'admin';
    }
}
