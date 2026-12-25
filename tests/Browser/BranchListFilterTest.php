<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('a list can be narrowed by branch and cleared again', function () {
    $this->seed(RolePermissionSeeder::class);
    $kochi = Branch::factory()->create(['name' => 'Kochi Office']);
    $calicut = Branch::factory()->create(['name' => 'Calicut Office']);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    Customer::factory()->create(['branch_id' => $kochi->id, 'name' => 'Kochi Buyer']);
    Customer::factory()->create(['branch_id' => $calicut->id, 'name' => 'Calicut Buyer']);
    $this->actingAs($admin);

    visit('/builders')->assertSee('Total Builders')->assertSee('All branches')->assertNoJavaScriptErrors()
        ->screenshot(filename: 'builders-stats');

    $page = visit('/customers');
    $page->assertSee('Total Customers')->assertSee('Kochi Buyer')->assertSee('Calicut Buyer');

    $page->click('[data-test="branch-filter"] button')->wait(0.5)->click('Kochi Office')->wait(1);
    $page->assertSee('Kochi Buyer')->assertDontSee('Calicut Buyer');

    $page->click('Clear')->wait(1);
    $page->assertSee('Calicut Buyer')->assertNoJavaScriptErrors();
});
