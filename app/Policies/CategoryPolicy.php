<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/**
 * Управлять категориями могут модераторы.
 * Бизнес-ограничения (нельзя удалить категорию с объявлениями и т.п.)
 * проверяются не здесь, а в CategoryService — это не вопрос прав.
 */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isModerator();
    }

    public function create(User $user): bool
    {
        return $user->isModerator();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isModerator();
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->isModerator();
    }
}
