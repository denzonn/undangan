<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    /** Kelola/edit/hapus/CSV/moderasi: pemilik atau admin. */
    public function manage(User $user, Invitation $inv): bool
    {
        return $user->is_admin || ($inv->user_id !== null && $inv->user_id === $user->id);
    }
}
