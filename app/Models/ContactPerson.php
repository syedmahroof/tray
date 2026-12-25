<?php

namespace App\Models;

use Database\Factories\ContactPersonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * An additional person to reach at a contact, customer or supplier, beside
 * its own phone and email.
 *
 * @property int $id
 * @property string $contactable_type
 * @property int $contactable_id
 * @property string $name
 * @property string|null $role
 * @property string|null $phone
 * @property string|null $email
 */
#[Fillable(['name', 'role', 'phone', 'email'])]
class ContactPerson extends Model
{
    /** @use HasFactory<ContactPersonFactory> */
    use HasFactory;

    /**
     * @return MorphTo<Model, $this>
     */
    public function contactable(): MorphTo
    {
        return $this->morphTo();
    }
}
