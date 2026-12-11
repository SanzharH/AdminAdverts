<?php

namespace App\Policies;

use App\Models\Advert;
use App\Models\User;
use Illuminate\Auth\Access\Response;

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

    /**
     * Правило П7 (вариант 7): нельзя менять статус объявления, автор которого — модератор.
     * При отказе Laravel вернёт 403 и на прямой POST-запрос.
     */
    public function changeStatus(User $user, Advert $advert): Response
    {
        if (! $user->isModerator()) {
            return Response::deny();
        }

        return $advert->author->isModerator()
            ? Response::deny('Автор объявления — модератор: менять статус таких объявлений нельзя.')
            : Response::allow();
    }

    public function manageServices(User $user, Advert $advert): bool
    {
        return $user->isModerator();
    }

    public function export(User $user): bool
    {
        return $user->isModerator();
    }
}
