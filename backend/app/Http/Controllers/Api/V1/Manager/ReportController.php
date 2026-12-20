<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\SalesReportRequest;
use App\Services\Orders\SalesReportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReportController extends ManagerController
{
    public function __construct(private readonly SalesReportService $reports)
    {
    }

    public function sales(SalesReportRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->reports->summary($this->nursery($request), $request->periodStart(), $request->periodEnd())
        );
    }
}
