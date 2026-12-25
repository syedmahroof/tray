<?php

use App\Models\Branch;
use App\Models\Builder;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use App\Models\VisitReport;
use Database\Seeders\RolePermissionSeeder;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->kochi = Branch::factory()->create(['name' => 'Kochi']);
    $this->calicut = Branch::factory()->create(['name' => 'Calicut']);
    $this->thrissur = Branch::factory()->create(['name' => 'Thrissur']);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('Super Admin');
});

dataset('branch listings', [
    'builders' => ['builders.index', 'builders', Builder::class, []],
    'projects' => ['projects.index', 'projects', Project::class, []],
    'contacts' => ['contacts.index', 'contacts', Contact::class, []],
    'customers' => ['customers.index', 'customers', Customer::class, []],
    'enquiries' => ['enquiries.index', 'enquiries', Enquiry::class, []],
    'visit reports' => ['visit-reports.index', 'visitReports', VisitReport::class, []],
    'quotations' => ['quotations.index', 'quotations', Quotation::class, []],
    'sales orders' => ['sales-orders.index', 'orders', Order::class, ['type' => 'sale']],
    'purchase orders' => ['purchase-orders.index', 'orders', Order::class, ['type' => 'purchase']],
]);

test('a super admin can filter by any branch', function (string $route, string $prop, string $model, array $attributes) {
    $match = $model::factory()->create([...$attributes, 'branch_id' => $this->kochi->id]);
    $model::factory()->create([...$attributes, 'branch_id' => $this->calicut->id]);

    $this->actingAs($this->superAdmin)
        ->get(route($route))
        ->assertInertia(fn ($page) => $page
            ->has("{$prop}.data", 2)
            ->where('branches', fn ($branches) => $branches->pluck('id')
                ->intersect([$this->kochi->id, $this->calicut->id, $this->thrissur->id])->count() === 3));

    $this->get(route($route, ['branch_id' => $this->kochi->id]))
        ->assertInertia(fn ($page) => $page
            ->has("{$prop}.data", 1)
            ->where("{$prop}.data.0.id", $match->id)
            ->where('filters.branch_id', (string) $this->kochi->id));
})->with('branch listings');

test('other users are offered only their assigned branches and cannot reach the rest', function (string $route, string $prop, string $model, array $attributes) {
    $manager = User::factory()->create(['branch_id' => $this->kochi->id]);
    $manager->assignRole('Manager');
    $manager->branches()->sync([$this->kochi->id, $this->calicut->id]);

    $model::factory()->create([...$attributes, 'branch_id' => $this->kochi->id]);
    $match = $model::factory()->create([...$attributes, 'branch_id' => $this->calicut->id]);
    $model::factory()->create([...$attributes, 'branch_id' => $this->thrissur->id]);

    $this->actingAs($manager)
        ->get(route($route, ['branch_id' => $this->calicut->id]))
        ->assertInertia(fn ($page) => $page
            ->where('branches', fn ($branches) => $branches->pluck('name')->all() === ['Calicut', 'Kochi'])
            ->has("{$prop}.data", 1)
            ->where("{$prop}.data.0.id", $match->id));

    $this->get(route($route, ['branch_id' => $this->thrissur->id]))
        ->assertInertia(fn ($page) => $page->has("{$prop}.data", 0));
})->with('branch listings');

test('exports follow the branch filter', function (string $route, string $file, string $model) {
    Excel::fake();
    $model::factory()->create(['branch_id' => $this->kochi->id]);
    $model::factory()->create(['branch_id' => $this->calicut->id]);

    $this->actingAs($this->superAdmin)
        ->get(route($route, ['branch_id' => $this->kochi->id]))
        ->assertSuccessful();

    Excel::assertDownloaded($file, fn ($export) => count($export->array()) === 1);
})->with([
    ['builders.export', 'builders.xlsx', Builder::class],
    ['projects.export', 'projects.xlsx', Project::class],
    ['contacts.export', 'contacts.xlsx', Contact::class],
    ['visit-reports.export', 'visit-reports.xlsx', VisitReport::class],
    ['quotations.export', 'quotations.xlsx', Quotation::class],
]);

test('builder and customer counts cover only the records the user may see', function (string $route, string $model) {
    $manager = User::factory()->create(['branch_id' => $this->kochi->id]);
    $manager->assignRole('Manager');

    $model::factory()->create(['branch_id' => $this->kochi->id, 'assigned_to' => $manager->id]);
    $model::factory()->create(['branch_id' => $this->kochi->id, 'assigned_to' => null, 'created_at' => now()->subMonths(2)]);
    $model::factory()->create(['branch_id' => $this->calicut->id, 'assigned_to' => null]);

    $this->actingAs($manager)
        ->get(route($route))
        ->assertInertia(fn ($page) => $page
            ->where('stats', ['total' => 2, 'assigned' => 1, 'unassigned' => 1, 'newThisMonth' => 1]));

    $this->actingAs($this->superAdmin)
        ->get(route($route))
        ->assertInertia(fn ($page) => $page
            ->where('stats', ['total' => 3, 'assigned' => 1, 'unassigned' => 2, 'newThisMonth' => 2]));
})->with([
    'builders' => ['builders.index', Builder::class],
    'customers' => ['customers.index', Customer::class],
]);
