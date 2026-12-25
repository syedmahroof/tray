<?php

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->buildTech = Company::query()->where('name', 'Build Tech')->sole();
    $this->longLast = Company::query()->where('name', 'Long Last')->sole();
    $calicut = Branch::factory()->create(['company_id' => $this->buildTech->id, 'name' => 'Calicut']);
    $kochi = Branch::factory()->create(['company_id' => $this->longLast->id, 'name' => 'Kochi']);
    Customer::factory()->create(['branch_id' => $calicut->id, 'name' => 'Malabar Traders']);
    Customer::factory()->create(['branch_id' => $kochi->id, 'name' => 'Periyar Stores']);
    $this->brand = Brand::factory()->create(['name' => 'Cover Brand']);
    $this->hiddenBrand = Brand::factory()->create(['name' => 'Valve Brand']);
    $this->longLast->brands()->attach($this->brand);

    $this->owner = User::factory()->hasAttached(Company::all())->create(['branch_id' => $calicut->id]);
    $this->owner->assignRole('Super Admin');
    $this->kochi = $kochi;
});

test('an owner switches between companies from the header', function () {
    $this->actingAs($this->owner);

    visit('/customers')->on()->desktop()
        ->assertSee('Malabar Traders')->assertSee('Periyar Stores')
        ->click('@company-switcher')->click("@company-{$this->longLast->id}")
        ->assertDontSee('Malabar Traders')->assertSee('Periyar Stores')
        ->assertPathIs('/customers')
        ->click('@company-switcher')->click('@company-all')
        ->assertSee('Malabar Traders')
        ->assertNoJavaScriptErrors();
});

test('the switcher fits and works on a phone', function (int $width) {
    $this->actingAs($this->owner);

    $page = visit('/customers')->on()->mobile()->assertNoJavaScriptErrors();
    $page->resize($width, 800)->assertSee('Malabar Traders');

    $problems = $page->script(<<<'JS'
        (() => {
            const buttons = [...document.querySelectorAll('header button, header a, header input')].filter((el) => el.offsetWidth);
            const covered = buttons.filter((el) => {
                const box = el.getBoundingClientRect();
                const top = document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2);
                return box.right > innerWidth + 1 || !top || !(el.contains(top) || top.contains(el));
            });
            return covered.map((el) => el.getAttribute('aria-label') || el.textContent.trim());
        })()
        JS);

    expect($problems)->toBe([]);

    $page->click('@company-switcher')->click("@company-{$this->longLast->id}")->assertDontSee('Malabar Traders')
        ->screenshot(filename: "company-switcher-{$width}");
})->with([375, 360, 768]);

test('creating while viewing both companies asks which one', function () {
    $this->actingAs($this->owner);

    visit('/customers/create')->on()->desktop()
        ->assertSee('Which company is this for?')
        ->screenshot(filename: 'company-choose')
        ->click("@choose-company-{$this->longLast->id}")
        ->assertPathIs('/customers/create')
        ->assertDontSee('Which company is this for?')
        ->assertSee('Long Last')
        ->assertNoJavaScriptErrors();
});

test('branches and brands on the user form follow the chosen companies', function () {
    $this->actingAs($this->owner);
    $colleague = User::factory()->create(['name' => 'Anju']);
    $colleague->assignRole('Manager');

    visit("/users/{$colleague->id}/edit")->on()->desktop()
        ->assertSee('Calicut')->assertDontSee('Kochi')
        ->click("@company-access-{$this->longLast->id}")
        ->assertSee('Kochi')->assertSee('Cover Brand')
        ->click("@branch-{$this->kochi->id}")
        ->screenshot(filename: 'company-user-form')
        ->press('Save')
        ->assertPathIs('/users')
        ->assertSee('Build Tech, Long Last')
        ->assertNoJavaScriptErrors();

    expect($colleague->companies()->count())->toBe(2)
        ->and($colleague->branches()->pluck('branches.id')->all())->toBe([$this->kochi->id]);
});

test('a supplier added while viewing both companies asks for its company', function () {
    $this->actingAs($this->owner);

    visit('/suppliers')->on()->desktop()
        ->press('New supplier')
        ->fill('#supplier-name', 'Fresh Supplier')
        ->click('#company_id')->click('[role="option"]:has-text("Long Last")')
        ->press('[type="submit"]')
        ->assertSee('Fresh Supplier');

    expect(Supplier::query()->where('name', 'Fresh Supplier')->sole()->company_id)->toBe($this->longLast->id);
});

test('the owner chooses who works for a company and which brands it sees', function () {
    $this->actingAs($this->owner);
    $id = $this->longLast->id;
    $colleague = User::factory()->create(['name' => 'Anju']);
    $colleague->assignRole('Manager');

    visit('/companies')->on()->desktop()
        ->assertSee('Valve Brand')
        ->click("@company-{$id}-brand-{$this->hiddenBrand->id}")
        ->click("@company-{$id}-user-{$colleague->id}")
        ->screenshot(filename: 'company-settings')
        ->click("@save-company-{$id}")
        ->assertSee('Long Last saved.')
        ->assertNoJavaScriptErrors();
    expect($this->longLast->brands()->pluck('brands.id')->all())->toEqualCanonicalizing([$this->brand->id, $this->hiddenBrand->id]);

    expect($colleague->companies()->pluck('name')->all())->toEqualCanonicalizing(['Build Tech', 'Long Last']);

    visit('/companies')->on()->mobile()
        ->screenshot(filename: 'company-settings-phone')
        ->click("@company-{$id}-all")
        ->assertDontSee('Valve Brand')
        ->click("@save-company-{$id}")
        ->assertSee('Long Last saved.');
    expect($this->longLast->fresh()->sees_all_products)->toBeTrue();
});
