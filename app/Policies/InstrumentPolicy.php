<?php

namespace App\Policies;

use App\Models\Instrument;
use App\Models\User;

class InstrumentPolicy
{
    /**
     * Create instrument - admin only.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
