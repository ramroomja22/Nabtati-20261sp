<?php

namespace App\Http\Requests\Assistant;

use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AskAssistantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:2', 'max:1000'],
            'conversation_id' => ['nullable', 'integer'],
        ];
    }

    public function conversation(): ?Conversation
    {
        $id = $this->validated('conversation_id');

        if (! $id) {
            return null;
        }

        return $this->user()->conversations()->find($id) ?? throw new NotFoundHttpException('Conversation not found.');
    }
}
