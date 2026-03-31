<?php

namespace App\Jobs;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendStatusNotificationJob implements ShouldQueue
{
    use Queueable;

    
    public function __construct(public User $user, public string $type, public string $status, public array $payload = [])
    {
    }

    
    public function handle(NotificationRepositoryInterface $notificationRepository): void
    {
        $notificationRepository->create([
            'user_id' => $this->user->id,
            'type' => $this->type,
            'channel' => 'database',
            'title' => __('messages.notification.status_updated'),
            'message' => __('messages.notification.status_changed_to', ['status' => $this->status]),
            'data' => $this->payload,
        ]);
    }
}
