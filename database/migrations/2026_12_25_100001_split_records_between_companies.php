<?php

use App\Models\Builder;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Project;
use App\Models\Supplier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    private int $longLastId;

    /** @var list<int> */
    private array $longLastBranchIds = [];

    /**
     * Copies already made, keyed by "table:id:owner".
     *
     * @var array<string, int>
     */
    private array $copies = [];

    /**
     * Give Long Last its branch, users and brands, and its own copy of any
     * customer, contact, builder, project or supplier it shares with Build
     * Tech today. Nothing is taken away from Build Tech.
     */
    public function up(): void
    {
        $this->longLastId = (int) DB::table('companies')->where('name', 'Long Last')->value('id');
        $this->longLastBranchIds = DB::table('branches')->get(['id', 'name', 'code'])
            ->filter(fn (object $branch): bool => $this->isLongLast($branch->name) || $this->isLongLast($branch->code))
            ->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        DB::transaction(function (): void {
            DB::table('branches')->whereIn('id', $this->longLastBranchIds)->update(['company_id' => $this->longLastId]);

            $this->assignUsers();

            if ($this->longLastBranchIds === []) {
                return;
            }

            $this->chooseBrands();
            $this->copySuppliers();
            $this->copySharedParties();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Companies hold their own copies of records and cannot be merged back. Restore a backup instead.');
    }

    private function isLongLast(?string $name): bool
    {
        return str_contains(preg_replace('/[^a-z]/', '', Str::lower((string) $name)), 'longlast');
    }

    /**
     * Users may open the companies their branches belong to. Administrators
     * without any branch saw everything, and still do.
     */
    private function assignUsers(): void
    {
        $companyOfBranch = DB::table('branches')->pluck('company_id', 'id');
        $companyIds = DB::table('companies')->orderBy('id')->pluck('id');
        $adminIds = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->whereIn('roles.name', ['Super Admin', 'Admin'])
            ->pluck('model_id');

        foreach (DB::table('users')->get(['id', 'branch_id']) as $user) {
            $branchIds = DB::table('branch_user')->where('user_id', $user->id)->pluck('branch_id');

            if ($branchIds->isEmpty() && $user->branch_id !== null) {
                $branchIds = collect([$user->branch_id]);
            }

            $granted = $branchIds->map(fn ($id) => $companyOfBranch[$id])->unique();

            if ($granted->isEmpty() && $adminIds->contains($user->id)) {
                $granted = $companyIds;
            }

            foreach ($granted as $companyId) {
                DB::table('company_user')->insertOrIgnore([
                    'company_id' => $companyId, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Products stay common. Long Last sees its own brand, and any other brand
     * it has already quoted, ordered or priced.
     */
    private function chooseBrands(): void
    {
        $productIds = $this->longLastLines('quotation_items', 'quotations', 'quotation_id')->pluck('product_id')
            ->merge($this->longLastLines('order_items', 'orders', 'order_id')->pluck('product_id'))
            ->merge($this->longLastLines('product_project', 'projects', 'project_id')->pluck('product_id'))
            ->merge(DB::table('enquiries')->whereIn('branch_id', $this->longLastBranchIds)->pluck('product_id'))
            ->merge(DB::table('product_branch_prices')->whereIn('branch_id', $this->longLastBranchIds)->pluck('product_id'))
            ->filter()->unique();

        $brandIds = DB::table('brands')->get(['id', 'name'])
            ->filter(fn (object $brand): bool => $this->isLongLast($brand->name))->pluck('id')
            ->merge(DB::table('products')->whereIn('id', $productIds)->whereNotNull('brand_id')->pluck('brand_id'))
            ->unique();

        foreach ($brandIds as $brandId) {
            DB::table('brand_company')->insertOrIgnore([
                'brand_id' => $brandId, 'company_id' => $this->longLastId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function copySuppliers(): void
    {
        $supplierIds = DB::table('orders')->whereIn('branch_id', $this->longLastBranchIds)->whereNotNull('supplier_id')->distinct()->pluck('supplier_id');

        foreach ($supplierIds as $supplierId) {
            $copyId = $this->insertCopy(DB::table('suppliers')->find($supplierId), 'suppliers', ['company_id' => $this->longLastId]);
            $this->copyContactPeople(Supplier::class, $supplierId, $copyId);
            DB::table('orders')->whereIn('branch_id', $this->longLastBranchIds)->where('supplier_id', $supplierId)->update(['supplier_id' => $copyId]);
        }
    }

    /**
     * Where one company's record names the other company's customer, contact,
     * builder or project, give it a copy in its own branch so it keeps its name.
     */
    private function copySharedParties(): void
    {
        // Projects first: a project copied below brings its own builder along.
        $references = [
            ['projects', 'builder_id', 'builders', Builder::class],
            ['enquiries', 'customer_id', 'customers', Customer::class],
            ['enquiries', 'contact_id', 'contacts', Contact::class],
            ['enquiries', 'project_id', 'projects', Project::class],
            ['quotations', 'customer_id', 'customers', Customer::class],
            ['quotations', 'contact_id', 'contacts', Contact::class],
            ['quotations', 'builder_id', 'builders', Builder::class],
            ['quotations', 'project_id', 'projects', Project::class],
            ['quotations', 'enquiry_id', 'enquiries', Enquiry::class],
            ['orders', 'customer_id', 'customers', Customer::class],
        ];

        foreach ($references as [$table, $column, $partyTable, $partyClass]) {
            $rows = $this->crossing(
                DB::table($table)->join("{$partyTable} as party", 'party.id', '=', "{$table}.{$column}")
                    ->join('branches as own', 'own.id', '=', "{$table}.branch_id"),
            )->get(["{$table}.id", "{$table}.branch_id", "{$table}.{$column} as party_id"]);

            foreach ($rows as $row) {
                DB::table($table)->where('id', $row->id)->update([
                    $column => $this->copyParty($partyTable, $partyClass, $row->party_id, $row->branch_id),
                ]);
            }
        }

        $pivots = [
            ['contact_project', 'projects', 'project_id', 'contacts', 'contact_id', Contact::class],
            ['visit_report_builder', 'visit_reports', 'visit_report_id', 'builders', 'builder_id', Builder::class],
            ['visit_report_contact', 'visit_reports', 'visit_report_id', 'contacts', 'contact_id', Contact::class],
            ['visit_report_customer', 'visit_reports', 'visit_report_id', 'customers', 'customer_id', Customer::class],
            ['visit_report_project', 'visit_reports', 'visit_report_id', 'projects', 'project_id', Project::class],
        ];

        foreach ($pivots as [$pivot, $owner, $ownerKey, $partyTable, $partyKey, $partyClass]) {
            $rows = $this->crossing(
                DB::table($pivot)->join("{$owner} as owner", 'owner.id', '=', "{$pivot}.{$ownerKey}")
                    ->join("{$partyTable} as party", 'party.id', '=', "{$pivot}.{$partyKey}")
                    ->join('branches as own', 'own.id', '=', 'owner.branch_id'),
            )->get(["{$pivot}.{$ownerKey} as owner_id", 'owner.branch_id', "{$pivot}.{$partyKey} as party_id"]);

            foreach ($rows as $row) {
                DB::table($pivot)->where($ownerKey, $row->owner_id)->where($partyKey, $row->party_id)->update([
                    $partyKey => $this->copyParty($partyTable, $partyClass, $row->party_id, $row->branch_id),
                ]);
            }
        }
    }

    /**
     * Only the rows whose own branch and party belong to different companies.
     */
    private function crossing(Illuminate\Database\Query\Builder $query): Illuminate\Database\Query\Builder
    {
        return $query->join('branches as theirs', 'theirs.id', '=', 'party.branch_id')
            ->whereColumn('own.company_id', '!=', 'theirs.company_id');
    }

    private function copyParty(string $table, string $class, int $id, int $branchId): int
    {
        // One copy per company is enough, whichever of its branches needs it.
        $companyId = (int) DB::table('branches')->where('id', $branchId)->value('company_id');

        if (isset($this->copies["{$table}:{$id}:{$companyId}"])) {
            return $this->copies["{$table}:{$id}:{$companyId}"];
        }

        $row = DB::table($table)->find($id);
        $changes = ['branch_id' => $branchId];

        // The person it was assigned to works for the other company.
        foreach (['assigned_to', 'assignee_id'] as $column) {
            if (property_exists($row, $column)) {
                $hasAccess = DB::table('company_user')->where('user_id', $row->{$column})->where('company_id', $companyId)->exists();
                $changes[$column] = $hasAccess ? $row->{$column} : null;
            }
        }

        // What the copy points at has to be in the same company too.
        foreach (['builder_id' => ['builders', Builder::class], 'customer_id' => ['customers', Customer::class], 'contact_id' => ['contacts', Contact::class], 'project_id' => ['projects', Project::class]] as $column => [$relatedTable, $relatedClass]) {
            if (! empty($row->{$column})) {
                $changes[$column] = $this->copyParty($relatedTable, $relatedClass, $row->{$column}, $branchId);
            }
        }

        $copyId = $this->insertCopy($row, $table, $changes);
        $this->copyContactPeople($class, $id, $copyId);

        return $this->copies["{$table}:{$id}:{$companyId}"] = $copyId;
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function insertCopy(object $row, string $table, array $changes): int
    {
        return DB::table($table)->insertGetId([...collect((array) $row)->except('id')->all(), ...$changes]);
    }

    private function copyContactPeople(string $class, int $id, int $copyId): void
    {
        foreach (DB::table('contact_people')->where('contactable_type', $class)->where('contactable_id', $id)->get() as $person) {
            $this->insertCopy($person, 'contact_people', ['contactable_id' => $copyId]);
        }
    }

    private function longLastLines(string $lines, string $parent, string $key): Illuminate\Database\Query\Builder
    {
        return DB::table($lines)->whereIn($key, DB::table($parent)->whereIn('branch_id', $this->longLastBranchIds)->select('id'));
    }
};
