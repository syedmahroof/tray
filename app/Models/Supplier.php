<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasAdditionalContacts;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A company the business buys from, shared by its company's branches.
 *
 * @property int $id
 * @property string $name
 * @property string|null $contact_person
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $gst_number
 * @property string|null $address
 * @property bool $is_active
 * @property-read Collection<int, ContactPerson> $additionalContacts
 */
#[Fillable(['company_id', 'name', 'contact_person', 'phone', 'email', 'gst_number', 'address', 'is_active'])]
class Supplier extends Model
{
    use BelongsToCompany;
    use HasAdditionalContacts;

    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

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
     * @return HasMany<Order, $this>
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(Order::class)->where('type', 'purchase');
    }
}
