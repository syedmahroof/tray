<?php

namespace App\Models\Scopes;

use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Keeps each company's records to itself. Unlike the branch and brand scopes
 * it binds every role, Super Admins included.
 *
 * @implements Scope<Model>
 */
class CompanyScope implements Scope
{
    /**
     * @param  bool  $throughBranch  Whether the record belongs to a company through its branch.
     */
    public function __construct(private bool $throughBranch = false) {}

    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        $companyIds = CompanyContext::activeIds();

        if ($this->throughBranch) {
            $builder->whereIn(
                $model->qualifyColumn('branch_id'),
                DB::table('branches')->select('id')->whereIn('company_id', $companyIds),
            );

            return;
        }

        $builder->whereIn($model->qualifyColumn('company_id'), $companyIds);
    }
}
