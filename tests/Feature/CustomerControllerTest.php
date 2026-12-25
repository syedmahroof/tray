<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('users without permission cannot view customers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('customers.index'))->assertForbidden();
});

test('sales executives can create, update, and delete a customer within their own branch', function () {
    $branch = Branch::factory()->create();
    $salesExecutive = User::factory()->create(['branch_id' => $branch->id]);
    $salesExecutive->assignRole('Sales Executive');

    $this->actingAs($salesExecutive)
        ->post(route('customers.store'), [
            ...mandatoryPartyDetails(),
            'name' => 'Jane Customer',
            'phone' => '555-1234',
        ])
        ->assertRedirect();

    $customer = Customer::where('name', 'Jane Customer')->first();
    expect($customer)->not->toBeNull();
    expect($customer->branch_id)->toBe($branch->id);

    $this->actingAs($salesExecutive)
        ->get(route('customers.show', $customer))
        ->assertSuccessful();

    $this->actingAs($salesExecutive)
        ->patch(route('customers.update', $customer), [
            ...mandatoryPartyDetails(),
            'name' => 'Jane Updated',
        ])
        ->assertRedirect(route('customers.show', $customer));

    expect($customer->refresh()->name)->toBe('Jane Updated');

    $this->actingAs($salesExecutive)
        ->delete(route('customers.destroy', $customer))
        ->assertRedirect(route('customers.index'));

    $this->assertModelMissing($customer);
});

test('a customer keeps a default price type, which can be cleared', function () {
    $branch = Branch::factory()->create();
    $salesExecutive = User::factory()->create(['branch_id' => $branch->id]);
    $salesExecutive->assignRole('Sales Executive');

    $this->actingAs($salesExecutive)
        ->post(route('customers.store'), [...mandatoryPartyDetails(), 'name' => 'Project Buyer', 'rate_tier' => 'PR'])
        ->assertRedirect();

    $customer = Customer::where('name', 'Project Buyer')->first();
    expect($customer->rate_tier)->toBe('PR');

    // "No default" is submitted as "none" because a select cannot be empty.
    $this->actingAs($salesExecutive)
        ->patch(route('customers.update', $customer), [...mandatoryPartyDetails(), 'name' => 'Project Buyer', 'rate_tier' => 'none'])
        ->assertRedirect(route('customers.show', $customer));

    expect($customer->refresh()->rate_tier)->toBeNull();

    $this->actingAs($salesExecutive)
        ->patch(route('customers.update', $customer), [...mandatoryPartyDetails(), 'name' => 'Project Buyer', 'rate_tier' => 'XX'])
        ->assertSessionHasErrors('rate_tier');
});

test('a customer can be created with a GST number', function () {
    $branch = Branch::factory()->create();
    $salesExecutive = User::factory()->create(['branch_id' => $branch->id]);
    $salesExecutive->assignRole('Sales Executive');

    $this->actingAs($salesExecutive)
        ->post(route('customers.store'), [
            ...mandatoryPartyDetails(),
            'name' => 'GST Customer',
            'gst_number' => '29ABCDE1234F1Z5',
        ])
        ->assertRedirect();

    expect(Customer::where('name', 'GST Customer')->first()->gst_number)->toBe('29ABCDE1234F1Z5');
});

test('sales executives only see customers belonging to their own branch', function () {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $salesExecutive = User::factory()->create(['branch_id' => $branchA->id]);
    $salesExecutive->assignRole('Sales Executive');
    Customer::factory()->create(['branch_id' => $branchA->id, 'name' => 'Branch A Customer']);
    Customer::factory()->create(['branch_id' => $branchB->id, 'name' => 'Branch B Customer']);

    $response = $this->actingAs($salesExecutive)->get(route('customers.index'));

    $response->assertInertia(fn ($page) => $page
        ->has('customers.data', 1)
        ->where('customers.data.0.name', 'Branch A Customer'));
});

test('the customer index can be filtered by a search term', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    Customer::factory()->create(['name' => 'Searchable Sam']);
    Customer::factory()->create(['name' => 'Hidden Hank']);

    $this->actingAs($admin)
        ->get(route('customers.index', ['search' => 'Searchable']))
        ->assertInertia(fn ($page) => $page
            ->has('customers.data', 1)
            ->where('customers.data.0.name', 'Searchable Sam')
            ->where('filters.search', 'Searchable'));
});

test('the customer index can be filtered by assignee', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $assignee = User::factory()->create();
    Customer::factory()->create(['name' => 'Assigned Amy', 'assigned_to' => $assignee->id]);
    Customer::factory()->create(['name' => 'Unassigned Ursula']);

    $this->actingAs($admin)
        ->get(route('customers.index', ['assigned_to' => $assignee->id]))
        ->assertInertia(fn ($page) => $page
            ->has('customers.data', 1)
            ->where('customers.data.0.name', 'Assigned Amy')
            ->where('filters.assigned_to', (string) $assignee->id));
});

