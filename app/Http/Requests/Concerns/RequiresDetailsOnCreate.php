<?php

namespace App\Http\Requests\Concerns;

trait RequiresDetailsOnCreate
{
    /**
     * The presence rule for details that are mandatory when adding a record,
     * whether from its create page or a quick-add pop-up. Older records may
     * lack them, so updates do not require them.
     */
    protected function requiredOnCreate(): string
    {
        return $this->isMethod('POST') ? 'required' : 'nullable';
    }
}
