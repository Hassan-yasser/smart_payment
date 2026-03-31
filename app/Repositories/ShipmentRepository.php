<?php

namespace App\Repositories;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Models\Shipment;
use App\Models\User;
use App\Traits\Paginatable;
use Illuminate\Pagination\LengthAwarePaginator;

class ShipmentRepository implements ShipmentRepositoryInterface
{
    use Paginatable;

    public function create(array $data): Shipment
    {
        return Shipment::query()->create($data);
    }

    public function update(Shipment $shipment, array $data): Shipment
    {
        $shipment->update($data);
        return $shipment->refresh();
    }

    public function findForUser(User $user, int $shipmentId): ?Shipment
    {
        $query = Shipment::query()->whereKey($shipmentId);
        if (!in_array($user->role, ['admin', 'staff'], true)) {
            $query->where('user_id', $user->id);
        }
        return $query->first();
    }

    public function paginateForUser(User $user, array $filters): LengthAwarePaginator
    {
        $query = Shipment::query()->where('user_id', $user->id)
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($inner) use ($search) {
                $inner->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('destination_address', 'like', "%{$search}%");
            }))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['from'] ?? $filters['date_from'] ?? null, fn ($q, $dateFrom) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($filters['to'] ?? $filters['date_to'] ?? null, fn ($q, $dateTo) => $q->whereDate('created_at', '<=', $dateTo));

        return $this->paginateQuery($query->latest());
    }

    public function deleteManyForUser(User $user, array $ids): int
    {
        $query = Shipment::query()->whereIn('id', $ids);

        if (!in_array($user->role, ['admin', 'staff'], true)) {
            $query->where('user_id', $user->id);
        }

        return $query->delete();
    }

    public function lateShipmentsCount(): int
    {
        return Shipment::query()->where('status', '!=', 'delivered')->whereDate('estimated_delivery_date', '<', now()->toDateString())->count();
    }
}
