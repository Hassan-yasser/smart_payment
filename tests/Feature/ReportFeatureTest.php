<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TokenService;
use Tests\TestCase;

class ReportFeatureTest extends TestCase
{
    
    public function test_admin_report_contains_dashboard_metrics(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin-report@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $token = app(TokenService::class)->issueTokens($admin)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/reports/admin')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_paid',
                    'pending_payments',
                    'late_shipments',
                    'active_users',
                    'daily_revenue',
                    'weekly_revenue',
                    'refunds_total',
                    'payment_success_rate',
                    'shipments_by_status',
                    'top_active_users',
                    'recent_wallet_activity',
                    'alerts',
                ],
            ]);
    }
}