test('a one-time party can be added on the spot from the quotation form', function () {
    $branch = Branch::factory()->create();
    $salesExecutive = User::factory()->create(['branch_id' => $branch->id]);
    $salesExecutive->assignRole('Sales Executive');

    $this->actingAs($salesExecutive)
        ->postJson(route('customers.quick-store'), [
            ...mandatoryPartyDetails(),
            'name' => 'Walk-in Party',
            'phone' => '9876543210',
            'gst_number' => '32ABCDE1234F1Z5',
            'assigned_to' => $salesExecutive->id,
        ])
        ->assertCreated()
        ->assertJsonPath('name', 'Walk-in Party')
        ->assertJsonPath('gst_number', '32ABCDE1234F1Z5');

    expect(Customer::where('name', 'Walk-in Party')->first())
        ->branch_id->toBe($branch->id)
        ->assigned_to->toBe($salesExecutive->id)
        ->phone->toBe('9876543210');
});

test('an on-the-spot customer needs the same details as the full form', function () {
    $salesExecutive = User::factory()->create(['branch_id' => Branch::factory()]);
    $salesExecutive->assignRole('Sales Executive');

    $this->actingAs($salesExecutive)
        ->postJson(route('customers.quick-store'), ['name' => 'Walk-in Party'])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['phone', 'address', 'state_id', 'district_id', 'location_id', 'assigned_to']);

    $this->get(route('quotations.create'))
        ->assertInertia(fn ($page) => $page->has('recordFormOptions.users')->has('recordFormOptions.countries'));
});

test('an admin must pick the branch for an on-the-spot customer', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->postJson(route('customers.quick-store'), ['name' => 'Walk-in Party'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('branch_id');

    $this->actingAs(User::factory()->create())
        ->postJson(route('customers.quick-store'), ['name' => 'Walk-in Party'])
        ->assertForbidden();
});

test('a customer keeps additional contacts, replaced on update and removed with it', function () {
    $salesExecutive = User::factory()->create(['branch_id' => Branch::factory()]);
    $salesExecutive->assignRole('Sales Executive');
    $this->actingAs($salesExecutive)->post(route('customers.store'), [
        ...mandatoryPartyDetails(),
        'name' => 'Main Party',
        'additional_contacts' => [
            ['name' => 'Ravi', 'role' => 'Purchase Manager', 'phone' => '9847000001', 'email' => 'ravi@example.com'],
            ['name' => 'Anu', 'phone' => '9847000002'],
        ],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $customer = Customer::query()->withoutGlobalScopes()->where('name', 'Main Party')->sole();
    expect($customer->additionalContacts()->orderBy('id')->pluck('phone', 'name')->all())
        ->toBe(['Ravi' => '9847000001', 'Anu' => '9847000002']);

    $this->get(route('customers.show', $customer))
        ->assertInertia(fn ($page) => $page->has('customer.additional_contacts', 2)->where('customer.additional_contacts.0.role', 'Purchase Manager'));
    $this->get(route('customers.edit', $customer))
        ->assertInertia(fn ($page) => $page->has('customer.additional_contacts', 2));

    $this->put(route('customers.update', $customer), [
        ...mandatoryPartyDetails(),
        'name' => 'Main Party',
        'additional_contacts' => [['name' => 'Meera', 'phone' => '9847000003']],
    ])->assertSessionHasNoErrors();
    expect($customer->additionalContacts()->pluck('name')->all())->toBe(['Meera']);

    $this->put(route('customers.update', $customer), [
        ...mandatoryPartyDetails(),
        'name' => 'Main Party',
        'additional_contacts' => [['phone' => '9847000004']],
    ])->assertSessionHasErrors('additional_contacts.0.name');

    $this->delete(route('customers.destroy', $customer))->assertRedirect();
    $this->assertDatabaseEmpty('contact_people');
});

test('a customer records and shows who created it, and the list can be filtered by them', function () {
    $branch = Branch::factory()->create();
    [$anju, $binu] = User::factory()->count(2)->create(['branch_id' => $branch->id])->each->assignRole('Sales Executive')->all();

    // "created_by" sent by the browser is ignored: it is always the signed-in user.
    $this->actingAs($anju)
        ->post(route('customers.store'), [...mandatoryPartyDetails(), 'name' => 'From Form', 'created_by' => $binu->id])
        ->assertSessionHasNoErrors();
    $this->actingAs($binu)
        ->postJson(route('customers.quick-store'), [...mandatoryPartyDetails(), 'name' => 'From Popup'])
        ->assertCreated();
    Customer::factory()->create(['branch_id' => $branch->id, 'name' => 'Old Customer']);

    $creators = fn (array $query = []) => collect($this->get(route('customers.index', $query))->inertiaProps('customers.data'))
        ->mapWithKeys(fn ($customer) => [$customer['name'] => $customer['creator']['name'] ?? null])->all();

    expect($creators())->toBe(['From Form' => $anju->name, 'From Popup' => $binu->name, 'Old Customer' => null])
        ->and($creators(['created_by' => $anju->id]))->toBe(['From Form' => $anju->name]);

    // Someone else editing it does not change who created it.
    $customer = Customer::query()->where('name', 'From Form')->sole();
    $this->patch(route('customers.update', $customer), [...mandatoryPartyDetails(), 'name' => 'From Form'])->assertSessionHasNoErrors();
    $this->get(route('customers.show', $customer))
        ->assertInertia(fn ($page) => $page->where('customer.creator.name', $anju->name));
});
