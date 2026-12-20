<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserPlant;
use Illuminate\Auth\Access\Response;

class UserPlantPolicy
{
    public function manage(User $user, UserPlant $plant): Response
    {
        return (int) $plant->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound('The requested resource was not found.');
    }
}
