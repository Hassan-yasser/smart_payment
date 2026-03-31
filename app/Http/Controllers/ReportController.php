<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService)
    {
    }

    
    public function index(): JsonResponse
    {
        return ApiResponse::success('messages.report.generated', $this->reportService->adminSummary());
    }

    
    public function alerts(): JsonResponse
    {
        return ApiResponse::success('messages.report.generated', $this->reportService->alertsSummary());
    }
}
