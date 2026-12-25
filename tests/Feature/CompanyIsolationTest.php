<?php

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Builder;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductCategory;
use App\Models\ProductPriceHistory;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VisitReport;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

const LONG_LAST_SITE = 'https://longlast.kaptechengineering.com';

/**
 * Two companies, each with a branch, a Super Admin of its own and one of
 * every kind of record, plus an owner who has access to both.
 */
beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->buildTech = Company::query()->where('name', 'Build Tech')->sole();
    $this->longLast = Company::query()->where('name', 'Long Last')->sole();

    foreach (['buildTech' => 'BT', 'longLast' => 'LL'] as $key => $prefix) {
        $company = $this->{$key};
        $owned = ['company_id' => $company->id];
        $branch = Branch::factory()->create([...$owned, 'name' => "{$prefix} Branch"]);
        $admin = User::factory()->create(['branch_id' => $branch->id, 'name' => "{$prefix} Admin"]);
        $admin->assignRole('Super Admin');
        $admin->branches()->attach($branch);

        $in = ['branch_id' => $branch->id];
        $category = ProductCategory::factory()->create(['name' => "{$prefix} Category"]);
        $brand = Brand::factory()->create(['name' => "{$prefix} Brand"]);
        $contact = Contact::factory()->create([...$in, 'name' => "{$prefix} Contact"]);
        $customer = Customer::factory()->create([...$in, 'name' => "{$prefix} Customer"]);

        $this->{$prefix} = (object) [
            'branch' => $branch, 'admin' => $admin, 'category' => $category, 'brand' => $brand,
            'contact' => $contact, 'customer' => $customer,
            'builder' => Builder::factory()->create([...$in, 'name' => "{$prefix} Builder"]),
            'project' => Project::factory()->create([...$in, 'name' => "{$prefix} Project"]),
            'enquiry' => Enquiry::factory()->create([...$in, 'contact_id' => $contact->id]),
            'visit' => VisitReport::factory()->create([...$in, 'user_id' => $admin->id]),
            'product' => Product::factory()->create(['name' => "{$prefix} Product", 'product_category_id' => $category->id, 'brand_id' => $brand->id]),
            'supplier' => Supplier::factory()->create([...$owned, 'name' => "{$prefix} Supplier"]),
            'quotation' => Quotation::factory()->create([...$in, 'customer_id' => $customer->id, 'created_by' => $admin->id]),
            'order' => Order::factory()->create([...$in, 'customer_id' => $customer->id, 'created_by' => $admin->id]),
        ];
    }

    // As on live: Build Tech sees every product, Long Last only its own brand.
    $this->longLast->brands()->attach($this->LL->brand);

    $this->owner = User::factory()->hasAttached(Company::all())->create(['branch_id' => $this->BT->branch->id, 'name' => 'Group Owner']);
    $this->owner->assignRole('Super Admin');
    $this->owner->branches()->sync([$this->BT->branch->id, $this->LL->branch->id]);
});

/**
 * What a page was given, with * standing for every row of a list.
 */
function shown(TestResponse $response, string $path): mixed
{
    return data_get($response->inertiaProps(), $path);
}

function quotationFor(object $side, array $changes = []): array
{
    return [
        'customer_id' => $side->customer->id,
        'branch_id' => $side->branch->id,
        'quotation_date' => '2026-12-25',
        'status' => 'draft',
        'supply_type' => 'intra',
        'items' => [['product_id' => $side->product->id, 'description' => 'Cover', 'quantity' => 1, 'unit_price' => 100, 'tax_percentage' => 18]],
        ...$changes,
    ];
}

dataset('lists', [
    'customers' => ['customers.index', 'customers', 'customer'],
    'contacts' => ['contacts.index', 'contacts', 'contact'],
    'builders' => ['builders.index', 'builders', 'builder'],
    'projects' => ['projects.index', 'projects', 'project'],
    'visit reports' => ['visit-reports.index', 'visitReports', 'visit'],
    'products' => ['products.index', 'products', 'product'],
    'suppliers' => ['suppliers.index', 'suppliers', 'supplier'],
    'brands' => ['brands.index', 'brands', 'brand'],
    'categories' => ['product-categories.index', 'productCategories', 'category'],
    'branches' => ['branches.index', 'branches', 'branch'],
    'quotations' => ['quotations.index', 'quotations', 'quotation'],
    'sales orders' => ['sales-orders.index', 'orders', 'order'],
]);

