<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Resources\PaymentResource;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    
    public function index(Request $request): JsonResponse
    {
        $payments = $this->paymentService->list($request->user(), $request->all());
        return ApiResponse::paginated('messages.payment.listed', $payments, PaymentResource::collection($payments->getCollection()));
    }

    
    public function show(Request $request, string $id): JsonResponse
    {
        $payment = $this->paymentService->show($request->user(), (int) $id);
        return ApiResponse::success('messages.payment.fetched', new PaymentResource($payment));
    }

    
    public function store(Request $request): JsonResponse
    {
        $payment = $this->paymentService->create($request->user(), $request->all());
        return ApiResponse::success('messages.payment.created', new PaymentResource($payment), 201);
    }

    
    public function requestRefund(Request $request, string $id): JsonResponse
    {
        $payment = $this->paymentService->requestRefund($request->user(), (int) $id, $request->all());
        return ApiResponse::success('messages.payment.refund_requested', new PaymentResource($payment));
    }

    
    public function reviewRefund(Request $request, string $id): JsonResponse
    {
        $payment = $this->paymentService->reviewRefund($request->user(), (int) $id, $request->all());
        return ApiResponse::success('messages.payment.refund_reviewed', new PaymentResource($payment));
    }

    
    public function invoice(Request $request, string $id): JsonResponse
    {
        return ApiResponse::success('messages.payment.invoice_generated', $this->paymentService->invoice($request->user(), (int) $id));
    }

    
    public function destroy(Request $request): JsonResponse
    {
        $deleted = $this->paymentService->deleteMany($request->user(), $request->input('ids', []));
        return ApiResponse::success('messages.payment.deleted', ['deleted_count' => $deleted]);
    }
}
