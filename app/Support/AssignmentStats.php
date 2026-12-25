<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;

/**
 * The headline counts shown above listings of records assigned to users.
 */
class AssignmentStats
{
    /**
     * Count the records the query can see, so branch scoped models only count
     * those in the signed-in user's branches.
     *
     * @param  EloquentBuilder<covariant Model>  $query
     * @return array{total: int, assigned: int, unassigned: int, newThisMonth: int}
     */
    public static function for(EloquentBuilder $query): array
    {
        $total = $query->clone()->count();
        $assigned = $query->clone()->whereNotNull('assigned_to')->count();

        return [
            'total' => $total,
            'assigned' => $assigned,
            'unassigned' => $total - $assigned,
            'newThisMonth' => $query->clone()->where('created_at', '>=', now()->startOfMonth())->count(),
        ];
    }
}
