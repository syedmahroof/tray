<?php

namespace App\Http\Requests;

use App\Models\StickyNote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStickyNoteRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:2000'],
            'color' => ['required', Rule::in(StickyNote::COLORS)],
        ];
    }
}
