<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class InstrumentPolicy
{
    /** Only clinicians may list instruments. */
    public function viewAny(User $user): bool
    {
        return $user->isClinician();
    }

    /** Only clinicians may view a single instrument. */
    public function view(User $user): bool
    {
        return $user->isClinician();
    }

    /** Only clinicians may create instruments. */
    public function create(User $user): bool
    {
        return $user->isClinician();
    }
}
