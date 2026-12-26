<?php

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Builder;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Country;
use App\Models\Customer;
use App\Models\District;
use App\Models\Enquiry;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Reminder;
use App\Models\Route;
use App\Models\State;
use App\Models\StickyNote;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VisitReport;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Role;

/**
 * Lists what does not fit on the screen: content that makes the page itself slide sideways,
 * content cut off at the edge, fields too narrow to read and a header that outgrows its bar.
 * Wide tables may scroll inside their own box.
 */
const MOBILE_LAYOUT_PROBLEMS = <<<'JS'
(() => {
    const problems = [];
    const name = (el) => `${el.tagName.toLowerCase()}[${el.dataset.slot ?? ''}] "${(el.getAttribute('aria-label') || el.name || el.id || el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 40)}"`;
    const width = document.documentElement.clientWidth;
    const main = document.querySelector('header')?.nextElementSibling;

    if (document.documentElement.scrollWidth > width + 1) problems.push(`page is ${document.documentElement.scrollWidth}px wide`);
    if (main && main.scrollWidth > main.clientWidth + 1) problems.push(`content is ${main.scrollWidth}px wide in ${main.clientWidth}px`);

    const scrollsInItsOwnBox = (el) => {
        for (let parent = el.parentElement; parent && parent !== main; parent = parent.parentElement) {
            if (['auto', 'scroll'].includes(getComputedStyle(parent).overflowX) && parent.getBoundingClientRect().right <= width + 1) return true;
        }
        return false;
    };

    const holdsContent = (el) => el.matches('input, select, textarea, button, a') || [...el.childNodes].some((node) => node.nodeType === 3 && node.textContent.trim());

    for (const el of document.querySelectorAll('body *')) {
        const box = el.getBoundingClientRect();
        if (!box.width || !box.height || el.closest('svg, .sr-only, [aria-hidden="true"], [data-slot="sidebar"]')) continue;
        if (getComputedStyle(el).visibility === 'hidden') continue;
        if ((box.right > width + 1 || box.left < -1) && holdsContent(el) && !scrollsInItsOwnBox(el)) problems.push(`off screen: ${name(el)} ends at ${Math.round(box.right)}px`);
        if (el.matches('input:not([type=checkbox], [type=radio], [type=hidden], [type=file], [type=color], [data-test=global-search-input]), textarea') && box.width > 4 && box.width < 70) problems.push(`narrow: ${name(el)} is ${Math.round(box.width)}px`);
    }

    const header = document.querySelector('header');
    for (const el of header?.querySelectorAll('*') ?? []) {
        const box = el.getBoundingClientRect();
        if (box.height && box.bottom > header.getBoundingClientRect().bottom + 1) { problems.push(`taller than the header: ${name(el)}`); break; }
    }

    for (const el of header?.querySelectorAll('button, a, input') ?? []) {
        const box = el.getBoundingClientRect();
        const top = box.width && document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2);
        if (top && header.contains(top) && !el.contains(top) && !top.contains(el)) problems.push(`covered in the header: ${name(el)}`);
    }

    return [...new Set(problems)].slice(0, 12);
})()
JS;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $long = 'Malabar Heights Residency and Commercial Complex Phase Two';
    $branch = Branch::factory()->create(['name' => 'Kaptech Engineering Calicut']);
    $user = User::factory()->create(['branch_id' => $branch->id, 'name' => 'Muhammed Abdurahiman Kunhi']);
    $user->assignRole('Super Admin');
    $country = Country::factory()->create(['name' => 'India', 'code' => 'IN']);
    $state = State::factory()->create(['country_id' => $country->id, 'name' => 'Kerala']);
    $district = District::factory()->create(['state_id' => $state->id, 'name' => 'Thiruvananthapuram']);
    $location = Location::factory()->create(['district_id' => $district->id, 'name' => 'Kazhakkoottam']);
    $place = ['branch_id' => $branch->id, 'state_id' => $state->id, 'district_id' => $district->id, 'location_id' => $location->id];
    $party = [...$place, 'phone' => '+91 98470 00000', 'email' => 'purchase.department@malabar-heights-residency.example.com', 'address' => "{$long}, Mavoor Road, Kozhikode", 'assigned_to' => $user->id];

    Route::factory()->create();
    Brand::factory()->create();
    $contactType = ContactType::factory()->create();
    $supplier = Supplier::factory()->create(['name' => $long]);
    $customer = Customer::factory()->create([...$party, 'name' => $long]);
    $contact = Contact::factory()->create([...$party, 'name' => $long, 'contact_type_id' => $contactType->id]);
    $builder = Builder::factory()->create([...$party, 'name' => $long]);
    $project = Project::factory()->create([...$place, 'name' => $long, 'builder_id' => $builder->id, 'assignee_id' => $user->id, 'project_category_id' => ProjectCategory::factory()]);
    $category = ProductCategory::factory()->create();
    $product = Product::factory()->create(['name' => 'AAGAM FRP MHC 450x450 20 T RAL7035 Light grey Air and Watertight', 'product_category_id' => $category->id, 'created_by' => $user->id]);
    ProductBranchPrice::factory()->create(['product_id' => $product->id, 'branch_id' => $branch->id, 'mrp' => 684200, 'cost' => 512000]);

    $amounts = ['subtotal' => 12345678.5, 'tax_amount' => 2222222.13, 'total' => 14567900.63, 'created_by' => $user->id];
    $item = ['product_id' => $product->id, 'description' => $product->name, 'quantity' => 1250, 'unit_price' => 6842];
    $quotation = Quotation::factory()->create([...$amounts, 'branch_id' => $branch->id, 'customer_id' => $customer->id, 'contact_id' => $contact->id, 'project_id' => $project->id]);
    QuotationItem::factory()->create([...$item, 'quotation_id' => $quotation->id]);
    $sale = Order::factory()->create([...$amounts, 'branch_id' => $branch->id, 'customer_id' => $customer->id]);
    $purchase = Order::factory()->create([...$amounts, 'branch_id' => $branch->id, 'type' => 'purchase', 'number' => 'PO-000001', 'customer_id' => null, 'supplier_id' => $supplier->id]);
    OrderItem::factory()->create([...$item, 'order_id' => $sale->id]);
    OrderItem::factory()->create([...$item, 'order_id' => $purchase->id]);
    $enquiry = Enquiry::factory()->create(['branch_id' => $branch->id, 'contact_id' => $contact->id]);
    $visit = VisitReport::factory()->create(['branch_id' => $branch->id, 'user_id' => $user->id]);
    Reminder::factory()->create(['user_id' => $user->id, 'remindable_id' => $contact->id]);
    StickyNote::factory()->create(['user_id' => $user->id]);

    $this->records = [
        '{branch}' => $branch->id, '{user}' => $user->id, '{role}' => Role::query()->where('name', 'Manager')->value('id'),
        '{country}' => $country->id, '{state}' => $state->id, '{district}' => $district->id, '{location}' => $location->id,
        '{customer}' => $customer->id, '{contact}' => $contact->id, '{builder}' => $builder->id, '{project}' => $project->id,
        '{category}' => $category->id, '{product}' => $product->id, '{quotation}' => $quotation->id, '{sale}' => $sale->id,
        '{purchase}' => $purchase->id, '{enquiry}' => $enquiry->id, '{visit}' => $visit->id,
    ];
    $this->actingAs($user);
});

