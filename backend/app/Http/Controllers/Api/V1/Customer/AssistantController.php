<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistant\AskAssistantRequest;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use App\Services\Assistant\AssistantService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssistantController extends Controller
{
    public function __construct(private readonly AssistantService $assistant)
    {
    }

    public function ask(AskAssistantRequest $request): JsonResponse
    {
        $conversation = $this->assistant->ask($request->user(), $request->conversation(), $request->validated('question'));

        return ApiResponse::success(new ConversationResource($conversation));
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->assistant->list($request->user()), ConversationResource::class);
    }

    public function show(Conversation $conversation): JsonResponse
    {
        Gate::authorize('manage', $conversation);

        return ApiResponse::success(new ConversationResource($this->assistant->details($conversation)));
    }

    public function destroy(Conversation $conversation): JsonResponse
    {
        Gate::authorize('manage', $conversation);

        $conversation->delete();

        return ApiResponse::success(null, 'Conversation deleted.');
    }
}
