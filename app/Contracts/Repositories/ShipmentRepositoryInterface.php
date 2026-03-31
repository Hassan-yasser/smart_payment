<?php

namespace App\Contracts\Repositories;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface ShipmentRepositoryInterface
{
    public function create(array $data): Shipment;
    public function update(Shipment $shipment, array $data): Shipment;
    public function findForUser(User $user, int $shipmentId): ?Shipment;
    public function paginateForUser(User $user, array $filters): LengthAwarePaginator;
    public function lateShipmentsCount(): int;
    public function deleteManyForUser(User $user, array $ids): int;
}
