<?php

namespace App\Http\Requests;

use App\Models\Builder;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Rules\InCompany;
use App\Support\BranchAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQuotationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required_without_all:contact_id,project_id,enquiry_id,builder_id', 'nullable', new InCompany(Customer::class)],
            'contact_id' => ['nullable', new InCompany(Contact::class)],
            'project_id' => ['nullable', new InCompany(Project::class)],
            'enquiry_id' => ['nullable', new InCompany(Enquiry::class)],
            'builder_id' => ['nullable', new InCompany(Builder::class)],
            'gstin' => ['nullable', 'string', 'max:20'],
            'supply_type' => ['required', Rule::in(Quotation::SUPPLY_TYPES)],
            'rate_tier' => ['nullable', Rule::in(array_keys(ProductBranchPrice::RATE_TIERS))],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'status' => ['required', Rule::in(Quotation::STATUSES)],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'agent_commission' => ['nullable', 'numeric', 'min:0'],
            'freight' => ['nullable', 'numeric', 'min:0'],
            'freight_tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'site_address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'details' => ['nullable', 'string', 'max:2000'],
            'branch_id' => [
                Rule::requiredIf(BranchAccess::canChooseBranch()), 'nullable',
                Rule::in(BranchAccess::options()->modelKeys()),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', new InCompany(Product::class)],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.hsn_code' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.rate_tier' => ['nullable', Rule::in(array_keys(QuotationItem::rateTiers()))],
            'items.*.price_basis' => ['nullable', Rule::in(array_keys(ProductBranchPrice::RATE_BASES))],
            'items.*.list_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.price_percent' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required_without_all' => __('Link at least one customer, contact, project, builder, or enquiry.'),
        ];
    }
}
