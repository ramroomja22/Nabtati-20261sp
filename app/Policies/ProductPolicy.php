<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * مسؤول المشتل يدير منتجات مشتله فقط.
 * منتج مشتل آخر يُعامل كأنه غير موجود (404) حتى لا نكشف وجوده.
 */
class ProductPolicy
{
    public function manage(User $user, Product $product): Response
    {
        return $user->nursery && (int) $product->nursery_id === (int) $user->nursery->id
            ? Response::allow()
            : Response::denyAsNotFound('The requested resource was not found.');
    }

    public function view(User $user, Product $product): Response
    {
        return $this->manage($user, $product);
    }

    public function update(User $user, Product $product): Response
    {
        return $this->manage($user, $product);
    }

    public function delete(User $user, Product $product): Response
    {
        return $this->manage($user, $product);
    }
}
