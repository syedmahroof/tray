<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCompanyRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sees_all_products' => ['required', 'boolean'],
            'brands' => [Rule::requiredIf(! $this->boolean('sees_all_products')), 'array'],
            'brands.*' => ['integer', Rule::exists('brands', 'id')],
            'users' => ['sometimes', 'array', $this->keepsOwnAccess(...)],
            'users.*' => ['integer', Rule::exists('users', 'id')],
        ];
    }

    /**
     * Whoever saves this page would lose it by leaving themselves out.
     */
    private function keepsOwnAccess(string $attribute, mixed $value, Closure $fail): void
    {
        if (! in_array($this->user()?->id, array_map('intval', array_filter((array) $value, 'is_numeric')), true)) {
            $fail(__('You cannot remove your own access.'));
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brands.required' => __('Choose at least one brand, or show all products.'),
        ];
    }
}