test('a company super admin lists only their own company', function (string $route, string $prop, string $record) {
    $ids = shown($this->actingAs($this->LL->admin)->get(route($route))->assertSuccessful(), "{$prop}.data.*.id");

    expect($ids)->toContain($this->LL->{$record}->id)->not->toContain($this->BT->{$record}->id)
        ->and($this->LL->{$record}->newQuery()->pluck('id')->all())->toEqualCanonicalizing($ids);
})->with('lists');

test('a company super admin cannot open, change or delete the other company\'s records', function (string $page, string $record) {
    $this->actingAs($this->LL->admin);
    $url = "/{$page}/{$this->BT->{$record}->id}";

    $this->get($url)->assertNotFound();
    $this->put($url, [])->assertNotFound();
    $this->delete($url)->assertNotFound();

    expect($this->BT->{$record}->newQueryWithoutScopes()->whereKey($this->BT->{$record}->id)->exists())->toBeTrue();
})->with([
    ['customers', 'customer'], ['contacts', 'contact'], ['builders', 'builder'], ['projects', 'project'],
    ['enquiries', 'enquiry'], ['visit-reports', 'visit'], ['products', 'product'], ['quotations', 'quotation'],
    ['sales-orders', 'order'], ['product-categories', 'category'],
]);

test('documents of the other company cannot be printed or downloaded', function () {
    $this->actingAs($this->LL->admin);

    $this->get(route('quotations.pdf', $this->BT->quotation->id))->assertNotFound();
    $this->get(route('quotations.print', $this->BT->quotation->id))->assertNotFound();
    $this->get(route('sales-orders.pdf', $this->BT->order->id))->assertNotFound();
});

test('the quotation form offers nothing of the other company', function () {
    $response = $this->actingAs($this->LL->admin)->get(route('quotations.create'))->assertSuccessful();

    foreach (['customers' => 'customer', 'contacts' => 'contact', 'projects' => 'project', 'builders' => 'builder', 'enquiries' => 'enquiry'] as $prop => $record) {
        expect(shown($response, "{$prop}.*.id"))->toContain($this->LL->{$record}->id)->not->toContain($this->BT->{$record}->id);
    }

    expect(shown($response, 'recordFormOptions.users.*.name'))->toEqualCanonicalizing(['LL Admin', 'Group Owner'])
        ->and($this->getJson(route('quotations.products'))->json('data.*.name'))->toBe(['LL Product']);
});

test('search and the api keep to the company', function () {
    $found = $this->actingAs($this->LL->admin)->getJson(route('global-search', ['q' => 'BT ', 'query' => 'BT ', 'search' => 'BT ']))->assertSuccessful()->json();
    expect(collect($found)->flatten()->filter())->toBeEmpty();

    Sanctum::actingAs($this->LL->admin);
    $this->getJson("/api/customers/{$this->BT->customer->id}")->assertNotFound();
    expect($this->getJson('/api/metadata')->json('branches.*.name'))->toBe(['LL Branch'])
        ->and($this->getJson('/api/metadata')->json('products.*.name'))->toBe(['LL Product']);
});

test('one company\'s quotation cannot name the other company\'s records', function () {
    $this->actingAs($this->LL->admin)
        ->post(route('quotations.store'), quotationFor($this->LL, ['customer_id' => $this->BT->customer->id, 'contact_id' => $this->BT->contact->id]))
        ->assertSessionHasErrors(['customer_id', 'contact_id']);

    $this->post(route('quotations.store'), quotationFor($this->LL, ['items' => quotationFor($this->BT)['items']]))
        ->assertSessionHasErrors('items.0.product_id');

    $this->post(route('quotations.store'), quotationFor($this->LL, ['branch_id' => $this->BT->branch->id]))
        ->assertSessionHasErrors('branch_id');

    $this->post(route('quotations.store'), quotationFor($this->LL))->assertSessionHasNoErrors();
});

