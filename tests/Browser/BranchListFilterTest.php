<?php

use App\Models\Branch;
use App\Models\Builder;
use App\Models\Customer;
use App\Models\Project;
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

    visit('/builders')->assertSee('Total Builders')->click('@toggle-filters')->assertSee('All branches')->assertNoJavaScriptErrors()
        ->screenshot(filename: 'builders-stats');

    $page = visit('/customers');
    $page->assertSee('Total Customers')->assertSee('Kochi Buyer')->assertSee('Calicut Buyer');

    $page->click('@toggle-filters')->click('[data-test="branch-filter"] button')->wait(0.5)->click('Kochi Office')->wait(1);
    $page->assertSee('Kochi Buyer')->assertDontSee('Calicut Buyer');

    $page->click('Clear all')->wait(1);
    $page->assertSee('Calicut Buyer')->assertNoJavaScriptErrors();
});

test('the projects filters fold away and show what is switched on', function () {
    $this->seed(RolePermissionSeeder::class);
    $branch = Branch::factory()->create(['name' => 'Kochi Office']);
    $anju = User::factory()->create(['name' => 'Anju', 'branch_id' => $branch->id]);
    $admin = User::factory()->create(['branch_id' => $branch->id]);
    $admin->assignRole('Super Admin');
    // Enough builders that the picker becomes searchable.
    Builder::factory()->count(12)->create(['branch_id' => $branch->id]);
    $skyline = Builder::factory()->create(['branch_id' => $branch->id, 'name' => 'Skyline Homes']);
    $project = fn (string $name, array $with = []) => Project::factory()->create(['branch_id' => $branch->id, 'name' => $name, ...$with]);
    $project('Marine Tower', ['builder_id' => $skyline->id, 'assignee_id' => $anju->id]);
    $project('Hill Villas', ['assignee_id' => $anju->id]);
    $project('Lake Plaza');
    $this->actingAs($admin);

    $page = visit('/projects')->on()->desktop()
        ->assertSee('Lake Plaza')
        ->assertDontSee('Assigned to:')
        ->assertMissing('@filter-panel')
        ->screenshot(filename: 'filters-folded')
        ->click('@toggle-filters')
        ->click('[aria-label="Assigned to"] button')->click('[role="option"]:has-text("Anju")')
        ->assertSeeIn('@active-filter', 'Anju')
        ->assertDontSee('Lake Plaza')
        ->screenshot(filename: 'filters-open')
        ->click('All builders')->fill('[data-slot="command-input"]', 'Skyline')->click('[role="option"]:has-text("Skyline Homes")')
        ->assertDontSee('Hill Villas')
        ->assertSee('Marine Tower')
        ->click('[aria-label="Remove Assigned to filter"]')
        ->assertMissing('@active-filter')
        ->click('@clear-filters')
        ->assertSee('Lake Plaza')
        ->assertNoJavaScriptErrors();

    visit("/projects?assignee_id={$anju->id}")->on()->mobile()
        ->assertSeeIn('@active-filter', 'Anju')
        ->screenshot(filename: 'filters-phone')
        ->click('@toggle-filters')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->screenshot(filename: 'filters-phone-open');
});
