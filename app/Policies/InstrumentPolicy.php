<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class InstrumentPolicy
{
    /** Only clinicians may create instruments. */
    public function create(User $user): bool
    {
        return $user->isClinician();
    }
}
