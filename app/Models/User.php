<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\CompanyContext;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $branch_id
 * @property string|null $timezone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Branch|null $branch
 * @property-read Collection<int, Company> $companies
 * @property-read Collection<int, Branch> $branches
 * @property-read Collection<int, Brand> $brands
 */
#[Fillable(['name', 'email', 'password', 'branch_id', 'timezone'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected string $guard_name = 'web';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get the user's primary branch, used as the default when stamping new records.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get every branch the user is allowed to access.
     *
     * @return BelongsToMany<Branch, $this>
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    /**
     * Get the ids of the branches whose records the user may view.
     *
     * Falls back to the primary branch when no branches have been assigned
     * through the pivot, preserving access for legacy single-branch users.
     *
     * @return list<int>
     */
    public function accessibleBranchIds(): array
    {
        $ids = $this->branches()->pluck('branches.id')->all();

        if ($ids === [] && $this->branch_id !== null) {
            $ids = [$this->branch_id];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Get every company the user is allowed to open.
     *
     * @return BelongsToMany<Company, $this>
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)->withTimestamps();
    }

    /**
     * The people working for the companies in view. Those who run the whole
     * group also see accounts that have not been given a company yet.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function inView(Builder $query): void
    {
        $viewer = Auth::user();
        $companyIds = CompanyContext::activeIds();
        $seesEveryone = $viewer instanceof User
            && CompanyContext::coversEveryCompany($viewer)
            && count($companyIds) === CompanyContext::accessible($viewer)->count();

        $query->where(fn (Builder $query) => $query
            ->whereHas('companies', fn (Builder $companies) => $companies->whereIn('companies.id', $companyIds))
            ->when($seesEveryone, fn (Builder $query) => $query->orWhereDoesntHave('companies')));
    }

    /**
     * Whether the user may change the given account: only when every company
     * it can open is one of their own.
     */
    public function canManage(User $account): bool
    {
        $accountCompanyIds = $account->companies()->pluck('companies.id');

        return $accountCompanyIds->isEmpty()
            ? CompanyContext::coversEveryCompany($this)
            : $accountCompanyIds->diff(CompanyContext::accessible($this)->pluck('id'))->isEmpty();
    }

    /**
     * Get every brand the user is allowed to access.
     *
     * @return BelongsToMany<Brand, $this>
     */
    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class);
    }

    /**
     * Get the ids of the brands the user is restricted to.
     *
     * An empty list means the user has no brand restriction at all.
     *
     * @return list<int>
     */
    public function accessibleBrandIds(): array
    {
        return array_values(array_unique(array_map(
            'intval',
            $this->brands()->pluck('brands.id')->all(),
        )));
    }
}
