<?php

namespace App\Http\Requests\Concerns;

use App\Support\CompanyContext;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * For records that belong to a company directly. The company only has to be
 * chosen while more than one is in view.
 */
trait ValidatesCompany
{
    /**
     * @return array<string, array<mixed>>
     */
    protected function companyRules(): array
    {
        return [
            'company_id' => [
                Rule::excludeIf(CompanyContext::currentId() !== null),
                'required',
                Rule::in(CompanyContext::activeIds()),
            ],
        ];
    }

    /**
     * Names and codes only have to be unique within the company.
     */
    protected function uniqueInCompany(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('company_id', CompanyContext::currentId());
    }
}
