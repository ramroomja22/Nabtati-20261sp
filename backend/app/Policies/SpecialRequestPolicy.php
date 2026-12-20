<?php

namespace App\Policies;

use App\Models\SpecialRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SpecialRequestPolicy
{
    public function view(User $user, SpecialRequest $specialRequest): Response
    {
        return $this->ownsAsCustomer($user, $specialRequest) ? Response::allow() : $this->notFound();
    }

    public function pay(User $user, SpecialRequest $specialRequest): Response
    {
        return $this->ownsAsCustomer($user, $specialRequest) ? Response::allow() : $this->notFound();
    }

    public function manage(User $user, SpecialRequest $specialRequest): Response
    {
        return $user->nursery && (int) $specialRequest->nursery_id === (int) $user->nursery->id
            ? Response::allow()
            : $this->notFound();
    }

    private function ownsAsCustomer(User $user, SpecialRequest $specialRequest): bool
    {
        return (int) $specialRequest->user_id === (int) $user->id;
    }

    private function notFound(): Response
    {
        return Response::denyAsNotFound('The requested resource was not found.');
    }
}
