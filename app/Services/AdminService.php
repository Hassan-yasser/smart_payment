<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;

class AdminService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly ReportService $reportService,
    ) {
    }

    
    private function ensureAdmin(User $admin): void
    {
        if (!in_array($admin->role, ['admin', 'staff'], true)) {
            throw new AuthorizationException(__('messages.auth.forbidden'));
        }
    }

    
    public function users(User $admin, array $filters = [])
    {
        $this->ensureAdmin($admin);

        return $this->userRepository->paginateAll($filters);
    }

    
    public function userDetails(User $admin, int $userId): array
    {
        $this->ensureAdmin($admin);

        $user = $this->userRepository->findById($userId);
        abort_if(!$user, 404, __('messages.auth.user_not_found'));

        return [
            'user' => $user->loadCount(['payments', 'shipments', 'walletTransactions']),
            'recent_payments' => $user->payments()->latest()->limit(5)->get(),
            'recent_shipments' => $user->shipments()->latest()->limit(5)->get(),
            'recent_wallet_activity' => $user->walletTransactions()->latest()->limit(5)->get(),
            'recent_activity_logs' => ActivityLog::query()->where('user_id', $user->id)->latest()->limit(10)->get(),
        ];
    }

    
    public function toggleUserStatus(User $admin, int $userId, bool $isActive): User
    {
        $this->ensureAdmin($admin);

        $user = $this->userRepository->findById($userId);
        abort_if(!$user, 404, __('messages.auth.user_not_found'));

        $user = $this->userRepository->update($user, ['is_active' => $isActive]);

        ActivityLog::query()->create([
            'user_id' => $admin->id,
            'action' => $isActive ? 'admin.user_activated' : 'admin.user_deactivated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'properties' => ['target_user_id' => $user->id, 'is_active' => $isActive],
        ]);

        return $user;
    }

    
    public function updateUserRole(User $admin, int $userId, string $role): User
    {
        $this->ensureAdmin($admin);

        Validator::make(['role' => $role], [
            'role' => ['required', 'in:admin,user,staff'],
        ])->validate();

        $user = $this->userRepository->findById($userId);
        abort_if(!$user, 404, __('messages.auth.user_not_found'));

        $user = $this->userRepository->update($user, ['role' => $role]);

        ActivityLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'admin.user_role_updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'properties' => ['target_user_id' => $user->id, 'role' => $role],
        ]);

        return $user;
    }

    
    public function refundQueue(User $admin)
    {
        $this->ensureAdmin($admin);

        return Payment::query()
            ->with(['user', 'shipment'])
            ->where('refund_status', 'requested')
            ->latest('refund_requested_at')
            ->paginate(request()->integer('per_page', 10));
    }

    
    public function overview(User $admin): array
    {
        $this->ensureAdmin($admin);

        return [
            'dashboard' => $this->reportService->adminSummary(),
            'recent_refund_requests' => Payment::query()->where('refund_status', 'requested')->latest('refund_requested_at')->limit(5)->get(),
            'recent_admin_actions' => ActivityLog::query()->where('action', 'like', 'admin.%')->latest()->limit(10)->get(),
            'latest_wallet_transactions' => WalletTransaction::query()->latest()->limit(10)->get(),
        ];
    }
}
