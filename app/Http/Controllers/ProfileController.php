<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\UserResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService)
    {
    }

    
    public function show(Request $request): JsonResponse
    {
        $data = $this->profileService->show($request->user());
        return ApiResponse::success('messages.profile.fetched', [
            'user' => new UserResource($data['user']),
            'payments' => PaymentResource::collection($data['payments']->getCollection()),
            'shipments' => ShipmentResource::collection($data['shipments']->getCollection()),
            'notifications' => NotificationResource::collection($data['notifications']->getCollection()),
        ]);
    }

    
    public function update(Request $request): JsonResponse
    {
        $user = $this->profileService->update($request->user(), $request->allFiles() + $request->all());
        return ApiResponse::success('messages.profile.updated', new UserResource($user));
    }
}