test('every page fits on a phone and a tablet', function (array $paths) {
    $problems = [];

    foreach ($paths as $path) {
        $page = visit(strtr($path, $this->records))->on()->mobile()->assertNoJavaScriptErrors();

        foreach ([375, 360, 768] as $width) {
            $page->resize($width, 812)->wait(0.3);
            $found = $page->script(MOBILE_LAYOUT_PROBLEMS);

            if ($found !== []) {
                $problems["{$path} at {$width}px"] = $found;
            }
        }
    }

    expect($problems)->toBe([]);
})->with([
    'overview' => [['/dashboard', '/analytics', '/analytics/contacts', '/analytics/projects', '/analytics/quotations', '/analytics/visit-reports', '/reports', '/reminders', '/sticky-notes', '/settings/profile']],
    'parties' => [['/customers', '/customers/create', '/customers/{customer}', '/customers/{customer}/edit', '/contacts', '/contacts/create', '/contacts/{contact}', '/contacts/{contact}/edit', '/builders', '/builders/create', '/builders/{builder}', '/builders/{builder}/edit', '/suppliers']],
    'projects and visits' => [['/projects', '/projects/create', '/projects/{project}', '/projects/{project}/edit', '/visit-reports', '/visit-reports/create', '/visit-reports/{visit}', '/visit-reports/{visit}/edit', '/enquiries', '/enquiries/create', '/enquiries/kanban', '/tasks', '/enquiries/{enquiry}', '/enquiries/{enquiry}/edit']],
    'sales documents' => [['/quotations', '/quotations/create', '/quotations/{quotation}', '/quotations/{quotation}/edit', '/sales-orders', '/sales-orders/create', '/sales-orders/{sale}', '/sales-orders/{sale}/edit', '/purchase-orders', '/purchase-orders/create', '/purchase-orders/{purchase}', '/purchase-orders/{purchase}/edit']],
    'products' => [['/products', '/products/create', '/products/{product}', '/products/{product}/edit', '/products/price-list', '/product-categories', '/product-categories/{category}', '/brands', '/contact-types', '/project-categories', '/routes']],
    'administration' => [['/branches', '/branches/create', '/branches/{branch}/edit', '/users', '/users/create', '/users/{user}/edit', '/roles', '/roles/create', '/roles/{role}/edit', '/countries', '/countries/create', '/countries/{country}/edit', '/countries/{country}/states', '/countries/{country}/states/create', '/countries/{country}/states/{state}/edit', '/states/{state}/districts', '/states/{state}/districts/create', '/states/{state}/districts/{district}/edit', '/districts/{district}/locations', '/districts/{district}/locations/create', '/districts/{district}/locations/{location}/edit']],
]);

test('the sign-in pages fit on a phone', function () {
    auth()->logout();

    foreach (['/login', '/forgot-password'] as $path) {
        $page = visit($path)->on()->mobile()->assertNoJavaScriptErrors();
        expect($page->script(MOBILE_LAYOUT_PROBLEMS))->toBe([]);
    }
});
