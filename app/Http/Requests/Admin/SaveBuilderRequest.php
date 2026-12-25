<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\RequiresDetailsOnCreate;
use App\Support\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBuilderRequest extends FormRequest
{
    use RequiresDetailsOnCreate;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => [$this->requiredOnCreate(), 'string', 'max:255'],
            'phone' => [$this->requiredOnCreate(), 'string', 'max:30'],
            'email' => [$this->requiredOnCreate(), 'email', 'max:255'],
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
            'builder_contacts' => ['nullable', 'array'],
            'builder_contacts.*.name' => ['required', 'string', 'max:255'],
            'builder_contacts.*.role' => ['nullable', 'string', 'max:255'],
            'builder_contacts.*.phone' => ['nullable', 'string', 'max:30'],
            'builder_contacts.*.email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
