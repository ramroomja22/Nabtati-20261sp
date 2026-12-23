<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListKnowledgeEntriesRequest;
use App\Http\Requests\Admin\SaveKnowledgeEntryRequest;
use App\Http\Resources\KnowledgeEntryResource;
use App\Models\KnowledgeBase;
use App\Services\Assistant\KnowledgeBaseService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class KnowledgeBaseController extends Controller
{
    public function __construct(private readonly KnowledgeBaseService $knowledge)
    {
    }

    public function index(ListKnowledgeEntriesRequest $request): JsonResponse
    {
        $entries = $this->knowledge->list($request->validated('category'), $request->validated('search'));

        return ApiResponse::paginated($entries, KnowledgeEntryResource::class);
    }

    public function store(SaveKnowledgeEntryRequest $request): JsonResponse
    {
        $entry = $this->knowledge->create($request->user(), $request->validated());

        return ApiResponse::created(new KnowledgeEntryResource($entry), 'Knowledge entry created.');
    }

    public function show(KnowledgeBase $entry): JsonResponse
    {
        return ApiResponse::success(new KnowledgeEntryResource($entry->load('admin')));
    }

    public function update(SaveKnowledgeEntryRequest $request, KnowledgeBase $entry): JsonResponse
    {
        return ApiResponse::success(new KnowledgeEntryResource($this->knowledge->update($entry, $request->validated())), 'Knowledge entry updated.');
    }

    public function destroy(KnowledgeBase $entry): JsonResponse
    {
        $entry->delete();

        return ApiResponse::success(null, 'Knowledge entry deleted.');
    }
}
