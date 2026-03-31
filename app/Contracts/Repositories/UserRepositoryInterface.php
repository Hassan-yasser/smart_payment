<?php

namespace App\Contracts\Repositories;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;
    public function create(array $data): User;
    public function update(User $user, array $data): User;
    public function paginateActive(): LengthAwarePaginator;
    public function paginateAll(array $filters = []): LengthAwarePaginator;
    public function findById(int $id): ?User;
}
