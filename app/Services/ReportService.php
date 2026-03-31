<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Repositories\ShipmentRepository;
use Illuminate\Support\Carbon;

class ReportService
{
    public function __construct(private readonly ShipmentRepository $shipmentRepository)
    {
    }

    
    public function adminSummary(): array
    {
        $completedPayments = Payment::query()->where('status', 'completed');
        $allPaymentsCount = max(Payment::query()->count(), 1);
        $today = Carbon::today();

        return [
            'total_paid' => $completedPayments->sum('final_amount'),
            'pending_payments' => Payment::query()->where('status', 'pending')->count(),
            'late_shipments' => $this->shipmentRepository->lateShipmentsCount(),
            'active_users' => User::query()->where('is_active', true)->count(),
            'daily_revenue' => Payment::query()->where('status', 'completed')->whereDate('paid_at', $today)->sum('final_amount'),
            'weekly_revenue' => Payment::query()->where('status', 'completed')->whereBetween('paid_at', [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()])->sum('final_amount'),
            'refunds_total' => Payment::query()->where('refund_status', 'completed')->sum('refund_amount'),
            'payment_success_rate' => round((Payment::query()->where('status', 'completed')->count() / $allPaymentsCount) * 100, 2),
            'shipments_by_status' => Shipment::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'top_active_users' => ActivityLog::query()
                ->selectRaw('user_id, COUNT(*) as total_actions')
                ->whereNotNull('user_id')
                ->groupBy('user_id')
                ->orderByDesc('total_actions')
                ->limit(5)
                ->get(),
            'recent_wallet_activity' => WalletTransaction::query()->latest()->limit(5)->get(),
            'alerts' => $this->alertsSummary(),
        ];
    }

    
    public function alertsSummary(): array
    {
        return [
            'old_pending_payments' => Payment::query()
                ->where('status', 'pending')
                ->where('created_at', '<', now()->subHours(24))
                ->count(),
            'overdue_shipments' => $this->shipmentRepository->lateShipmentsCount(),
            'repeated_failed_like_payments' => Payment::query()
                ->where('gateway_status', '!=', 'approved')
                ->where('status', 'pending')
                ->where('created_at', '>=', now()->subDays(2))
                ->count(),
            'refunds_waiting_review' => Payment::query()
                ->where('refund_status', 'requested')
                ->count(),
        ];
    }
}
