<?php

namespace App\Models\Scopes;

use App\Models\Product;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The catalogue is common to every company, but a company can be limited to
 * the products of chosen brands. It binds every role, Super Admins included.
 *
 * @implements Scope<Model>
 */
class CatalogueScope implements Scope
{
    /**
     * @param  string|null  $brandColumn  The column holding the brand: "brand_id" on products, "id" on brands, null on categories.
     */
    public function __construct(private ?string $brandColumn) {}

    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::check() || ($brandIds = CompanyContext::visibleBrandIds()) === null) {
            return;
        }

        if ($this->brandColumn !== null) {
            $builder->whereIn($model->qualifyColumn($this->brandColumn), $brandIds);

            return;
        }

        // A category shows when it holds a visible product, or nothing yet.
        $products = (new Product)->getTable();
        $inCategory = fn () => DB::table($products)->whereColumn("{$products}.product_category_id", $model->qualifyColumn('id'));

        $builder->where(fn (Builder $query) => $query
            ->whereExists($inCategory()->whereIn("{$products}.brand_id", $brandIds))
            ->orWhereNotExists($inCategory()));
    }
}
