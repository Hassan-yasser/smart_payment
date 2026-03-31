<?php

namespace App\Contracts\Repositories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface NotificationRepositoryInterface
{
    public function create(array $data): Notification;
    public function paginateForUser(User $user): LengthAwarePaginator;
}
