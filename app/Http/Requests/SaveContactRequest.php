<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RequiresDetailsOnCreate;
use App\Http\Requests\Concerns\ValidatesAdditionalContacts;
use App\Support\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveContactRequest extends FormRequest
{
    use RequiresDetailsOnCreate, ValidatesAdditionalContacts;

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
            'phone' => [$this->requiredOnCreate(), 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'address' => [$this->requiredOnCreate(), 'string', 'max:1000'],
            'country_id' => ['nullable', Rule::exists('countries', 'id')],
            'state_id' => [$this->requiredOnCreate(), Rule::exists('states', 'id')],
            'district_id' => [$this->requiredOnCreate(), Rule::exists('districts', 'id')],
            'location_id' => [$this->requiredOnCreate(), Rule::exists('locations', 'id')->when(
                $this->filled('district_id'),
                fn ($rule) => $rule->where('district_id', $this->input('district_id')),
            )],
            'route_id' => ['nullable', Rule::exists('routes', 'id')],
            'assigned_to' => [$this->requiredOnCreate(), Rule::exists('users', 'id')],
            'branch_id' => [
                Rule::requiredIf(BranchAccess::canChooseBranch()), 'nullable',
                Rule::in(BranchAccess::canChooseBranch() ? BranchAccess::options()->modelKeys() : [$this->user()?->branch_id]),
            ],
            ...$this->additionalContactRules(),
        ];
    }
}
