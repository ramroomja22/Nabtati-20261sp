<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConversationPolicy
{
    public function manage(User $user, Conversation $conversation): Response
    {
        return (int) $conversation->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound('The requested resource was not found.');
    }
}
