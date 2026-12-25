<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCompanyRequest;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Product;
use App\Models\Scopes\CatalogueScope;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller implements HasMiddleware
{
    /**
     * Only someone with access to every company decides what each one sees.
     *
     * @return list<\Closure>
     */
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
                abort_unless(CompanyContext::coversEveryCompany($request->user()), 403);

                return $next($request);
            },
        ];
    }

    /**
     * Show who works for each company and which products it may see.
     */
    public function index(): Response
    {
        $productCounts = Product::query()->withoutGlobalScopes()->whereNotNull('brand_id')
            ->groupBy('brand_id')->selectRaw('brand_id, count(*) as total')->pluck('total', 'brand_id');

        return Inertia::render('admin/companies/Index', [
            'companies' => Company::query()->orderBy('name')->get()
                ->map(fn (Company $company): array => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'sees_all_products' => $company->sees_all_products,
                    'brand_ids' => DB::table('brand_company')->where('company_id', $company->id)->pluck('brand_id'),
                ]),
            'users' => User::query()->with(['roles', 'companies'])->orderBy('name')->get(['id', 'name', 'branch_id'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->getRoleNames()->first(),
                    'company_ids' => $user->companies->pluck('id'),
                    'needs_branch_in' => $this->companiesWithoutBranch($user),
                ]),
            'brands' => Brand::query()->withoutGlobalScope(CatalogueScope::class)->orderBy('name')->get(['id', 'name'])
                ->map(fn (Brand $brand): array => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'products_count' => (int) $productCounts->get($brand->id, 0),
                ]),
        ]);
    }

    /**
     * Save who works for the company and which products it may see. The chosen brands are kept
     * while it sees everything, so the limit can be switched back on.
     */
    public function update(SaveCompanyRequest $request, Company $company): RedirectResponse
    {
        DB::transaction(function () use ($request, $company): void {
            $company->update(['sees_all_products' => $request->boolean('sees_all_products')]);

            if (! $company->sees_all_products) {
                $company->brands()->withoutGlobalScope(CatalogueScope::class)->sync($request->validated('brands'));
            }

            if ($request->has('users')) {
                $added = $company->users()->sync($request->validated('users'))['attached'];
                $this->giveOnlyBranch($company, $added);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':company saved.', ['company' => $company->name])]);

        return to_route('companies.index');
    }

    /**
     * Most roles see records branch by branch. Where the company has a single
     * branch there is nothing to choose, so its new people get that one.
     *
     * @param  array<int, int|string>  $userIds
     */
    private function giveOnlyBranch(Company $company, array $userIds): void
    {
        $branchIds = DB::table('branches')->where('company_id', $company->id)->where('is_active', true)->pluck('id');

        if ($branchIds->count() !== 1) {
            return;
        }

        foreach (User::query()->whereKey($userIds)->get() as $user) {
            // Someone still on their first branch only has it as their home
            // branch; listing just the new one would take the old one away.
            $hasBranches = DB::table('branch_user')->where('user_id', $user->id)->exists();
            $user->branches()->syncWithoutDetaching(array_filter([$hasBranches ? null : $user->branch_id, $branchIds->first()]));

            if ($user->branch_id === null) {
                $user->update(['branch_id' => $branchIds->first()]);
            }
        }
    }

    /**
     * The companies the user works for but has no branch in, and so would see
     * no customers, quotations and so on. Admins see every branch anyway.
     *
     * @return list<int>
     */
    private function companiesWithoutBranch(User $user): array
    {
        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return [];
        }

        $covered = DB::table('branches')
            ->whereIn('id', DB::table('branch_user')->where('user_id', $user->id)->select('branch_id'))
            ->when(
                DB::table('branch_user')->where('user_id', $user->id)->doesntExist(),
                fn ($query) => $query->orWhere('id', $user->branch_id),
            )
            ->pluck('company_id');

        return array_values($user->companies->map(fn (Company $company): int => $company->id)->diff($covered)->all());
    }
}