test('an owner viewing both companies still cannot mix them in one quotation', function () {
    $this->actingAs($this->owner)
        ->post(route('quotations.store'), quotationFor($this->LL, ['customer_id' => $this->BT->customer->id]))
        ->assertSessionHasErrors('customer_id');

    $this->post(route('quotations.store'), quotationFor($this->LL))->assertSessionHasNoErrors();
});

test('an owner sees both companies and can switch to one', function () {
    $this->actingAs($this->owner);
    expect(shown($this->get(route('customers.index')), 'customers.total'))->toBe(2);

    $this->from(route('customers.index'))->post(route('company.switch'), ['company_id' => $this->longLast->id])
        ->assertRedirect(route('customers.index'));
    expect(shown($this->get(route('customers.index')), 'customers.data.*.name'))->toBe(['LL Customer']);

    $this->post(route('company.switch'), ['company_id' => null]);
    expect(shown($this->get(route('customers.index')), 'customers.total'))->toBe(2);
});

test('switching while on a record goes to the dashboard', function () {
    $this->actingAs($this->owner)->from(route('customers.show', $this->BT->customer))
        ->post(route('company.switch'), ['company_id' => $this->longLast->id])
        ->assertRedirect(route('dashboard'));
});

test('switching never leads to another site', function (string $next) {
    $this->actingAs($this->owner)->from(route('customers.index'))
        ->post(route('company.switch'), ['company_id' => $this->longLast->id, 'next' => $next])
        ->assertRedirect(route('customers.index'));
})->with(['https://evil.example', '//evil.example', '/\\evil.example']);

test('nobody can switch to a company they have no access to', function () {
    $this->actingAs($this->LL->admin)
        ->post(route('company.switch'), ['company_id' => $this->buildTech->id])
        ->assertSessionHasErrors('company_id');

    $this->withSession(['company_id' => $this->buildTech->id]);
    expect(shown($this->get(route('customers.index')), 'customers.data.*.name'))->toBe(['LL Customer']);
});

test('creating while viewing both companies asks which one first', function () {
    $this->actingAs($this->owner)->get(route('quotations.create'))
        ->assertInertia(fn ($page) => $page->component('companies/Choose')->where('next', '/quotations/create'));

    $this->post(route('company.switch'), ['company_id' => $this->longLast->id, 'next' => '/quotations/create'])
        ->assertRedirect('/quotations/create');

    expect(shown($this->get(route('quotations.create')), 'customers.*.name'))->toBe(['LL Customer']);
});

test('a form opened from a record uses that record\'s company', function () {
    $this->actingAs($this->owner);

    expect(shown($this->get(route('quotations.create', ['customer_id' => $this->LL->customer->id])), 'customers.*.name'))->toBe(['LL Customer']);

    $this->post(route('company.switch'), ['company_id' => null]);
    expect(shown($this->get(route('quotations.edit', $this->BT->quotation)), 'customers.*.name'))->toBe(['BT Customer']);
});

test('the long last address shows only long last, even to an owner', function () {
    $this->actingAs($this->owner);

    expect(shown($this->get(LONG_LAST_SITE.'/customers'), 'customers.data.*.name'))->toBe(['LL Customer'])
        ->and(shown($this->get(LONG_LAST_SITE.'/customers'), 'company.options.*.name'))->toBe(['Long Last']);

    $this->get(LONG_LAST_SITE."/customers/{$this->BT->customer->id}")->assertNotFound();
});

test('build tech people cannot use the long last address', function () {
    $this->actingAs($this->BT->admin)->get(LONG_LAST_SITE.'/dashboard')
        ->assertRedirect()->assertSessionHasErrors('email');
    $this->assertGuest('web');

    Sanctum::actingAs($this->BT->admin);
    $this->getJson(LONG_LAST_SITE.'/api/customers')->assertForbidden();
});

test('each company keeps its own suppliers', function () {
    $this->actingAs($this->LL->admin);

    $this->post(route('suppliers.store'), ['name' => 'BT Supplier', 'is_active' => true])->assertSessionHasNoErrors();
    $this->post(route('suppliers.store'), ['name' => 'LL Supplier', 'is_active' => true])->assertSessionHasErrors('name');

    $this->assertDatabaseHas('suppliers', ['name' => 'BT Supplier', 'company_id' => $this->longLast->id]);
});

