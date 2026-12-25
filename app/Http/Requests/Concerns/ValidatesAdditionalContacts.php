<?php

namespace App\Http\Requests\Concerns;

trait ValidatesAdditionalContacts
{
    /**
     * The rules for the additional contacts submitted with a record.
     *
     * @return array<string, list<string>>
     */
    protected function additionalContactRules(): array
    {
        return [
            'additional_contacts' => ['nullable', 'array'],
            'additional_contacts.*.name' => ['required', 'string', 'max:255'],
            'additional_contacts.*.role' => ['nullable', 'string', 'max:255'],
            'additional_contacts.*.phone' => ['nullable', 'string', 'max:30'],
            'additional_contacts.*.email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * The validated additional contacts, empty when none were submitted.
     *
     * @return list<array{name: string, role?: string|null, phone?: string|null, email?: string|null}>
     */
    public function additionalContacts(): array
    {
        return array_values($this->validated('additional_contacts') ?? []);
    }
}
