<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\Builder;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Project;
use App\Models\Scopes\BranchScope;
use App\Models\User;
use App\Support\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ResolveCompany
{
    /**
     * The create pages whose choices come from one company's records.
     *
     * @var list<string>
     */
    private const array CREATE_ROUTES = [
        'branches.create', 'builders.create', 'contacts.create', 'customers.create', 'enquiries.create',
        'projects.create', 'purchase-orders.create', 'quotations.create', 'sales-orders.create',
        'visit-reports.create',
    ];

    /**
     * The records a create page can be opened from, which decide its company.
     *
     * @var array<string, class-string<Customer|Contact|Builder|Project|Enquiry>>
     */
    private const array PREFILLS = [
        'customer_id' => Customer::class,
        'contact_id' => Contact::class,
        'builder_id' => Builder::class,
        'project_id' => Project::class,
        'enquiry_id' => Enquiry::class,
    ];

    /**
     * Keep a request, and whatever it saves, within one company.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $company = CompanyContext::forHost();

        if ($company !== null && ! CompanyContext::accessible($user)->contains('id', $company->id)) {
            return $this->refuse($request, $company);
        }

        if (count(CompanyContext::activeIds()) > 1) {
            if (! $request->isMethodSafe()) {
                CompanyContext::focus($this->companyBeingSaved($request));
            } elseif ($request->hasSession()) {
                return $this->openForm($request, $next);
            }
        }

        return $next($request);
    }

    /**
     * Someone from another company has no business at this company's address.
     */
    private function refuse(Request $request, Company $company): Response
    {
        $message = __('Your account does not have access to :company.', ['company' => $company->name]);

        if (! $request->hasSession() || $request->routeIs('logout')) {
            abort(403, $message);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    /**
     * A form can only offer one company's customers, products and so on, so
     * opening one while viewing every company settles on that company first.
     */
    private function openForm(Request $request, Closure $next): Response
    {
        $isCreate = $request->routeIs(...self::CREATE_ROUTES);
        $companyId = match (true) {
            $isCreate => $this->companyOfPrefill($request),
            $request->routeIs('*.edit') => $this->companyOfRoute($request),
            default => null,
        };

        if ($companyId !== null) {
            CompanyContext::select($companyId);

            return $next($request);
        }

        if ($isCreate) {
            return Inertia::render('companies/Choose', ['next' => $request->getRequestUri()])->toResponse($request);
        }

        return $next($request);
    }

    private function companyBeingSaved(Request $request): ?int
    {
        return $this->companyOfRoute($request)
            ?? ($request->filled('branch_id')
                ? Branch::query()->whereKey($request->integer('branch_id'))->value('company_id')
                : ($request->integer('company_id') ?: null));
    }

    /**
     * The company of the record in the address, such as /customers/5/edit.
     */
    private function companyOfRoute(Request $request): ?int
    {
        foreach ($request->route()?->parameters() ?? [] as $record) {
            if (is_object($record) && method_exists($record, 'owningCompanyId')) {
                return $record->owningCompanyId();
            }
        }

        return null;
    }

    private function companyOfPrefill(Request $request): ?int
    {
        foreach (self::PREFILLS as $field => $model) {
            $record = $request->integer($field)
                ? $model::query()->withoutGlobalScope(BranchScope::class)->find($request->integer($field))
                : null;

            if ($record !== null) {
                return $record->owningCompanyId();
            }
        }

        return null;
    }
}
