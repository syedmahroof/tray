<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesRateTier;
use App\Models\Builder;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Project;
use App\Models\User;
use App\Rules\InCompany;
use App\Support\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProjectRequest extends FormRequest
{
    use ValidatesRateTier;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'builder_id' => ['nullable', new InCompany(Builder::class)],
            'project_category_id' => ['required', Rule::exists('project_categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'country_id' => ['nullable', Rule::exists('countries', 'id')],
            'state_id' => ['required', Rule::exists('states', 'id')],
            'district_id' => ['required', Rule::exists('districts', 'id')],
            'location_id' => ['required', Rule::exists('locations', 'id')->when(
                $this->filled('district_id'),
                fn ($rule) => $rule->where('district_id', $this->input('district_id')),
            )],
            'route_id' => ['nullable', Rule::exists('routes', 'id')],
            'status' => ['required', Rule::in(Project::STATUSES)],
            'description' => ['nullable', 'string'],
            'branch_id' => [
                Rule::requiredIf(BranchAccess::canChooseBranch()), 'nullable',
                Rule::in(BranchAccess::canChooseBranch() ? BranchAccess::options()->modelKeys() : [BranchAccess::defaultBranchId()]),
            ],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_phone' => ['required', 'string', 'max:255'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            ...$this->rateTierRules(),
            'pincode' => ['nullable', 'string', 'max:255'],
            'expected_maturity' => ['required', 'date'],
            'preferred_material' => ['nullable', 'string', 'max:255'],
            'assignee_id' => ['required', new InCompany(User::class)],
            'contacts' => ['nullable', 'array'],
            'contacts.*' => ['required', new InCompany(Contact::class)],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['required', new InCompany(Product::class)],
            'project_contacts' => ['nullable', 'array'],
            'project_contacts.*.name' => ['required', 'string', 'max:255'],
            'project_contacts.*.role' => ['nullable', 'string', 'max:255'],
            'project_contacts.*.phone' => ['nullable', 'string', 'max:255'],
            'project_contacts.*.email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
