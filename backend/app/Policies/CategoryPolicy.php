<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CategoryPolicy
{
    public function update(User $user, Category $category): Response
    {
        return $user->nursery && (int) $category->nursery_id === (int) $user->nursery->id
            ? Response::allow()
            : Response::denyAsNotFound('The requested resource was not found.');
    }

    public function delete(User $user, Category $category): Response
    {
        return $this->update($user, $category);
    }
}
