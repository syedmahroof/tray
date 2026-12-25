<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('the order item fields stay wide enough to read on a phone', function (string $route) {
    $this->seed(RolePermissionSeeder::class);
    $manager = User::factory()->create(['branch_id' => Branch::factory()]);
    $manager->assignRole('Manager');
    $this->actingAs($manager);

    $page = visit(route($route))->on()->mobile()->assertNoJavaScriptErrors();
    $page->fill('[aria-label="Quantity"]', '1250')->assertValue('[aria-label="Quantity"]', '1250');

    foreach (['Quantity', 'Unit price', 'GST percentage'] as $field) {
        $width = $page->script("document.querySelector('[aria-label=\"{$field}\"]').getBoundingClientRect().width");
        expect($width)->toBeGreaterThanOrEqual(75);
    }

    $page->script("document.querySelector('[data-slot=\"table-container\"]').scrollLeft = 400");
    $page->wait(0.3);
    $page->screenshotElement('[data-slot="table-container"]', str_replace('.', '-', $route).'-mobile');
})->with(['purchase-orders.create', 'sales-orders.create']);
