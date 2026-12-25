<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $company_id
 * @property-read Company $company
 */
trait BelongsToCompany
{
    /**
     * Boot the trait: apply the company scope and stamp new records with the
     * company in view. Seeders and commands default to the first company.
     */
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model) {
            $model->company_id ??= Auth::check()
                ? CompanyContext::currentId()
                : Company::query()->orderBy('id')->value('id');
        });
    }

    /**
     * Get the company the record belongs to.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The id of the company that owns the record.
     */
    public function owningCompanyId(): ?int
    {
        return $this->company_id;
    }
}
