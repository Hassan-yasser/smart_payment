<?php

namespace App\Repositories;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Models\Notification;
use App\Models\User;
use App\Traits\Paginatable;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationRepository implements NotificationRepositoryInterface
{
    use Paginatable;

    
    public function create(array $data): Notification
    {
        return Notification::query()->create($data);
    }

    
    public function paginateForUser(User $user): LengthAwarePaginator
    {
        return $this->paginateQuery(Notification::query()->where('user_id', $user->id)->latest());
    }
}
