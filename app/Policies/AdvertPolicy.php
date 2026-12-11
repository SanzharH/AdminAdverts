<?php

namespace App\Policies;

use App\Models\Advert;
use App\Models\User;

class AdvertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isModerator();
    }

    public function view(User $user, Advert $advert): bool
    {
        return $user->isModerator();
    }

    public function export(User $user): bool
    {
        return $user->isModerator();
    }
}
