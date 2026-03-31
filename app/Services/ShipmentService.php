<?php

namespace App\Services;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Models\Shipment;
use App\Models\User;
use App\Support\ValidationRules;
use Illuminate\Support\Facades\Validator;

class ShipmentService
{
    public function __construct(private readonly ShipmentRepositoryInterface $shipmentRepository)
    {
    }

    
    public function create(User $user, array $data): Shipment
    {
        Validator::make($data, ValidationRules::shipment())->validate();
        return $this->shipmentRepository->create([
            'user_id' => $user->id,
            'title' => $data['title'],
            'destination_address' => $data['destination_address'],
            'weight' => $data['weight'] ?? 0,
            'cost' => $data['cost'],
            'status' => $data['status'] ?? 'pending',
            'tracking_number' => 'TRK-'.strtoupper((string) str()->random(12)),
            'estimated_delivery_date' => now()->addDays(($data['weight'] ?? 0) > 10 ? 7 : 3),
        ]);
    }

    
    public function list(User $user, array $filters)
    {
        return $this->shipmentRepository->paginateForUser($user, $filters);
    }

    
    public function show(User $user, int $shipmentId): Shipment
    {
        $shipment = $this->shipmentRepository->findForUser($user, $shipmentId);
        abort_if(!$shipment, 404, __('messages.shipment.not_found'));

        return $shipment;
    }

    
    public function update(User $user, int $shipmentId, array $data): Shipment
    {
        $shipment = $this->shipmentRepository->findForUser($user, $shipmentId);
        abort_if(!$shipment, 404, __('messages.shipment.not_found'));

        if (isset($data['status'])) {
            $this->assertValidTransition($shipment->status, $data['status']);
        }

        return $this->shipmentRepository->update($shipment, $data);
    }

    
    public function delete(User $user, int $shipmentId): void
    {
        $shipment = $this->shipmentRepository->findForUser($user, $shipmentId);
        abort_if(!$shipment, 404, __('messages.shipment.not_found'));
        $shipment->delete();
    }

    
    public function deleteMany(User $user, array $ids): int
    {
        Validator::make(['ids' => $ids], [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $deleted = $this->shipmentRepository->deleteManyForUser($user, $ids);
        abort_if($deleted === 0, 404, __('messages.shipment.not_found'));

        return $deleted;
    }

    
    private function assertValidTransition(string $currentStatus, string $targetStatus): void
    {
        $allowedTransitions = [
            'pending' => ['processing', 'cancelled'],
            'processing' => ['in_transit', 'cancelled'],
            'in_transit' => ['delivered', 'cancelled'],
            'delivered' => [],
            'cancelled' => [],
        ];

        if ($currentStatus === $targetStatus) {
            return;
        }

        abort_if(
            !in_array($targetStatus, $allowedTransitions[$currentStatus] ?? [], true),
            422,
            __('messages.shipment.invalid_transition')
        );
    }
}
