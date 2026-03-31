<?php

namespace App\Repositories;

use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Models\Payment;
use App\Models\User;
use App\Traits\Paginatable;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentRepository implements PaymentRepositoryInterface
{
    use Paginatable;

    public function create(array $data): Payment
    {
        return Payment::query()->create($data);
    }

    public function update(Payment $payment, array $data): Payment
    {
        $payment->update($data);
        return $payment->refresh();
    }

    public function findForUser(User $user, int $paymentId): ?Payment
    {
        $query = Payment::query()->with(['shipment', 'user'])->whereKey($paymentId);
        if (!in_array($user->role, ['admin', 'staff'], true)) {
            $query->where('user_id', $user->id);
        }
        return $query->first();
    }

    public function paginateForUser(User $user, array $filters): LengthAwarePaginator
    {
        return $this->applyFilters(Payment::query()->with('shipment')->where('user_id', $user->id), $filters);
    }

    public function paginateAll(array $filters): LengthAwarePaginator
    {
        return $this->applyFilters(Payment::query()->with(['shipment', 'user']), $filters);
    }

    public function deleteManyForUser(User $user, array $ids): int
    {
        $query = Payment::query()->whereIn('id', $ids);

        if (!in_array($user->role, ['admin', 'staff'], true)) {
            $query->where('user_id', $user->id);
        }

        return $query->delete();
    }

    private function applyFilters($query, array $filters): LengthAwarePaginator
    {
        $query
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($inner) use ($search) {
                $inner->where('reference', 'like', "%{$search}%")
                    ->orWhere('method', 'like', "%{$search}%")
                    ->orWhere('gateway_status', 'like', "%{$search}%");
            }))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['method'] ?? null, fn ($q, $method) => $q->where('method', $method))
            ->when($filters['from'] ?? $filters['date_from'] ?? null, fn ($q, $dateFrom) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($filters['to'] ?? $filters['date_to'] ?? null, fn ($q, $dateTo) => $q->whereDate('created_at', '<=', $dateTo));

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';

        return $this->paginateQuery($query->orderBy($sortBy, $sortDirection));
    }
}
