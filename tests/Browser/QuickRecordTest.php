<?php

use App\Models\Branch;
use App\Models\Builder;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Country;
use App\Models\Customer;
use App\Models\District;
use App\Models\Location;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $branch = Branch::factory()->create(['name' => 'Head Office']);
    $this->manager = User::factory()->create(['branch_id' => $branch->id, 'name' => 'Asha Menon']);
    $this->manager->assignRole('Manager');
    $country = Country::factory()->create(['name' => 'India', 'code' => 'IN']);
    $state = State::factory()->create(['country_id' => $country->id, 'name' => 'Kerala']);
    $district = District::factory()->create(['state_id' => $state->id, 'name' => 'Ernakulam']);
    $this->location = Location::factory()->create(['district_id' => $district->id, 'name' => 'Kakkanad']);
    ContactType::factory()->create(['name' => 'Lead']);
    ProjectCategory::factory()->create(['name' => 'Residential']);
    $this->actingAs($this->manager);
});

/**
 * Pick the state, district and location every record needs.
 */
function pickPlace(mixed $page): void
{
    $page->click('Select a state')->wait(0.5)->click('Kerala')->wait(0.5);
    $page->click('Select a district')->wait(0.5)->click('Ernakulam')->wait(0.5);
    $page->click('Select a location')->wait(0.5)->click('Kakkanad')->wait(0.5);
}

test('a party added from a quotation uses its full form', function (string $kind, string $picker, string $model, string $contacts) {
    $page = visit('/quotations/create');
    $page->click("text={$picker}")->wait(0.5)->click("Add a new {$kind}")->wait(0.5);
    $page->fill('#quick-name', 'Walk-in Party');
    $page->fill('#quick-phone', '9847000000');
    $page->fill('#quick-email', 'party@example.com');
    $page->fill('#quick-address', 'MG Road, Kochi');

    if ($kind === 'builder') {
        $page->fill('#quick-contact_person', 'Ravi Kumar');
    }

    if ($kind === 'contact') {
        $page->select('contact_type_id', 'Lead');
    }

    $page->click("@add-{$contacts}")->wait(0.3)->fill("#{$contacts}-name-0", 'Site Coordinator');

    // Nothing is saved until the place is picked too.
    $page->click('@create-quick-record')->wait(1);
    $page->assertSee('The state id field is required.');
    expect($model::query()->count())->toBe(0);

    pickPlace($page);
    $page->screenshot(filename: "quick-{$kind}");
    $page->click('@create-quick-record')->wait(1);

    $record = $model::query()->sole();
    expect($record)
        ->name->toBe('Walk-in Party')
        ->email->toBe('party@example.com')
        ->location_id->toBe($this->location->id)
        ->assigned_to->toBe($this->manager->id);
    expect($kind === 'builder' ? $record->builderContacts()->count() : $record->additionalContacts()->count())->toBe(1);

    if ($kind === 'builder') {
        expect($record->is_active)->toBeTrue();
    }

    $page->assertDontSee('Fields marked * are needed')->assertSee('Walk-in Party')->assertNoJavaScriptErrors();
})->with([
    'customer' => ['customer', 'Select a customer (optional)', Customer::class, 'additional_contacts'],
    'contact' => ['contact', 'Select a contact (optional)', Contact::class, 'additional_contacts'],
    'builder' => ['builder', 'Link a builder (optional)', Builder::class, 'builder_contacts'],
]);

test('a project added from a quotation uses its full form', function () {
    $page = visit('/quotations/create');
    $page->click('text=Select a project (optional)')->wait(0.5)->click('Add a new project')->wait(0.5);
    $page->fill('#quick-name', 'Skyline Residency');
    $page->click('Select a category')->wait(0.5)->click('Residential')->wait(0.5);
    $page->click('Select an assignee...')->wait(0.5)->click('[role="option"]:has-text("Asha Menon")')->wait(0.5);
    $page->fill('#quick-expected_maturity', '2027-06-30');
    $page->fill('#quick-owner_name', 'Ravi Kumar');
    $page->fill('#quick-owner_phone', '9847000000');
    $page->fill('#quick-address', 'MG Road, Kochi');
    pickPlace($page);
    $page->screenshot(filename: 'quick-project');
    $page->click('@create-quick-record')->wait(1);

    expect(Project::query()->sole())
        ->name->toBe('Skyline Residency')
        ->status->toBe('planning')
        ->location_id->toBe($this->location->id)
        ->assignee_id->toBe($this->manager->id);
    $page->assertSee('Skyline Residency')
        ->assertValue('#site_address', 'MG Road, Kochi')
        ->assertNoJavaScriptErrors();
});
