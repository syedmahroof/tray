<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCompany;
use App\Models\Customer;
use App\Models\User;
use App\Rules\InCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveTaskRequest extends FormRequest
{
    use ValidatesCompany;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->companyRules(),
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'customer_id' => ['nullable', new InCompany(Customer::class)],
            'assigned_to' => ['nullable', new InCompany(User::class)],
            'due_date' => ['nullable', 'date'],
        ];
    }
}
