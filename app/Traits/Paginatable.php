<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

trait Paginatable
{
    public function paginateQuery(Builder $query, int $defaultPerPage = 15): LengthAwarePaginator
    {
        $perPage = (int) request()->integer('per_page', $defaultPerPage);
        $perPage = $perPage > 100 ? 100 : max($perPage, 1);

        return $query->paginate($perPage)->appends(request()->query());
    }
}