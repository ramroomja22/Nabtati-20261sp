<?php

namespace App\Events;

use App\Models\SpecialRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SpecialRequestUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly SpecialRequest $specialRequest)
    {
    }
}
