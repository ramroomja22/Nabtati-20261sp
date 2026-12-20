<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Controllers\Controller;
use App\Models\Nursery;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

abstract class ManagerController extends Controller
{
    protected function nursery(Request $request): Nursery
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            throw new NotFoundHttpException('No nursery is linked to this account.');
        }

        return $nursery;
    }
}
