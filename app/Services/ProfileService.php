<?php

namespace App\Services;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Support\ValidationRules;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProfileService
{
    public function __construct(private readonly UserRepositoryInterface $userRepository, private readonly PaymentRepositoryInterface $paymentRepository, private readonly ShipmentRepositoryInterface $shipmentRepository, private readonly NotificationRepositoryInterface $notificationRepository)
    {
    }

    
    public function show(User $user): array
    {
        return [
            'user' => $user->loadCount(['payments', 'shipments']),
            'payments' => $this->paymentRepository->paginateForUser($user, request()->all()),
            'shipments' => $this->shipmentRepository->paginateForUser($user, request()->all()),
            'notifications' => $this->notificationRepository->paginateForUser($user),
        ];
    }

    
    public function update(User $user, array $data): User
    {
        Validator::make($data, ValidationRules::profile())->validate();
        if (isset($data['avatar'])) {
            $data['avatar_path'] = $data['avatar']->store('avatars', 'public');
            unset($data['avatar']);
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
        }
        return $this->userRepository->update($user, $data);
    }
}
