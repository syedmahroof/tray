<?php

namespace App\Rules;

use App\Models\Scopes\BranchScope;
use App\Models\Scopes\BrandScope;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * The chosen record exists in the company being worked in. Which branch or
 * brand it has does not matter here, only that it is not another company's.
 */
class InCompany implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     */
    public function __construct(private string $model) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $query = $this->model::query()->withoutGlobalScopes([BranchScope::class, BrandScope::class]);

        if ($this->model === User::class) {
            $query = User::query()->inView();
        }

        if (! is_scalar($value) || ! $query->whereKey($value)->exists()) {
            $fail('validation.exists')->translate();
        }
    }
}
