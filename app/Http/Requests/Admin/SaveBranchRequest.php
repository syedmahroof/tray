<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesCompany;
use App\Models\Branch;
use App\Models\Brand;
use App\Rules\InCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class SaveBranchRequest extends FormRequest
{
    use ValidatesCompany;

    /**
     * A blank next number leaves the branch's series where it is.
     */
    protected function prepareForValidation(): void
    {
        foreach (['quotation_next_number', 'purchase_order_next_number'] as $field) {
            if (trim((string) $this->input($field)) === '') {
                $this->request->remove($field);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $branch = $this->route('branch');

        return [
            ...$this->companyRules(),
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('branches', 'code')->ignore($branch instanceof Branch ? $branch->id : null),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', File::image()->max(2 * 1024)],
            'remove_logo' => ['nullable', 'boolean'],
            'letterhead' => ['nullable', File::image()->max(2 * 1024)],
            'remove_letterhead' => ['nullable', 'boolean'],
            'quotation_background' => ['nullable', File::image()->max(5 * 1024)],
            'remove_quotation_background' => ['nullable', 'boolean'],
            'purchase_order_background' => ['nullable', File::image()->max(5 * 1024)],
            'remove_purchase_order_background' => ['nullable', 'boolean'],
            'phone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_branch' => ['nullable', 'string', 'max:255'],
            'bank_ifsc' => ['nullable', 'string', 'max:20'],
            'purchase_order_terms' => ['nullable', 'string', 'max:5000'],
            'quotation_terms' => ['nullable', 'string', 'max:5000'],
            'quotation_details' => ['nullable', 'string', 'max:2000'],
            'quotation_prefix' => ['nullable', 'string', 'max:50'],
            'quotation_next_number' => ['sometimes', 'integer', 'min:1', 'max:99999999'],
            'purchase_order_prefix' => ['nullable', 'string', 'max:50'],
            'purchase_order_next_number' => ['sometimes', 'integer', 'min:1', 'max:99999999'],
            'brands' => ['nullable', 'array'],
            'brands.*' => [new InCompany(Brand::class)],
        ];
    }
}
