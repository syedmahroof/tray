<?php

namespace App\Models;

use App\Models\Scopes\CatalogueScope;
use App\Support\CompanyContext;
use App\Support\StoredImage;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property string $name
 * @property string|null $logo_path
 * @property-read string|null $logo_url
 * @property bool $is_active
 */
#[Fillable(['name', 'logo_path', 'is_active'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $appends = ['logo_url'];

    /**
     * Boot the model: only list the brands the company in view may see. A
     * company limited to chosen brands also gets the ones it adds itself.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new CatalogueScope('id'));

        static::created(function (Brand $brand): void {
            if (Auth::check() && CompanyContext::visibleBrandIds() !== null) {
                $brand->companies()->attach(CompanyContext::activeIds());
                CompanyContext::forgetBrands();
            }
        });
    }

    /**
     * The companies this brand was chosen for. Companies that see every
     * product are not listed.
     *
     * @return BelongsToMany<Company, $this>
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * The public URL of the brand logo. Read from the raw attributes so
     * queries that select only a few columns still serialise.
     *
     * @return Attribute<string|null, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => StoredImage::url($this->attributes['logo_path'] ?? null));
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
