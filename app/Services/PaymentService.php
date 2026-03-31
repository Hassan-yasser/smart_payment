<?php

namespace App\Services;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Factories\PaymentFactory;
use App\Jobs\SendStatusNotificationJob;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use App\Support\ValidationRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentService
{
    public function __construct(
        private readonly PaymentRepositoryInterface $paymentRepository,
        private readonly NotificationRepositoryInterface $notificationRepository,
        private readonly PaymentFactory $paymentFactory,
        private readonly WalletLedgerService $walletLedgerService,
    ) {
    }

    
    public function create(User $user, array $data): Payment
    {
        Validator::make($data, ValidationRules::payment())->validate();
        $shipment = Shipment::query()->where('user_id', $user->id)->findOrFail($data['shipment_id']);
        $discount = (float) ($data['discount_percentage'] ?? env('PAYMENT_DISCOUNT_PERCENT', 5));
        $finalAmount = max((float) $data['amount'] - ((float) $data['amount'] * $discount / 100), 0);

        return DB::transaction(function () use ($user, $data, $shipment, $discount, $finalAmount) {
            $payment = $this->paymentRepository->create([
                'user_id' => $user->id,
                'shipment_id' => $shipment->id,
                'method' => $data['method'],
                'amount' => $data['amount'],
                'discount_percentage' => $discount,
                'final_amount' => $finalAmount,
                'refund_amount' => 0,
                'status' => 'pending',
                'refund_status' => 'not_requested',
                'gateway_status' => 'initiated',
                'description' => $data['description'] ?? null,
                'reference' => 'INIT-'.strtoupper((string) str()->random(8)),
                'invoice_number' => 'INV-'.now()->format('Ymd').'-'.strtoupper((string) str()->random(6)),
            ]);

            $result = $this->paymentFactory->make($data['method'])->pay($user, $payment, $data);
            $payment = $this->paymentRepository->update($payment, [
                'status' => $result['success'] ? 'completed' : 'pending',
                'gateway_status' => $result['gateway_status'],
                'reference' => $result['reference'],
                'paid_at' => $result['success'] ? now() : null,
            ]);

            if ($result['success'] && $data['method'] === 'wallet') {
                $this->walletLedgerService->record(
                    $user,
                    'payment',
                    'debit',
                    (float) $payment->final_amount,
                    $payment,
                    'خصم من المحفظة لإتمام عملية الدفع.',
                    ['shipment_id' => $shipment->id]
                );
                $user->decrement('balance', $payment->final_amount);
            }

            if (!$result['success']) {
                $this->notificationRepository->create([
                    'user_id' => $user->id,
                    'type' => 'payment_failed',
                    'channel' => 'database',
                    'title' => __('messages.payment.failed_title'),
                    'message' => __('messages.payment.failed_kept_pending'),
                    'data' => ['payment_id' => $payment->id],
                ]);
            }

            if ($result['success']) {
                $this->applyShipmentTransition($shipment, 'processing');
            }

            ActivityLog::query()->create([
                'user_id' => $user->id,
                'action' => 'payment.created',
                'subject_type' => Payment::class,
                'subject_id' => $payment->id,
                'properties' => ['status' => $payment->status, 'amount' => $payment->amount],
            ]);

            SendStatusNotificationJob::dispatch($payment->user, 'payment_status', $payment->status, ['payment_id' => $payment->id]);
            return $payment->load(['shipment', 'user']);
        });
    }

    
    public function list(User $user, array $filters)
    {
        return $user->role === 'admin' ? $this->paymentRepository->paginateAll($filters) : $this->paymentRepository->paginateForUser($user, $filters);
    }

    
    public function show(User $user, int $paymentId): Payment
    {
        $payment = $this->paymentRepository->findForUser($user, $paymentId);
        abort_if(!$payment, 404, __('messages.payment.not_found'));

        return $payment->load(['shipment', 'user', 'walletTransactions']);
    }

    
    public function deleteMany(User $user, array $ids): int
    {
        Validator::make(['ids' => $ids], [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ])->validate();

        $deleted = $this->paymentRepository->deleteManyForUser($user, $ids);
        abort_if($deleted === 0, 404, __('messages.payment.not_found'));

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'action' => 'payment.deleted_many',
            'subject_type' => Payment::class,
            'subject_id' => 0,
            'properties' => ['ids' => $ids, 'deleted_count' => $deleted],
        ]);

        return $deleted;
    }

    
    public function requestRefund(User $user, int $paymentId, array $data): Payment
    {
        Validator::make($data, ValidationRules::refundRequest())->validate();

        $payment = $this->show($user, $paymentId);
        abort_if($payment->status !== 'completed', 422, __('messages.payment.refund_only_for_completed'));
        abort_if(in_array($payment->refund_status, ['requested', 'approved', 'completed'], true), 422, __('messages.payment.refund_already_requested'));

        $amount = (float) ($data['amount'] ?? $payment->final_amount);
        abort_if($amount > (float) $payment->final_amount, 422, __('messages.payment.invalid_refund_amount'));

        $newRefundStatus = $amount >= 500 ? 'requested' : 'approved';

        $payment = $this->paymentRepository->update($payment, [
            'refund_status' => $newRefundStatus,
            'refund_amount' => $amount,
            'refund_reason' => $data['reason'],
            'refund_requested_at' => now(),
            'refund_reviewed_at' => $newRefundStatus === 'approved' ? now() : null,
            'refund_reference' => 'REF-'.strtoupper((string) str()->random(10)),
        ]);

        if ($newRefundStatus === 'approved') {
            return $this->completeRefund($payment, $user, 'auto_approved_refund');
        }

        $this->notificationRepository->create([
            'user_id' => $user->id,
            'type' => 'refund_requested',
            'channel' => 'database',
            'title' => __('messages.payment.refund_requested_title'),
            'message' => __('messages.payment.refund_requested'),
            'data' => ['payment_id' => $payment->id, 'refund_amount' => $amount],
        ]);

        return $payment->refresh();
    }

    
    public function reviewRefund(User $admin, int $paymentId, array $data): Payment
    {
        if (!in_array($admin->role, ['admin', 'staff'], true)) {
            throw new AuthorizationException(__('messages.auth.forbidden'));
        }

        Validator::make($data, ValidationRules::refundDecision())->validate();
        $payment = $this->show($admin, $paymentId);
        abort_if($payment->refund_status !== 'requested', 422, __('messages.payment.refund_not_pending_review'));

        if ($data['decision'] === 'reject') {
            return $this->paymentRepository->update($payment, [
                'refund_status' => 'rejected',
                'refund_reviewed_at' => now(),
                'refund_reviewed_by' => $admin->id,
            ]);
        }

        $payment = $this->paymentRepository->update($payment, [
            'refund_status' => 'approved',
            'refund_reviewed_at' => now(),
            'refund_reviewed_by' => $admin->id,
        ]);

        return $this->completeRefund($payment, $admin, 'admin_approved_refund');
    }

    
    public function invoice(User $user, int $paymentId): array
    {
        $payment = $this->show($user, $paymentId)->load('shipment');

        return [
            'invoice_number' => $payment->invoice_number,
            'payment_reference' => $payment->reference,
            'refund_reference' => $payment->refund_reference,
            'customer' => [
                'name' => $payment->user->name,
                'email' => $payment->user->email,
            ],
            'shipment' => [
                'id' => $payment->shipment?->id,
                'tracking_number' => $payment->shipment?->tracking_number,
                'destination_address' => $payment->shipment?->destination_address,
            ],
            'payment' => [
                'method' => $payment->method,
                'amount' => $payment->amount,
                'discount_percentage' => $payment->discount_percentage,
                'final_amount' => $payment->final_amount,
                'refund_amount' => $payment->refund_amount,
                'status' => $payment->status,
                'refund_status' => $payment->refund_status,
                'paid_at' => $payment->paid_at,
                'refunded_at' => $payment->refunded_at,
            ],
        ];
    }

    
    private function completeRefund(Payment $payment, User $actor, string $activityAction): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $activityAction) {
            $payment = $this->paymentRepository->update($payment, [
                'refund_status' => 'completed',
                'status' => 'failed',
                'refunded_at' => now(),
                'refund_reviewed_at' => $payment->refund_reviewed_at ?? now(),
            ]);

            $payment->user->increment('balance', $payment->refund_amount);

            $this->walletLedgerService->record(
                $payment->user,
                'refund',
                'credit',
                (float) $payment->refund_amount,
                $payment,
                'إضافة رصيد إلى المحفظة بعد تنفيذ الاسترداد.',
                ['actor_id' => $actor->id]
            );

            if ($payment->shipment) {
                $this->applyShipmentTransition($payment->shipment, 'cancelled');
            }

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => $activityAction,
                'subject_type' => Payment::class,
                'subject_id' => $payment->id,
                'properties' => [
                    'refund_amount' => $payment->refund_amount,
                    'refund_status' => $payment->refund_status,
                ],
            ]);

            $this->notificationRepository->create([
                'user_id' => $payment->user_id,
                'type' => 'refund_completed',
                'channel' => 'database',
                'title' => __('messages.payment.refund_completed_title'),
                'message' => __('messages.payment.refund_completed'),
                'data' => ['payment_id' => $payment->id, 'refund_amount' => $payment->refund_amount],
            ]);

            return $payment->refresh()->load(['shipment', 'user', 'walletTransactions']);
        });
    }

    
    private function applyShipmentTransition(Shipment $shipment, string $targetStatus): void
    {
        $allowedTransitions = [
            'pending' => ['processing', 'cancelled'],
            'processing' => ['in_transit', 'cancelled'],
            'in_transit' => ['delivered', 'cancelled'],
            'delivered' => [],
            'cancelled' => [],
        ];

        $currentStatus = $shipment->status;

        if ($currentStatus === $targetStatus) {
            return;
        }

        abort_if(
            !in_array($targetStatus, $allowedTransitions[$currentStatus] ?? [], true),
            422,
            __('messages.shipment.invalid_transition')
        );

        $shipment->update(['status' => $targetStatus]);
    }
}
