<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCustomerRequest;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Route;
use App\Models\User;
use App\Support\AssignmentStats;
use App\Support\BranchAccess;
use App\Support\BranchFilter;
use App\Support\RouteLocationFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Display a listing of customers.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $assignedTo = $request->input('assigned_to');
        $createdBy = $request->input('created_by');

        return Inertia::render('customers/Index', [
            'customers' => Customer::query()
                ->with(['assignee', 'creator:id,name'])
                ->pipe(fn ($query) => BranchFilter::apply($query, $request))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->when($assignedTo, fn ($query) => $query->where('assigned_to', $assignedTo))
                ->when($createdBy, fn ($query) => $query->where('created_by', $createdBy))
                ->pipe(fn ($query) => RouteLocationFilter::apply($query, $request))
                ->when($request->input('rate_tier'), fn ($query, $value) => $query->where('rate_tier', $value))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            ...RouteLocationFilter::options('customers'),
            'branches' => BranchAccess::options(),
            'stats' => AssignmentStats::for(Customer::query()),
            'filters' => [
                'search' => $search,
                'branch_id' => $request->input('branch_id'),
                'assigned_to' => $assignedTo,
                'created_by' => $createdBy,
                ...RouteLocationFilter::filters($request),
                'rate_tier' => $request->input('rate_tier'),
            ],
        ]);
    }

    /**
     * Show the form for creating a new customer.
     */
    public function create(): Response
    {
        return Inertia::render('customers/Create', [
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'code']),
            'routes' => Route::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            'branches' => BranchAccess::canChooseBranch() ? BranchAccess::options() : [],
        ]);
    }

    /**
     * Store a newly created customer.
     */
    public function store(SaveCustomerRequest $request): RedirectResponse
    {
        $customer = DB::transaction(function () use ($request): Customer {
            $customer = Customer::create([
                ...$request->safe()->except('additional_contacts'),
                'created_by' => $request->user()->id,
            ]);
            $customer->replaceAdditionalContacts($request->additionalContacts());

            return $customer;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer created.')]);

        return to_route('customers.show', $customer);
    }

    /**
     * Create a customer on the spot from another form (e.g. a quotation for a
     * one-time party), returning it for that form's picker.
     */
    public function quickStore(SaveCustomerRequest $request): JsonResponse
    {
        $customer = DB::transaction(function () use ($request): Customer {
            $customer = Customer::create([
                ...$request->safe()->except('additional_contacts'),
                'created_by' => $request->user()->id,
            ]);
            $customer->replaceAdditionalContacts($request->additionalContacts());

            return $customer;
        });

        return response()->json($customer->only(['id', 'name', 'rate_tier', 'gst_number', 'branch_id']), 201);
    }

    /**
     * Display the given customer.
     */
    public function show(Request $request, Customer $customer): Response
    {
        $customer->load(['country', 'state', 'district', 'location', 'route', 'assignee', 'creator:id,name', 'branch', 'additionalContacts']);

        return Inertia::render('customers/Show', [
            'customer' => $customer,
            'quotations' => $customer->quotations()->latest()->get(['id', 'number', 'version', 'status', 'total', 'quotation_date', 'created_at']),
            'enquiries' => $customer->enquiries()->with(['contact', 'project'])->latest()->get(),
            'salesOrders' => $request->user()->can('sales-orders.view')
                ? $customer->salesOrders()->latest('order_date')->latest('id')->get(['id', 'number', 'status', 'total', 'order_date'])
                : [],
        ]);
    }

    /**
     * Show the form for editing the given customer.
     */
    public function edit(Customer $customer): Response
    {
        return Inertia::render('customers/Edit', [
            'customer' => $customer->load('additionalContacts'),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'code']),
            'routes' => Route::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            'branches' => BranchAccess::canChooseBranch() ? BranchAccess::options() : [],
        ]);
    }

    /**
     * Update the given customer.
     */
    public function update(SaveCustomerRequest $request, Customer $customer): RedirectResponse
    {
        DB::transaction(function () use ($request, $customer): void {
            $customer->update($request->safe()->except('additional_contacts'));
            $customer->replaceAdditionalContacts($request->additionalContacts());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer updated.')]);

        return to_route('customers.show', $customer);
    }

    /**
     * Remove the given customer.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer deleted.')]);

        return to_route('customers.index');
    }
}
