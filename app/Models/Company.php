<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A subsidiary. Its branches, suppliers and every record raised by
 * its branches are kept apart from the other companies'.
 * Products are common; each company sees all of them or only chosen brands.
 *
 * @property int $id
 * @property string $name
 * @property string|null $domain
 * @property bool $sees_all_products
 */
#[Fillable(['name', 'domain', 'sees_all_products'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sees_all_products' => 'boolean',
        ];
    }

    /**
     * The brands whose products the company may see, unless it sees them all.
     *
     * @return BelongsToMany<Brand, $this>
     */
    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class)->withTimestamps();
    }

    /**
     * The users who may open this company.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
