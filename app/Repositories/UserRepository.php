<?php

namespace App\Repositories;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Traits\Paginatable;
use Illuminate\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    use Paginatable;

    
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    
    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    
    public function update(User $user, array $data): User
    {
        $user->update($data);
        return $user->refresh();
    }

    
    public function paginateActive(): LengthAwarePaginator
    {
        return $this->paginateQuery(User::query()->where('is_active', true)->latest());
    }

    
    public function paginateAll(array $filters = []): LengthAwarePaginator
    {
        $query = User::query()
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', fn ($q) => $q->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)));

        return $this->paginateQuery($query->latest());
    }

    
    public function findById(int $id): ?User
    {
        return User::query()->find($id);
    }
}
