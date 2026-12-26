<?php

namespace App\Http\Controllers;

use App\Exports\GenericSheetExport;
use App\Http\Requests\SaveContactRequest;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Country;
use App\Models\Route;
use App\Models\User;
use App\Models\VisitReport;
use App\Support\BranchAccess;
use App\Support\BranchFilter;
use App\Support\RouteLocationFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ContactController extends Controller
{
    /**
     * Display a listing of contacts.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $contactTypeId = $request->input('contact_type_id');
        $assignedTo = $request->input('assigned_to');
        $isSuperAdmin = $request->user()->hasRole('Super Admin');
        $createdBy = $isSuperAdmin ? $request->input('created_by') : null;
        $createdFrom = $request->input('created_from');
        $createdTo = $request->input('created_to');
        $noVisitWithin = $request->input('no_visit_within');

        return Inertia::render('contacts/Index', [
            'contacts' => Contact::query()
                ->with(['contactType', 'assignee', 'creator', 'location:id,name', 'district:id,name'])
                ->pipe(fn ($query) => BranchFilter::apply($query, $request))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->when($contactTypeId, fn ($query) => $query->where('contact_type_id', $contactTypeId))
                ->pipe(fn ($query) => RouteLocationFilter::apply($query, $request))
                ->when($request->input('rate_tier'), fn ($query, $value) => $query->where('rate_tier', $value))
                ->when($assignedTo, fn ($query) => $query->where('assigned_to', $assignedTo))
                ->when($createdBy, fn ($query) => $query->where('created_by', $createdBy))
                ->when($createdFrom, fn ($query) => $query->whereDate('created_at', '>=', $createdFrom))
                ->when($createdTo, fn ($query) => $query->whereDate('created_at', '<=', $createdTo))
                ->when(VisitReport::NO_VISIT_PERIODS[$noVisitWithin] ?? null, function ($query, $days) {
                    $query->whereDoesntHave('visitReports', fn ($sub) => $sub->where('visit_date', '>=', now()->subDays($days)->toDateString()));
                })
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'contactTypes' => ContactType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            ...RouteLocationFilter::options('contacts'),
            'branches' => BranchAccess::options(),
            'filters' => [
                'search' => $search,
                'branch_id' => $request->input('branch_id'),
                'contact_type_id' => $contactTypeId,
                ...RouteLocationFilter::filters($request),
                'rate_tier' => $request->input('rate_tier'),
                'assigned_to' => $assignedTo,
                'created_by' => $createdBy,
                'created_from' => $createdFrom,
                'created_to' => $createdTo,
                'no_visit_within' => $noVisitWithin,
            ],
            'stats' => [
                'total' => Contact::count(),
                'unassigned' => Contact::whereNull('assigned_to')->count(),
                'newThisMonth' => Contact::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
                'typesBreakdown' => Contact::query()
                    ->join('contact_types', 'contacts.contact_type_id', '=', 'contact_types.id')
                    ->selectRaw('contact_types.name as label, count(contacts.id) as value')
                    ->groupBy('contact_types.name')
                    ->get()
                    ->toArray(),
            ],
        ]);
    }

    /**
     * Export the filtered contacts to an Excel spreadsheet.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $search = trim((string) $request->input('search', ''));

        $contacts = Contact::query()
            ->with(['contactType', 'assignee', 'creator'])
            ->pipe(fn ($query) => BranchFilter::apply($query, $request))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->input('contact_type_id'), fn ($query, $value) => $query->where('contact_type_id', $value))
            ->pipe(fn ($query) => RouteLocationFilter::apply($query, $request))
            ->when($request->input('rate_tier'), fn ($query, $value) => $query->where('rate_tier', $value))
            ->when($request->input('assigned_to'), fn ($query, $value) => $query->where('assigned_to', $value))
            ->when($request->user()->hasRole('Super Admin') && $request->input('created_by'), fn ($query, $value) => $query->where('created_by', $value))
            ->when($request->input('created_from'), fn ($query, $value) => $query->whereDate('created_at', '>=', $value))
            ->when($request->input('created_to'), fn ($query, $value) => $query->whereDate('created_at', '<=', $value))
            ->when(VisitReport::NO_VISIT_PERIODS[$request->input('no_visit_within')] ?? null, function ($query, $days) {
                $query->whereDoesntHave('visitReports', fn ($sub) => $sub->where('visit_date', '>=', now()->subDays($days)->toDateString()));
            })
            ->orderBy('name')
            ->get();

        $rows = $contacts->map(fn (Contact $contact): array => [
            $contact->name,
            $contact->contactType->name,
            $contact->rate_tier,
            $contact->phone,
            $contact->email,
            $contact->assignee?->name,
            $contact->creator?->name,
            $contact->created_at?->format('Y-m-d'),
        ])->all();

        return Excel::download(
            new GenericSheetExport(
                ['Name', 'Type', 'Customer Type', 'Phone', 'Email', 'Assigned To', 'Created By', 'Created At'],
                $rows,
            ),
            'contacts.xlsx',
        );
    }

    /**
     * Show the form for creating a new contact.
     */
    public function create(): Response
    {
        return Inertia::render('contacts/Create', [
            'contactTypes' => ContactType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'code']),
            'routes' => Route::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            'branches' => BranchAccess::canChooseBranch() ? BranchAccess::options() : [],
        ]);
    }

    /**
     * Store a newly created contact.
     */
    public function store(SaveContactRequest $request): RedirectResponse|JsonResponse
    {
        $contact = DB::transaction(function () use ($request): Contact {
            $contact = Contact::create([
                ...$request->safe()->except('additional_contacts'),
                'created_by' => $request->user()->id,
            ]);
            $contact->replaceAdditionalContacts($request->additionalContacts());

            return $contact;
        });

        if ($request->expectsJson()) {
            return response()->json([
                ...$contact->only(['id', 'name', 'branch_id', 'gst_number', 'rate_tier', 'phone', 'email']),
                'contact_type' => $contact->contactType()->first(['id', 'name']),
            ], 201);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact created.')]);

        return to_route('contacts.show', $contact);
    }

    /**
     * Display the given contact.
     */
    public function show(Contact $contact): Response
    {
        $contact->load(['contactType', 'country', 'state', 'district', 'location', 'route', 'assignee', 'creator', 'branch', 'additionalContacts']);

        return Inertia::render('contacts/Show', [
            'contact' => $contact,
            'notes' => $contact->notes()->with('user')->latest()->get(),
            'reminders' => $contact->reminders()->with('user')->orderBy('remind_at')->get(),
            'visitReports' => $contact->visitReports()->with('user')->orderByDesc('visit_date')->get(),
            'enquiries' => $contact->enquiries()->with(['project', 'product'])->latest()->get(),
            'quotations' => $contact->quotations()->latest()
                ->get(['id', 'number', 'version', 'status', 'total', 'quotation_date', 'created_at']),
            'auditLogs' => $contact->auditLogs()->with('user')->latest()->get(),
        ]);
    }

    /**
     * Show the form for editing the given contact.
     */
    public function edit(Contact $contact): Response
    {
        return Inertia::render('contacts/Edit', [
            'contact' => $contact->load('additionalContacts'),
            'contactTypes' => ContactType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'code']),
            'routes' => Route::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            'branches' => BranchAccess::canChooseBranch() ? BranchAccess::options() : [],
        ]);
    }

    /**
     * Update the given contact.
     */
    public function update(SaveContactRequest $request, Contact $contact): RedirectResponse
    {
        DB::transaction(function () use ($request, $contact): void {
            $contact->update($request->safe()->except('additional_contacts'));
            $contact->replaceAdditionalContacts($request->additionalContacts());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact updated.')]);

        return to_route('contacts.show', $contact);
    }

    /**
     * Remove the given contact.
     */
    public function destroy(Contact $contact): RedirectResponse
    {
        if ($contact->enquiries()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Cannot delete a contact that still has enquiries.')]);

            return back();
        }

        $contact->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact deleted.')]);

        return to_route('contacts.index');
    }
}
