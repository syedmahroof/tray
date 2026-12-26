<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCompany;
use App\Models\User;
use App\Rules\InCompany;
use App\Support\TaskLinks;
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
            ...$this->linkRules(),
            'assigned_to' => ['nullable', new InCompany(User::class)],
            'due_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function linkRules(): array
    {
        $rules = [];

        foreach (TaskLinks::KINDS as $kind => ['model' => $model]) {
            $rules["{$kind}_id"] = ['nullable', new InCompany($model)];
        }

        return $rules;
    }
}
