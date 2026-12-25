<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BranchFilter
{
    /**
     * Narrow a listing query to the requested branch.
     *
     * The listed models are already scoped to the branches the user may see,
     * so asking for any other branch simply matches nothing.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  EloquentBuilder<TModel>  $query
     * @return EloquentBuilder<TModel>
     */
    public static function apply(EloquentBuilder $query, Request $request): EloquentBuilder
    {
        return $query->when(
            $request->input('branch_id'),
            fn (EloquentBuilder $q, $value) => $q->where($q->qualifyColumn('branch_id'), $value),
        );
    }

    /**
     * Resolve the branches a comparison should show.
     *
     * The requested branches are narrowed to the ones the user may actually
     * see; asking for none (or only for branches they cannot access) falls
     * back to every branch available to them.
     *
     * @param  list<int|string>|null  $requested
     * @return Collection<int, Branch>
     */
    public static function resolve(?array $requested): Collection
    {
        $available = BranchAccess::options();

        if ($requested === null || $requested === []) {
            return $available;
        }

        $ids = array_map('intval', $requested);
        $selected = $available->whereIn('id', $ids);

        return $selected->isEmpty() ? $available : $selected->values();
    }
}
