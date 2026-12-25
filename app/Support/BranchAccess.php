<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class BranchAccess
{
    /**
     * Determine if the authenticated user may choose which branch a record belongs to.
     *
     * Admins may always choose; everyone else only when they have access to more
     * than one branch (otherwise the record is stamped with their only branch).
     */
    public static function canChooseBranch(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return true;
        }

        return self::options()->count() > 1;
    }

    /**
     * Get the branches available for selection, scoped to what the user may access
     * in the companies in view.
     *
     * @return Collection<int, Branch>
     */
    public static function options(): Collection
    {
        $user = Auth::user();

        $query = Branch::query()->orderBy('name');

        if ($user && ! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->whereIn('id', $user->accessibleBranchIds());
        }

        return $query->get(['id', 'name', 'code']);
    }

    /**
     * The branch a record is stamped with when none is chosen: the user's own,
     * or the first they can use in the company in view when theirs is not in it.
     */
    public static function defaultBranchId(): ?int
    {
        $user = Auth::user();

        if (! $user || $user->branch_id === null) {
            return null;
        }

        $branchIds = self::options()->modelKeys();

        return in_array($user->branch_id, $branchIds, true) ? $user->branch_id : ($branchIds[0] ?? null);
    }
}
