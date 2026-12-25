<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\RequiresDetailsOnCreate;
use App\Models\Project;
use App\Support\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProjectRequest extends FormRequest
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
            'builder_id' => ['nullable', Rule::exists('builders', 'id')],
            'project_category_id' => ['required', Rule::exists('project_categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'address' => [$this->requiredOnCreate(), 'string', 'max:1000'],
            'country_id' => ['nullable', Rule::exists('countries', 'id')],
            'state_id' => [$this->requiredOnCreate(), Rule::exists('states', 'id')],
            'district_id' => [$this->requiredOnCreate(), Rule::exists('districts', 'id')],
            'location_id' => [$this->requiredOnCreate(), Rule::exists('locations', 'id')->when(
                $this->filled('district_id'),
                fn ($rule) => $rule->where('district_id', $this->input('district_id')),
            )],
            'route_id' => ['nullable', Rule::exists('routes', 'id')],
            'status' => ['required', Rule::in(Project::STATUSES)],
            'description' => ['nullable', 'string'],
            'branch_id' => [
                Rule::requiredIf(BranchAccess::canChooseBranch()), 'nullable',
                Rule::in(BranchAccess::canChooseBranch() ? BranchAccess::options()->modelKeys() : [$this->user()?->branch_id]),
            ],
            'owner_name' => [$this->requiredOnCreate(), 'string', 'max:255'],
            'owner_phone' => [$this->requiredOnCreate(), 'string', 'max:255'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'pincode' => ['nullable', 'string', 'max:255'],
            'expected_maturity' => [$this->requiredOnCreate(), 'date'],
            'preferred_material' => ['nullable', 'string', 'max:255'],
            'assignee_id' => [$this->requiredOnCreate(), Rule::exists('users', 'id')],
            'contacts' => ['nullable', 'array'],
            'contacts.*' => ['required', Rule::exists('contacts', 'id')],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['required', Rule::exists('products', 'id')],
            'project_contacts' => ['nullable', 'array'],
            'project_contacts.*.name' => ['required', 'string', 'max:255'],
            'project_contacts.*.role' => ['nullable', 'string', 'max:255'],
            'project_contacts.*.phone' => ['nullable', 'string', 'max:255'],
            'project_contacts.*.email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
