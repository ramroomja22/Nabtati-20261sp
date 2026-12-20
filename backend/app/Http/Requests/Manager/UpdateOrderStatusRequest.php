<?php

namespace App\Http\Requests\Manager;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->order());

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ];
    }

    public function order(): Order
    {
        return $this->route('order');
    }

    public function newStatus(): OrderStatus
    {
        return OrderStatus::from($this->validated('status'));
    }
}
