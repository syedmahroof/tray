<?php

namespace App\Http\Requests\Concerns;

use App\Models\ProductBranchPrice;
use Illuminate\Validation\Rule;

/**
 * For customers, contacts, builders and projects: the customer type (SR, PR or
 * CR) their new quotations are priced at.
 */
trait ValidatesRateTier
{
    /**
     * The customer type select cannot carry an empty value, so "Not set" is
     * submitted as "none" and stored as null.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('rate_tier') === 'none') {
            $this->merge(['rate_tier' => null]);
        }
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function rateTierRules(): array
    {
        return [
            'rate_tier' => ['nullable', Rule::in(array_keys(ProductBranchPrice::RATE_TIERS))],
        ];
    }
}