test('products are common: a company that sees all of them also sees the other\'s', function () {
    expect(shown($this->actingAs($this->BT->admin)->get(route('products.index')), 'products.data.*.name'))
        ->toEqualCanonicalizing(['BT Product', 'LL Product']);

    $this->post(route('quotations.store'), quotationFor($this->BT, ['items' => quotationFor($this->LL)['items']]))
        ->assertSessionHasNoErrors();
});

test('long last sees another brand as soon as the setting allows it', function () {
    $this->actingAs($this->owner)->put(route('companies.update', $this->longLast), [
        'sees_all_products' => false, 'brands' => [$this->LL->brand->id, $this->BT->brand->id],
    ])->assertSessionHasNoErrors();
    expect(shown($this->actingAs($this->LL->admin)->get(route('products.index')), 'products.data.*.name'))
        ->toEqualCanonicalizing(['BT Product', 'LL Product']);

    $this->actingAs($this->owner)->put(route('companies.update', $this->longLast), ['sees_all_products' => false, 'brands' => [$this->BT->brand->id]]);
    expect(shown($this->actingAs($this->LL->admin)->get(route('products.index')), 'products.data.*.name'))->toBe(['BT Product']);

    $this->actingAs($this->owner)->put(route('companies.update', $this->longLast), ['sees_all_products' => true]);
    expect(shown($this->actingAs($this->LL->admin)->get(route('products.index')), 'products.total'))->toBe(2);
});

test('a limited company needs at least one brand', function () {
    $this->actingAs($this->owner)
        ->put(route('companies.update', $this->longLast), ['sees_all_products' => false, 'brands' => []])
        ->assertSessionHasErrors('brands');
});

test('only someone with access to every company can open the setting', function () {
    $this->actingAs($this->LL->admin)->get(route('companies.index'))->assertForbidden();
    $this->put(route('companies.update', $this->longLast), ['sees_all_products' => true])->assertForbidden();

    expect($this->longLast->fresh()->sees_all_products)->toBeFalse();
});

test('one company never sees the other\'s prices for a shared product', function () {
    foreach ([$this->BT, $this->LL] as $side) {
        ProductBranchPrice::factory()->create(['product_id' => $this->LL->product->id, 'branch_id' => $side->branch->id]);
        ProductPriceHistory::query()->create([
            'product_id' => $this->LL->product->id, 'branch_id' => $side->branch->id, 'field' => 'cost',
            'old_value' => 1, 'new_value' => 2, 'changed_at' => now(),
        ]);
    }

    $this->actingAs($this->LL->admin)->get(route('products.show', $this->LL->product))
        ->assertInertia(fn ($page) => $page
            ->where('branchPrices', fn ($prices) => collect($prices)->pluck('branch_id')->all() === [$this->LL->branch->id])
            ->reloadOnly('priceHistory', fn ($reload) => $reload
                ->where('priceHistory.data', fn ($rows) => collect($rows)->pluck('branch_id')->all() === [$this->LL->branch->id])));

    expect(collect($this->getJson(route('quotations.products'))->json('data.0.rates'))->keys()->all())->toBe([$this->LL->branch->id]);
});

test('what a limited company adds stays visible to it and is shared', function () {
    $this->actingAs($this->LL->admin)->post(route('brands.store'), ['name' => 'Fresh', 'is_active' => true])->assertSessionHasNoErrors();
    $fresh = Brand::query()->where('name', 'Fresh')->sole();

    $product = ['name' => 'Fresh Product', 'product_category_id' => $this->LL->category->id, 'is_active' => true];
    $this->post(route('products.store'), $product)->assertSessionHasErrors('brand_id');
    $this->post(route('products.store'), [...$product, 'brand_id' => $this->BT->brand->id])->assertSessionHasErrors('brand_id');
    $this->post(route('products.store'), [...$product, 'brand_id' => $fresh->id])->assertSessionHasNoErrors();

    expect(shown($this->get(route('products.index')), 'products.data.*.name'))->toContain('Fresh Product')
        ->and(shown($this->actingAs($this->BT->admin)->get(route('products.index')), 'products.data.*.name'))->toContain('Fresh Product');
});

