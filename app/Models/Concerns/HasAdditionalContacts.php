<?php

namespace App\Models\Concerns;

use App\Models\ContactPerson;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasAdditionalContacts
{
    /**
     * Boot the trait: remove the record's additional contacts when it is deleted.
     */
    protected static function bootHasAdditionalContacts(): void
    {
        static::deleting(function ($model) {
            $model->additionalContacts()->delete();
        });
    }

    /**
     * The people to reach beside the record's own phone and email.
     *
     * @return MorphMany<ContactPerson, $this>
     */
    public function additionalContacts(): MorphMany
    {
        return $this->morphMany(ContactPerson::class, 'contactable');
    }

    /**
     * Replace the additional contacts with those submitted on the form.
     *
     * @param  list<array{name: string, role?: string|null, phone?: string|null, email?: string|null}>  $contacts
     */
    public function replaceAdditionalContacts(array $contacts): void
    {
        $this->additionalContacts()->delete();
        $this->additionalContacts()->createMany($contacts);
    }
}
