<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\InCompany;
use Illuminate\Foundation\Http\FormRequest;

class DashboardFilterRequest extends FormRequest
{
    public function canFilter(): bool
    {
        return $this->user()->hasAnyRole(['Super Admin', 'Admin']);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        if (! $this->canFilter()) {
            return [];
        }

        return [
            'user_id' => ['nullable', 'integer', new InCompany(User::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
        ];
    }
}
