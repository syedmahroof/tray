<?php

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * The details the customer, contact and builder create forms insist on.
 *
 * @return array<string, int|string>
 */
function mandatoryPartyDetails(): array
{
    $location = Location::factory()->create();

    return [
        'contact_person' => 'Ravi Kumar',
        'phone' => '9847000000',
        'email' => 'ravi@example.com',
        'address' => 'MG Road, Kochi',
        'state_id' => $location->district->state_id,
        'district_id' => $location->district_id,
        'location_id' => $location->id,
        'assigned_to' => User::factory()->create()->id,
    ];
}

/**
 * The details the project create form insists on, besides its name, type and status.
 *
 * @return array<string, int|string>
 */
function mandatoryProjectDetails(): array
{
    $location = Location::factory()->create();

    return [
        'owner_name' => 'Ravi Kumar',
        'owner_phone' => '9847000000',
        'address' => 'MG Road, Kochi',
        'expected_maturity' => '2027-06-30',
        'assignee_id' => User::factory()->create()->id,
        'state_id' => $location->district->state_id,
        'district_id' => $location->district_id,
        'location_id' => $location->id,
    ];
}
