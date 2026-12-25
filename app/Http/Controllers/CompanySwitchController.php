<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanySwitchController extends Controller
{
    /**
     * Show one company's records, or every company the user has access to.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_id' => ['nullable', 'integer', Rule::in(CompanyContext::options($request->user())->pluck('id')->all())],
            'next' => ['nullable', 'string', 'max:2000'],
        ]);

        CompanyContext::select($request->filled('company_id') ? $request->integer('company_id') : null);

        return redirect()->to($this->destination($validated['next'] ?? null));
    }

    /**
     * Stay on the page being viewed when it is a list. A single record may
     * belong to the other company, so those go back to the dashboard.
     */
    private function destination(?string $next): string
    {
        // Only ever a page of this site, never another address.
        if ($next !== null && preg_match('#^/(?![/\\\\])#', $next) === 1 && ! str_contains($next, "\n")) {
            return url($next);
        }

        $path = (string) parse_url(url()->previous(), PHP_URL_PATH);

        return $path === '' || $path === '/' || preg_match('#/(\d+|create|edit)(/|$)#', $path) === 1
            ? route('dashboard')
            : url($path);
    }
}