test('a limited company cannot delete a shared product', function () {
    $this->actingAs($this->LL->admin)->delete(route('products.destroy', $this->LL->product));
    $this->assertModelExists($this->LL->product);

    // Nor a category that holds products it cannot see.
    $hidden = Product::factory()->create(['product_category_id' => $this->LL->category->id, 'brand_id' => $this->BT->brand->id]);
    $this->LL->product->delete();
    Product::factory()->create(['product_category_id' => $this->LL->category->id, 'brand_id' => $this->LL->brand->id])->delete();
    $this->actingAs($this->owner)->withSession(['company_id' => $this->longLast->id])->delete(route('product-categories.destroy', $this->LL->category->id));
    $this->assertModelExists($hidden);
    $this->assertModelExists($this->LL->category);
});

test('a supplier added while viewing both companies needs a company', function () {
    $this->actingAs($this->owner)->post(route('suppliers.store'), ['name' => 'Fresh'])->assertSessionHasErrors('company_id');
    $this->post(route('suppliers.store'), ['name' => 'Fresh', 'company_id' => $this->longLast->id])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('suppliers', ['name' => 'Fresh', 'company_id' => $this->longLast->id]);
});

test('a record cannot be moved to the other company', function () {
    $this->actingAs($this->owner)
        ->put(route('suppliers.update', $this->BT->supplier), ['name' => 'Renamed', 'company_id' => $this->longLast->id])
        ->assertSessionHasNoErrors();

    expect($this->BT->supplier->fresh())->company_id->toBe($this->buildTech->id)->name->toBe('Renamed');
});

test('a company admin manages only their own company\'s people', function () {
    $this->actingAs($this->LL->admin);
    $account = fn (array $changes = []) => [
        'name' => 'New', 'email' => 'new@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        'role' => 'Super Admin', 'companies' => [$this->longLast->id], 'branches' => [$this->LL->branch->id], ...$changes,
    ];

    $users = collect(shown($this->get(route('users.index')), 'users.data'))->pluck('can_manage', 'name');
    expect($users->all())->toEqualCanonicalizing(['Group Owner' => false, 'LL Admin' => true]);

    // The owner's Build Tech branch, bank details included, stays out of the list.
    $owner = collect($this->get(route('users.index'))->inertiaProps('users.data'))->firstWhere('name', 'Group Owner');
    expect($owner['branch'])->toBeNull()->and(array_column($owner['companies'], 'name'))->toBe(['Long Last']);

    $this->get(route('users.edit', $this->owner))->assertForbidden();
    $this->put(route('users.update', $this->BT->admin), $account())->assertForbidden();
    $this->delete(route('users.destroy', $this->BT->admin))->assertForbidden();
    $this->post(route('users.store'), $account(['companies' => [$this->buildTech->id]]))->assertSessionHasErrors('companies.0');
    $this->post(route('users.store'), $account(['branches' => [$this->BT->branch->id]]))->assertSessionHasErrors('branches.0');
    $this->post(route('users.store'), $account(['brands' => [$this->BT->brand->id]]))->assertSessionHasErrors('brands.0');
    $this->post(route('users.store'), $account(['brands' => [$this->LL->brand->id]]))->assertSessionHasNoErrors();
    $this->post(route('roles.store'), ['name' => 'Sneaky'])->assertForbidden();

    expect(User::query()->where('email', 'new@example.com')->sole()->companies->pluck('name')->all())->toBe(['Long Last']);
});

test('an owner can give a user access to both companies', function () {
    $this->actingAs($this->owner)->post(route('users.store'), [
        'name' => 'Both', 'email' => 'both@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        'role' => 'Manager', 'companies' => [$this->buildTech->id, $this->longLast->id],
        'branches' => [$this->BT->branch->id, $this->LL->branch->id],
    ])->assertSessionHasNoErrors();

    $both = User::query()->where('email', 'both@example.com')->sole();
    expect(shown($this->actingAs($both)->get(route('customers.index')), 'customers.total'))->toBe(2);

    // Their home branch is Build Tech's, so in Long Last its own branch is used.
    $this->withSession(['company_id' => $this->longLast->id])->get(route('quotations.create'))
        ->assertInertia(fn ($page) => $page->where('defaultBranchId', $this->LL->branch->id));
});

