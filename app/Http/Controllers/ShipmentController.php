<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Resources\ShipmentResource;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipmentService)
    {
    }

    
    public function index(Request $request): JsonResponse
    {
        $shipments = $this->shipmentService->list($request->user(), $request->all());
        return ApiResponse::paginated('messages.shipment.listed', $shipments, ShipmentResource::collection($shipments->getCollection()));
    }

    
    public function show(Request $request, string $id): JsonResponse
    {
        $shipment = $this->shipmentService->show($request->user(), (int) $id);
        return ApiResponse::success('messages.shipment.fetched', new ShipmentResource($shipment));
    }

    
    public function store(Request $request): JsonResponse
    {
        $shipment = $this->shipmentService->create($request->user(), $request->all());
        return ApiResponse::success('messages.shipment.created', new ShipmentResource($shipment), 201);
    }

    
    public function update(Request $request, string $id): JsonResponse
    {
        $shipment = $this->shipmentService->update($request->user(), (int) $id, $request->all());
        return ApiResponse::success('messages.shipment.updated', new ShipmentResource($shipment));
    }

    
    public function destroy(Request $request): JsonResponse
    {
        $deleted = $this->shipmentService->deleteMany($request->user(), $request->input('ids', []));
        return ApiResponse::success('messages.shipment.deleted', ['deleted_count' => $deleted]);
    }
}
