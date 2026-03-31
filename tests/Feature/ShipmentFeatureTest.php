<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Services\TokenService;
use Tests\TestCase;

class ShipmentFeatureTest extends TestCase
{
    
    public function test_user_can_create_shipment(): void
    {
        $user = User::query()->create(['name' => 'Shipment User', 'email' => 'shipment@example.com', 'password' => 'password123', 'role' => 'user']);
        $token = app(TokenService::class)->issueTokens($user)['access_token'];
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/shipments', ['title' => 'Phone Order', 'destination_address' => 'Giza', 'weight' => 2, 'cost' => 75])->assertCreated();
    }

    
    public function test_invalid_shipment_status_transition_is_rejected(): void
    {
        $user = User::query()->create(['name' => 'Transition User', 'email' => 'transition@example.com', 'password' => 'password123', 'role' => 'user']);
        $shipment = Shipment::query()->create([
            'user_id' => $user->id,
            'title' => 'Transition Order',
            'destination_address' => 'Cairo',
            'weight' => 2,
            'cost' => 75,
            'status' => 'pending',
            'tracking_number' => 'TRK-SHIPMENT-001',
            'estimated_delivery_date' => now()->addDays(3),
        ]);
        $token = app(TokenService::class)->issueTokens($user)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/shipments/'.$shipment->id, [
                'status' => 'delivered',
            ])
            ->assertStatus(422);
    }
}
