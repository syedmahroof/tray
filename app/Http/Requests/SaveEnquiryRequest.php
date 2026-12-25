<?php

namespace App\Http\Requests;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\Project;
use App\Models\User;
use App\Rules\InCompany;
use App\Support\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEnquiryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required_without:contact_id', 'nullable', new InCompany(Customer::class)],
            'contact_id' => ['required_without:customer_id', 'nullable', new InCompany(Contact::class)],
            'project_id' => ['nullable', new InCompany(Project::class)],
            'product_id' => ['nullable', new InCompany(Product::class)],
            'assigned_to' => ['nullable', new InCompany(User::class)],
            'status' => ['required', Rule::in(Enquiry::STATUSES)],
            'source' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string'],
            'branch_id' => [
                Rule::requiredIf(BranchAccess::canChooseBranch()), 'nullable',
                Rule::in(BranchAccess::options()->modelKeys()),
            ],
        ];
    }
}
