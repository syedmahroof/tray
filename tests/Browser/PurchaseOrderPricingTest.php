<?php

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('switching the purchase price basis loads the corresponding branch rate', function () {
    $this->seed(RolePermissionSeeder::class);
    $branch = Branch::factory()->create();
    $manager = User::factory()->create(['branch_id' => $branch->id]);
    $manager->assignRole('Manager');
    $product = Product::factory()->create(['name' => 'Pricing Test Valve', 'created_by' => $manager->id]);
    ProductBranchPrice::factory()->create([
        'product_id' => $product->id, 'branch_id' => $branch->id, 'mrp' => 200, 'cost' => 120,
    ]);

    $this->actingAs($manager);
    $page = visit(route('purchase-orders.create'));
    $page->click('Select product')
        ->click('Pricing Test Valve')
        ->assertValue('[aria-label="Unit price"]', '120.00')
        ->click('[aria-label="Price basis"]')
        ->click('[data-test="purchase-basis-mrp"]')
        ->assertValue('[aria-label="Unit price"]', '200.00')
        ->click('[aria-label="Price basis"]')
        ->click('[data-test="purchase-basis-cost"]')
        ->assertValue('[aria-label="Unit price"]', '120.00');
});
