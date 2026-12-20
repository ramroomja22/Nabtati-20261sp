<?php

namespace App\Http\Requests\Manager;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class OrderDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->order());

        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function order(): Order
    {
        return $this->route('order');
    }

    public function reason(): ?string
    {
        $reason = trim((string) $this->validated('reason'));

        return $reason === '' ? null : $reason;
    }
}
