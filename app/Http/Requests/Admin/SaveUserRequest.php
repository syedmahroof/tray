<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends FormRequest
{
    /**
     * Someone who manages a single company can only mean that one.
     */
    protected function prepareForValidation(): void
    {
        $companies = CompanyContext::accessible($this->user());

        if (! $this->has('companies') && $companies->count() === 1) {
            $this->merge(['companies' => $companies->pluck('id')->all()]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user instanceof User ? $user->id : null),
            ],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', Password::default(), 'confirmed'],
            'companies' => ['required', 'array', 'min:1'],
            'companies.*' => ['integer', Rule::in(CompanyContext::accessible($this->user())->pluck('id')->all())],
            'branches' => ['nullable', 'array'],
            'branches.*' => [Rule::exists('branches', 'id')->whereIn('company_id', $this->chosenCompanyIds())],
            'brands' => ['nullable', 'array'],
            'brands.*' => [$this->brandOfChosenCompany()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
        ];
    }

    /**
     * @return list<int>
     */
    private function chosenCompanyIds(): array
    {
        return array_map('intval', array_values(array_filter((array) $this->input('companies'), 'is_numeric')));
    }

    /**
     * Only brands the chosen companies may see can be given.
     */
    private function brandOfChosenCompany(): Exists
    {
        $brandIds = CompanyContext::brandIdsOf($this->chosenCompanyIds());

        return Rule::exists('brands', 'id')->when($brandIds !== null, fn (Exists $rule) => $rule->whereIn('id', $brandIds ?? []));
    }
}
