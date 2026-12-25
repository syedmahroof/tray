<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Models\Scopes\BranchScope;
use App\Models\Scopes\CompanyScope;
use App\Support\BranchAccess;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToBranch
{
    /**
     * Boot the trait: apply the company and branch scopes and stamp new records with the
     * authenticated user's branch when one isn't explicitly provided.
     */
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope(new CompanyScope(throughBranch: true));
        static::addGlobalScope(new BranchScope);

        static::creating(function ($model) {
            if (! $model->branch_id && Auth::check()) {
                $model->branch_id = BranchAccess::defaultBranchId();
            }
        });
    }

    /**
     * Get the branch the record belongs to.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The id of the company that owns the record.
     */
    public function owningCompanyId(): ?int
    {
        return Branch::query()->withoutGlobalScope(CompanyScope::class)->whereKey($this->branch_id)->value('company_id');
    }
}