test('someone without a company sees nothing', function () {
    $nobody = User::factory()->create();
    $nobody->companies()->detach();
    $nobody->assignRole('Super Admin');

    expect($this->actingAs($nobody)->get(route('customers.index'))->inertiaProps('customers')['total'])->toBe(0);
});

test('the companies page needs its own permission', function () {
    $manager = User::factory()->hasAttached(Company::all())->create();
    $manager->assignRole('Admin');
    $save = fn () => $this->put(route('companies.update', $this->longLast), ['sees_all_products' => true]);

    // Being allowed to manage branches is not enough.
    expect($manager->can('branches.update'))->toBeTrue();
    $this->actingAs($manager)->get(route('companies.index'))->assertForbidden();
    $save()->assertForbidden();

    $manager->givePermissionTo('companies.view');
    $this->get(route('companies.index'))->assertSuccessful();
    $save()->assertForbidden();
    expect($this->longLast->fresh()->sees_all_products)->toBeFalse();

    $manager->givePermissionTo('companies.update');
    $save()->assertRedirect(route('companies.index'));
    expect($this->longLast->fresh()->sees_all_products)->toBeTrue();
});

test('the upgrade gives the companies permissions to super admins only', function () {
    Permission::query()->where('name', 'like', 'companies.%')->delete();
    $migration = require database_path('migrations/2026_12_25_100002_add_company_permissions.php');
    $migration->up();
    $migration->up();

    $holders = Role::query()->whereHas('permissions', fn ($query) => $query->where('name', 'like', 'companies.%'))->pluck('name')->all();
    expect(Permission::query()->where('name', 'like', 'companies.%')->count())->toBe(2)
        ->and($holders)->toBe(['Super Admin']);
});

test('the companies page chooses who works for each company', function () {
    $colleague = User::factory()->create(['branch_id' => $this->BT->branch->id, 'name' => 'Anju']);
    $colleague->assignRole('Manager');
    $save = fn (array $users) => $this->actingAs($this->owner)->put(route('companies.update', $this->longLast), [
        'sees_all_products' => false, 'brands' => [$this->LL->brand->id], 'users' => $users,
    ]);
    $customers = fn () => shown($this->actingAs($colleague->fresh())->get(route('customers.index')), 'customers.data.*.name');

    // Long Last has one branch, so she gets it and keeps the one she had.
    $save([$this->owner->id, $this->LL->admin->id, $colleague->id])->assertSessionHasNoErrors();
    expect($customers())->toEqualCanonicalizing(['BT Customer', 'LL Customer']);

    $save([$this->owner->id, $this->LL->admin->id])->assertSessionHasNoErrors();
    expect($customers())->toBe(['BT Customer'])
        ->and($this->LL->admin->companies()->count())->toBe(1);
});

test('nobody can take away their own access on the companies page', function () {
    $this->actingAs($this->owner)->put(route('companies.update', $this->longLast), [
        'sees_all_products' => true, 'users' => [$this->LL->admin->id],
    ])->assertSessionHasErrors('users');

    expect($this->owner->companies()->count())->toBe(2);
});

test('the companies page points out who has no branch in their company', function () {
    Branch::factory()->create(['company_id' => $this->longLast->id]);
    $colleague = User::factory()->create(['branch_id' => $this->BT->branch->id, 'name' => 'Anju']);
    $colleague->assignRole('Manager');

    $this->actingAs($this->owner)->put(route('companies.update', $this->longLast), [
        'sees_all_products' => true, 'users' => [$this->owner->id, $colleague->id],
    ])->assertSessionHasNoErrors();

    $users = collect($this->get(route('companies.index'))->inertiaProps('users'))->pluck('needs_branch_in', 'name');
    expect($users['Anju'])->toBe([$this->longLast->id])->and($users['Group Owner'])->toBe([]);
});
