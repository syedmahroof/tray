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
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->branch = Branch::factory()->create();
    $this->manager = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->manager->assignRole('Manager');
    $this->actingAs($this->manager);
});

/**
 * What each kind's form insists on, besides the customer type.
 *
 * @return array<string, mixed>
 */
function detailsFor(string $kind): array
{
    return match ($kind) {
        'projects' => [...mandatoryProjectDetails(), 'project_category_id' => ProjectCategory::factory()->create()->id, 'status' => 'planning'],
        'contacts' => [...mandatoryPartyDetails(), 'contact_type_id' => ContactType::factory()->create()->id],
        default => mandatoryPartyDetails(),
    };
}

dataset('kinds', [
    'customers' => ['customers', Customer::class],
    'contacts' => ['contacts', Contact::class],
    'builders' => ['builders', Builder::class],
    'projects' => ['projects', Project::class],
]);

test('a record keeps a customer type, which can be cleared', function (string $kind, string $model) {
    $details = [...detailsFor($kind), 'name' => 'Typed'];

    $this->post(route("{$kind}.store"), [...$details, 'rate_tier' => 'PR'])->assertSessionHasNoErrors();
    $record = $model::query()->where('name', 'Typed')->sole();
    expect($record->rate_tier)->toBe('PR');

    // "Not set" is submitted as "none" because a select cannot be empty.
    $this->patch(route("{$kind}.update", $record), [...$details, 'rate_tier' => 'none'])->assertSessionHasNoErrors();
    expect($record->refresh()->rate_tier)->toBeNull();

    $this->patch(route("{$kind}.update", $record), [...$details, 'rate_tier' => 'XX'])->assertSessionHasErrors('rate_tier');
})->with('kinds');

test('a list can be narrowed to one customer type', function (string $kind, string $model) {
    $typed = $model::factory()->create(['branch_id' => $this->branch->id, 'rate_tier' => 'CR']);
    $model::factory()->create(['branch_id' => $this->branch->id, 'rate_tier' => 'SR']);
    $model::factory()->create(['branch_id' => $this->branch->id]);

    $this->get(route("{$kind}.index", ['rate_tier' => 'CR']))->assertInertia(fn ($page) => $page
        ->has("{$kind}.data", 1)
        ->where("{$kind}.data.0.id", $typed->id)
        ->where("{$kind}.data.0.rate_tier", 'CR')
        ->where('filters.rate_tier', 'CR'));
})->with('kinds');

test('the quotation form knows everyone\'s customer type and offers SR last', function () {
    $typed = ['branch_id' => $this->branch->id, 'rate_tier' => 'PR'];
    Customer::factory()->create($typed);
    Contact::factory()->create($typed);
    Builder::factory()->create($typed);
    Project::factory()->create([...$typed, 'builder_id' => null]);

    $this->get(route('quotations.create'))->assertInertia(fn ($page) => $page
        ->where('customers.0.rate_tier', 'PR')
        ->where('contacts.0.rate_tier', 'PR')
        ->where('builders.0.rate_tier', 'PR')
        ->where('projects.0.rate_tier', 'PR')
        ->where('rateTiers', fn ($tiers) => $tiers->keys()->all() === ['CR', 'PR', 'SR']));
});

test('a contact created from the quotation form comes back with its customer type', function () {
    $this->postJson(route('contacts.store'), [...detailsFor('contacts'), 'name' => 'Quick', 'rate_tier' => 'SR'])
        ->assertCreated()->assertJsonPath('rate_tier', 'SR');
});

test('the api saves the customer type', function () {
    Sanctum::actingAs($this->manager);

    $this->postJson('/api/builders', ['name' => 'Api Builder', 'rate_tier' => 'CR'])->assertCreated()->assertJsonPath('rate_tier', 'CR');
    $this->postJson('/api/builders', ['name' => 'Api Builder', 'rate_tier' => 'XX'])->assertUnprocessable();
});
