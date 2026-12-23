<?php

namespace App\Policies;

use App\Models\PlantInspection;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PlantInspectionPolicy
{
    public function manage(User $user, PlantInspection $inspection): Response
    {
        return (int) $inspection->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound('The requested resource was not found.');
    }
}
