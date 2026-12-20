<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * - العميل: يرى ويلغي طلباته فقط.
 * - مسؤول المشتل: يدير طلبات مشتله فقط (الخطوة 11).
 * أي طلب لا يخص المستخدم = 404 (لا نكشف وجوده).
 */
class OrderPolicy
{
    public function view(User $user, Order $order): Response
    {
        return $this->ownsAsCustomer($user, $order) || $this->ownsAsManager($user, $order)
            ? Response::allow()
            : $this->notFound();
    }

    public function cancel(User $user, Order $order): Response
    {
        return $this->ownsAsCustomer($user, $order) ? Response::allow() : $this->notFound();
    }

    /** رفع إثبات دفع: صاحب الطلب فقط */
    public function pay(User $user, Order $order): Response
    {
        return $this->ownsAsCustomer($user, $order) ? Response::allow() : $this->notFound();
    }

    public function manage(User $user, Order $order): Response
    {
        return $this->ownsAsManager($user, $order) ? Response::allow() : $this->notFound();
    }

    private function ownsAsCustomer(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id;
    }

    private function ownsAsManager(User $user, Order $order): bool
    {
        return $user->nursery && (int) $order->nursery_id === (int) $user->nursery->id;
    }

    private function notFound(): Response
    {
        return Response::denyAsNotFound('The requested resource was not found.');
    }
}
