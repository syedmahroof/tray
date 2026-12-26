<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAdditionalContacts;
use App\Http\Requests\Concerns\ValidatesRateTier;
use App\Models\User;
use App\Rules\InCompany;
use App\Support\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveContactRequest extends FormRequest
{
    use ValidatesAdditionalContacts;
    use ValidatesRateTier;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_type_id' => ['required', Rule::exists('contact_types', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            ...$this->rateTierRules(),
            'address' => ['required', 'string', 'max:1000'],
            'country_id' => ['nullable', Rule::exists('countries', 'id')],
            'state_id' => ['required', Rule::exists('states', 'id')],
            'district_id' => ['required', Rule::exists('districts', 'id')],
            'location_id' => ['required', Rule::exists('locations', 'id')->when(
                $this->filled('district_id'),
                fn ($rule) => $rule->where('district_id', $this->input('district_id')),
            )],
            'route_id' => ['nullable', Rule::exists('routes', 'id')],
            'assigned_to' => ['required', new InCompany(User::class)],
            'branch_id' => [
                Rule::requiredIf(BranchAccess::canChooseBranch()), 'nullable',
                Rule::in(BranchAccess::canChooseBranch() ? BranchAccess::options()->modelKeys() : [BranchAccess::defaultBranchId()]),
            ],
            ...$this->additionalContactRules(),
        ];
    }
}
