<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesAdditionalContacts;
use App\Http\Requests\Concerns\ValidatesCompany;
use App\Models\Supplier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveSupplierRequest extends FormRequest
{
    use ValidatesAdditionalContacts;
    use ValidatesCompany;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $supplier = $this->route('supplier');

        return [
            ...$this->companyRules(),
            'name' => [
                'required', 'string', 'max:255',
                $this->uniqueInCompany('suppliers', 'name')->ignore($supplier instanceof Supplier ? $supplier->id : null),
            ],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            ...$this->additionalContactRules(),
        ];
    }
}
