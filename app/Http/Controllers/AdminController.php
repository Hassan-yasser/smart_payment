<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\UserResource;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(private readonly AdminService $adminService)
    {
    }

    
    public function users(Request $request): JsonResponse
    {
        $users = $this->adminService->users($request->user(), $request->all());

        return ApiResponse::paginated('messages.admin.users_listed', $users, UserResource::collection($users->getCollection()));
    }

    
    public function userDetails(Request $request, string $id): JsonResponse
    {
        $details = $this->adminService->userDetails($request->user(), (int) $id);

        return ApiResponse::success('messages.admin.user_fetched', [
            'user' => new UserResource($details['user']),
            'recent_payments' => PaymentResource::collection($details['recent_payments']),
            'recent_shipments' => $details['recent_shipments'],
            'recent_wallet_activity' => $details['recent_wallet_activity'],
            'recent_activity_logs' => $details['recent_activity_logs'],
        ]);
    }

    
    public function toggleUserStatus(Request $request, string $id): JsonResponse
    {
        $user = $this->adminService->toggleUserStatus(
            $request->user(),
            (int) $id,
            (bool) $request->boolean('is_active')
        );

        return ApiResponse::success('messages.admin.user_status_updated', new UserResource($user));
    }

    
    public function updateUserRole(Request $request, string $id): JsonResponse
    {
        $user = $this->adminService->updateUserRole(
            $request->user(),
            (int) $id,
            (string) $request->string('role')
        );

        return ApiResponse::success('messages.admin.user_role_updated', new UserResource($user));
    }

    
    public function refundQueue(Request $request): JsonResponse
    {
        $payments = $this->adminService->refundQueue($request->user());

        return ApiResponse::paginated('messages.admin.refund_queue_listed', $payments, PaymentResource::collection($payments->getCollection()));
    }

    
    public function overview(Request $request): JsonResponse
    {
        return ApiResponse::success('messages.admin.overview_generated', $this->adminService->overview($request->user()));
    }
}
