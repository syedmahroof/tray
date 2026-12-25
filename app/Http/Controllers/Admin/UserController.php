<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Scopes\CatalogueScope;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));

        return Inertia::render('admin/users/Index', [
            'users' => User::query()
                ->inView()
                ->with([
                    // Another company's branch, or its name, is not shown here.
                    'branch:id,name,company_id',
                    'roles',
                    'companies' => fn ($query) => $query->select(['companies.id', 'companies.name'])
                        ->whereIn('companies.id', CompanyContext::accessible($request->user())->pluck('id')),
                ])
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (User $user): array => [...$user->toArray(), 'can_manage' => $request->user()->canManage($user)]),
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): Response
    {
        return Inertia::render('admin/users/Create', [
            ...$this->accessOptions(),
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(SaveUserRequest $request): RedirectResponse
    {
        $branchIds = $request->validated('branches', []);

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'branch_id' => $branchIds[0] ?? null,
        ]);

        $user->syncRoles([$request->validated('role')]);
        $user->companies()->sync($request->validated('companies'));
        $user->branches()->sync($branchIds);
        $user->brands()->sync($request->validated('brands', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('users.index');
    }

    /**
     * Show the form for editing the given user.
     */
    public function edit(User $user): Response
    {
        $this->ensureManageable($user);

        return Inertia::render('admin/users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'branch_id' => $user->branch_id,
                'company_ids' => $user->companies()->pluck('companies.id'),
                'branch_ids' => $user->branches()->withoutGlobalScope(CompanyScope::class)->pluck('branches.id'),
                'brand_ids' => $user->brands()->withoutGlobalScope(CatalogueScope::class)->pluck('brands.id'),
                'role' => $user->roles->pluck('name')->first(),
            ],
            ...$this->accessOptions(),
        ]);
    }

    /**
     * Update the given user.
     */
    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        $branchIds = $request->validated('branches', []);

        $user->fill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'branch_id' => $branchIds[0] ?? null,
        ]);

        if ($password = $request->validated('password')) {
            $user->password = $password;
        }

        $user->save();

        $user->syncRoles([$request->validated('role')]);
        $user->companies()->sync($request->validated('companies'));
        $user->branches()->sync($branchIds);
        $user->brands()->sync($request->validated('brands', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('users.index');
    }

    /**
     * Remove the given user.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        if (auth()->user()->is($user)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('You cannot delete your own account from here.')]);

            return back();
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return to_route('users.index');
    }

    /**
     * What an account can be given: only what the person managing it has,
     * whichever company they are looking at.
     *
     * @return array<string, mixed>
     */
    private function accessOptions(): array
    {
        $companies = CompanyContext::accessible(auth()->user());
        $companyIds = $companies->map(fn (Company $company): int => $company->id)->values();
        $brandIds = CompanyContext::brandIdsOf($companyIds->all());
        $seeingAll = Company::query()->where('sees_all_products', true)->pluck('id');

        return [
            'companies' => $companies->map->only(['id', 'name'])->values(),
            'branches' => Branch::query()->withoutGlobalScope(CompanyScope::class)
                ->whereIn('company_id', $companies->pluck('id'))->orderBy('name')->get(['id', 'name', 'company_id']),
            'brands' => Brand::query()->withoutGlobalScope(CatalogueScope::class)->with('companies:id')
                ->when($brandIds !== null, fn ($query) => $query->whereKey($brandIds))->orderBy('name')->get(['id', 'name'])
                ->map(fn (Brand $brand): array => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'company_ids' => $brand->companies->pluck('id')->merge($seeingAll)->intersect($companyIds)->unique()->values(),
                ]),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
        ];
    }

    private function ensureManageable(User $user): void
    {
        abort_unless(auth()->user()->canManage($user), 403, __('This user also works for another company.'));
    }
}
