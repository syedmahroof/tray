<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Works out which companies' records the current request may touch: those the
 * user has access to, narrowed by the address they opened, the company they
 * picked in the header, and the company of the record being saved.
 */
class CompanyContext
{
    public const string SESSION_KEY = 'company_id';

    private const string FOCUS_KEY = 'company_focus';

    private const string BRANDS_KEY = 'company_brands_';

    /**
     * The company whose own address is being visited, if any.
     */
    public static function forHost(): ?Company
    {
        return self::remember('company_host', fn (): ?Company => Company::query()->where('domain', request()->getHost())->first());
    }

    /**
     * Every company the user has access to, by name.
     *
     * @return Collection<int, Company>
     */
    public static function accessible(User $user): Collection
    {
        return self::remember(
            'company_access_'.$user->getKey(),
            fn (): Collection => $user->companies()->orderBy('name')->get(['companies.id', 'companies.name'])->toBase(),
        );
    }

    /**
     * The companies the user can choose between at this address.
     *
     * @return Collection<int, Company>
     */
    public static function options(User $user): Collection
    {
        $host = self::forHost();

        return self::accessible($user)
            ->when($host !== null, fn (Collection $companies) => $companies->where('id', $host?->id))
            ->values();
    }

    /**
     * The ids of the companies whose records are in view.
     *
     * @return list<int>
     */
    public static function activeIds(?User $user = null): array
    {
        $user ??= Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        $ids = self::options($user)->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        foreach ([self::selectedId(), request()->attributes->get(self::FOCUS_KEY)] as $narrowedTo) {
            if ($narrowedTo !== null && in_array($narrowedTo, $ids, true)) {
                $ids = [$narrowedTo];
            }
        }

        return $ids;
    }

    /**
     * The one company in view, or null while several are.
     */
    public static function currentId(): ?int
    {
        $ids = self::activeIds();

        return count($ids) === 1 ? $ids[0] : null;
    }

    /**
     * The brands whose products may be seen in the companies in view, or null
     * when there is no limit.
     *
     * @return list<int>|null
     */
    public static function visibleBrandIds(): ?array
    {
        $companyIds = self::activeIds();

        return self::remember(self::BRANDS_KEY.implode('_', $companyIds), fn (): ?array => self::brandIdsOf($companyIds));
    }

    /**
     * The brands the given companies may see between them, or null for all.
     *
     * @param  list<int>  $companyIds
     * @return list<int>|null
     */
    public static function brandIdsOf(array $companyIds): ?array
    {
        if (Company::query()->whereKey($companyIds)->where('sees_all_products', true)->exists()) {
            return null;
        }

        return DB::table('brand_company')->whereIn('company_id', $companyIds)->distinct()->pluck('brand_id')
            ->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * Look the visible brands up again after they change.
     */
    public static function forgetBrands(): void
    {
        foreach (array_keys(request()->attributes->all()) as $key) {
            if (str_starts_with((string) $key, self::BRANDS_KEY)) {
                request()->attributes->remove($key);
            }
        }
    }

    /**
     * Remember the company to show, or null for all of them.
     */
    public static function select(?int $companyId): void
    {
        session()->put(self::SESSION_KEY, $companyId);
    }

    /**
     * Narrow just this request to one company, so everything a record refers
     * to is checked against the company it belongs to.
     */
    public static function focus(?int $companyId): void
    {
        request()->attributes->set(self::FOCUS_KEY, $companyId);
    }

    /**
     * Whether the user runs the whole group, and so may change what the
     * companies have in common, such as roles.
     */
    public static function coversEveryCompany(User $user): bool
    {
        return self::accessible($user)->count() === Company::query()->count();
    }

    private static function selectedId(): ?int
    {
        $request = request();
        $selected = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        return $selected === null ? null : (int) $selected;
    }

    /**
     * Look something up once per request: every scoped query asks for it.
     *
     * @template TValue
     *
     * @param  callable(): TValue  $resolve
     * @return TValue
     */
    private static function remember(string $key, callable $resolve): mixed
    {
        /** @var Request $request */
        $request = request();

        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, $resolve());
        }

        return $request->attributes->get($key);
    }
}
