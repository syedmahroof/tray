<?php

namespace App\Http\Requests\Concerns;

trait RequiresDetailsOnCreate
{
    /**
     * The presence rule for details that are mandatory on the full create form.
     *
     * The quick-add dialogs (JSON) do not offer all of these fields, and older
     * records may lack them, so neither quick adds nor updates require them.
     */
    protected function requiredOnCreate(): string
    {
        return $this->isMethod('POST') && ! $this->expectsJson() ? 'required' : 'nullable';
    }
}
