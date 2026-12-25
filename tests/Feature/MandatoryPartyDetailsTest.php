<?php

use App\Models\Branch;
use App\Models\Builder;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Customer;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->admin->assignRole('Admin');
});

dataset('parties', [
    'customer' => ['customers', Customer::class, []],
    'contact' => ['contacts', Contact::class, []],
    'builder' => ['builders', Builder::class, ['contact_person', 'email']],
]);

test('the create form requires every mandatory detail', function (string $resource, string $model, array $extra) {
    $this->actingAs($this->admin)
        ->post(route("{$resource}.store"), [])
        ->assertInvalid(['name', 'phone', 'address', 'state_id', 'district_id', 'location_id', 'assigned_to', 'branch_id', ...$extra])
        ->assertValid(array_diff(['email', 'gst_number', 'route_id'], $extra));

    expect($model::query()->count())->toBe(0);
})->with('parties');

test('a record is created once every mandatory detail is given', function (string $resource, string $model) {
    $this->actingAs($this->admin)
        ->post(route("{$resource}.store"), [
            ...mandatoryPartyDetails(),
            'name' => 'Acme',
            'branch_id' => $this->branch->id,
            'contact_type_id' => ContactType::factory()->create()->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($model::query()->where('name', 'Acme')->exists())->toBeTrue();
})->with('parties');

test('the edit form requires the same details, so older records are completed when edited', function (string $resource, string $model, array $extra) {
    $record = $model::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Original']);
    $changes = [
        'name' => 'Renamed',
        'branch_id' => $this->branch->id,
        'contact_type_id' => ContactType::factory()->create()->id,
    ];

    $this->actingAs($this->admin)
        ->put(route("{$resource}.update", $record), $changes)
        ->assertInvalid(['phone', 'address', 'state_id', 'district_id', 'location_id', 'assigned_to', ...$extra]);
    expect($record->refresh()->name)->toBe('Original');

    $this->put(route("{$resource}.update", $record), [...mandatoryPartyDetails(), ...$changes])
        ->assertSessionHasNoErrors();
    expect($record->refresh()->name)->toBe('Renamed');
})->with('parties');

test('the quick-add pop-ups require the same details as the full form', function (string $url, array $required) {
    $this->actingAs($this->admin)
        ->postJson(route($url), [
            'name' => 'Walk-in',
            'status' => 'planning',
            'branch_id' => $this->branch->id,
            'contact_type_id' => ContactType::factory()->create()->id,
            'project_category_id' => ProjectCategory::factory()->create()->id,
        ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['address', 'state_id', 'district_id', 'location_id', ...$required]);
})->with([
    'customer' => ['customers.quick-store', ['phone', 'assigned_to']],
    'contact' => ['contacts.store', ['phone', 'assigned_to']],
    'builder' => ['builders.store', ['contact_person', 'phone', 'email', 'assigned_to']],
    'project' => ['projects.store', ['owner_name', 'owner_phone', 'expected_maturity', 'assignee_id']],
]);

test('the project create form requires every mandatory detail', function () {
    $this->actingAs($this->admin)
        ->post(route('projects.store'), [])
        ->assertInvalid([
            'name', 'project_category_id', 'assignee_id', 'status', 'expected_maturity', 'owner_name', 'owner_phone',
            'address', 'state_id', 'district_id', 'location_id', 'branch_id',
        ])
        ->assertValid(['builder_id', 'preferred_material', 'owner_email', 'gst_number', 'pincode', 'route_id']);

    expect(Project::query()->count())->toBe(0);
});

test('the project edit form requires the same details', function () {
    $project = Project::factory()->create(['branch_id' => $this->branch->id]);
    $changes = [
        'name' => 'Skyline',
        'status' => 'planning',
        'branch_id' => $this->branch->id,
        'project_category_id' => ProjectCategory::factory()->create()->id,
    ];

    $this->actingAs($this->admin)
        ->put(route('projects.update', $project), $changes)
        ->assertInvalid(['assignee_id', 'expected_maturity', 'owner_name', 'owner_phone', 'address', 'state_id', 'district_id', 'location_id']);

    $this->put(route('projects.update', $project), [...mandatoryProjectDetails(), ...$changes])
        ->assertSessionHasNoErrors();
    expect($project->refresh()->name)->toBe('Skyline');
});
