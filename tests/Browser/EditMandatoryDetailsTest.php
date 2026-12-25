<?php

use App\Models\Branch;
use App\Models\Country;
use App\Models\Customer;
use App\Models\District;
use App\Models\Location;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('an older customer is saved once its missing details are filled in', function () {
    $this->seed(RolePermissionSeeder::class);
    $branch = Branch::factory()->create();
    $manager = User::factory()->create(['branch_id' => $branch->id]);
    $manager->assignRole('Manager');
    $country = Country::factory()->create(['name' => 'India', 'code' => 'IN']);
    $state = State::factory()->create(['country_id' => $country->id, 'name' => 'Kerala']);
    $district = District::factory()->create(['state_id' => $state->id, 'name' => 'Ernakulam']);
    $location = Location::factory()->create(['district_id' => $district->id, 'name' => 'Kakkanad']);
    $customer = Customer::factory()->create([
        'branch_id' => $branch->id, 'name' => 'Old Party', 'phone' => '9847000000', 'address' => 'MG Road', 'assigned_to' => $manager->id,
        'state_id' => null, 'district_id' => null, 'location_id' => null,
    ]);
    $this->actingAs($manager);

    $page = visit("/customers/{$customer->id}/edit");
    $page->fill('#name', 'Renamed Party')->click('button[type="submit"]')->wait(1);
    $page->assertSee('The state id field is required.')->assertSee('The location id field is required.');

    $page->click('Select a state')->wait(0.5)->click('Kerala')->wait(0.5);
    $page->click('Select a district')->wait(0.5)->click('Ernakulam')->wait(0.5);
    $page->click('Select a location')->wait(0.5)->click('Kakkanad')->wait(0.5);
    $page->click('button[type="submit"]')->wait(1);

    $page->assertPathIs("/customers/{$customer->id}")->assertNoJavaScriptErrors();
    expect($customer->refresh())->name->toBe('Renamed Party')->location_id->toBe($location->id);
});
