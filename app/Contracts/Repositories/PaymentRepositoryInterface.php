<?php

namespace App\Contracts\Repositories;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface PaymentRepositoryInterface
{
    public function create(array $data): Payment;
    public function update(Payment $payment, array $data): Payment;
    public function findForUser(User $user, int $paymentId): ?Payment;
    public function paginateForUser(User $user, array $filters): LengthAwarePaginator;
    public function paginateAll(array $filters): LengthAwarePaginator;
    public function deleteManyForUser(User $user, array $ids): int;
}
