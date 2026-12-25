<?php

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

test('the upgrade separates long last and leaves build tech and the products as they were', function () {
    $this->seed(RolePermissionSeeder::class);

    // Everything starts out in one company, as it did before.
    $calicut = Branch::factory()->create(['name' => 'Calicut', 'code' => 'BT CLT']);
    $longLast = Branch::factory()->create(['name' => 'LONG LAST', 'code' => 'LONG LAST']);
    $brand = Brand::factory()->create(['name' => 'LONGLAST MHC']);
    $product = Product::factory()->create(['brand_id' => $brand->id, 'code' => 'LLMHC1']);
    $usedBrand = Brand::factory()->create();
    $used = Product::factory()->create(['brand_id' => $usedBrand->id]);
    $other = Product::factory()->create(['code' => 'AGM1']);
    $price = ProductBranchPrice::factory()->create(['product_id' => $product->id, 'branch_id' => $calicut->id]);

    $longLastAdmin = User::factory()->create(['branch_id' => $longLast->id]);
    $longLastAdmin->assignRole('Super Admin');
    $longLastAdmin->branches()->attach($longLast);
    $longLastAdmin->brands()->attach($brand);
    $owner = User::factory()->create(['branch_id' => $calicut->id]);
    $owner->branches()->attach([$calicut->id, $longLast->id]);
    $manager = User::factory()->create(['branch_id' => $calicut->id]);
    DB::table('company_user')->delete();

    $customer = Customer::factory()->create(['branch_id' => $calicut->id, 'name' => 'Shared Customer', 'assigned_to' => $manager->id]);
    $customer->additionalContacts()->create(['name' => 'Site engineer']);
    $contact = Contact::factory()->create(['branch_id' => $longLast->id, 'name' => 'Shared Contact']);
    $longLastQuotation = Quotation::factory()->create(['branch_id' => $longLast->id, 'customer_id' => $customer->id]);
    $calicutQuotation = Quotation::factory()->create(['branch_id' => $calicut->id, 'contact_id' => $contact->id]);
    $longLastLine = QuotationItem::factory()->create(['quotation_id' => $longLastQuotation->id, 'product_id' => $product->id]);
    QuotationItem::factory()->create(['quotation_id' => $longLastQuotation->id, 'product_id' => $used->id]);
    $calicutLine = QuotationItem::factory()->create(['quotation_id' => $calicutQuotation->id, 'product_id' => $product->id]);

    (require database_path('migrations/2026_12_25_100001_split_records_between_companies.php'))->up();

    $company = Company::query()->where('name', 'Long Last')->sole();

    expect($longLast->fresh()->company_id)->toBe($company->id)
        ->and($longLastAdmin->companies()->pluck('name')->all())->toBe(['Long Last'])
        ->and($owner->companies()->count())->toBe(2)
        ->and($manager->companies()->pluck('name')->all())->toBe(['Build Tech']);

    // Products stay common. Long Last sees its own brand and what it has used.
    expect($company->sees_all_products)->toBeFalse()
        ->and($company->brands()->pluck('brands.id')->all())->toEqualCanonicalizing([$brand->id, $usedBrand->id])
        ->and(Company::query()->where('name', 'Build Tech')->sole()->sees_all_products)->toBeTrue()
        ->and(Product::query()->count())->toBe(3)
        ->and($longLastLine->fresh()->product_id)->toBe($product->id)
        ->and($calicutLine->fresh()->product_id)->toBe($product->id)
        ->and($price->fresh()->product_id)->toBe($product->id)
        ->and($longLastAdmin->brands()->pluck('brands.id')->all())->toBe([$brand->id]);

    // A party the other company used is copied, so no quotation loses its name.
    $customerCopy = $longLastQuotation->fresh()->customer;
    expect($customerCopy->id)->not->toBe($customer->id)
        ->and($customerCopy)->name->toBe('Shared Customer')->branch_id->toBe($longLast->id)->assigned_to->toBeNull()
        ->and($customerCopy->additionalContacts->pluck('name')->all())->toBe(['Site engineer'])
        ->and($customer->fresh()->branch_id)->toBe($calicut->id)
        ->and($calicutQuotation->fresh()->contact)->name->toBe('Shared Contact')->branch_id->toBe($calicut->id);
});
