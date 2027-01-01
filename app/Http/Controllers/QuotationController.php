<?php

namespace App\Http\Controllers;

use App\Exports\GenericSheetExport;
use App\Http\Controllers\Concerns\ComputesQuotationTotals;
use App\Http\Requests\SaveQuotationRequest;
use App\Mail\QuotationMail;
use App\Models\Branch;
use App\Models\Builder;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Route;
use App\Models\Scopes\BranchScope;
use App\Models\Scopes\BrandScope;
use App\Models\User;
use App\Support\BranchAccess;
use App\Support\BranchFilter;
use App\Support\QuotationDocument;
use App\Support\QuotationInvoice;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class QuotationController extends Controller
{
    use ComputesQuotationTotals;

    /**
     * How many products the line-item picker loads at a time.
     */
    private const int PRODUCT_PAGE_SIZE = 30;

    /**
     * Display a listing of quotations.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');
        $createdBy = $request->input('created_by');

        $statusCounts = Quotation::query()
            ->groupBy('status')
            ->selectRaw('status, count(*) as total')
            ->pluck('total', 'status');

        return Inertia::render('quotations/Index', [
            'stats' => [
                'total' => (int) $statusCounts->sum(),
                'draft' => (int) $statusCounts->get('draft', 0),
                'sent' => (int) $statusCounts->get('sent', 0),
                'accepted' => (int) $statusCounts->get('accepted', 0),
            ],
            'quotations' => Quotation::query()
                ->with(['customer', 'contact', 'builder', 'project', 'creator'])
                ->pipe(fn ($query) => BranchFilter::apply($query, $request))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('number', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('contact', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('builder', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('project', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
                    });
                })
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($createdBy, fn ($query) => $query->where('created_by', $createdBy))
                ->groupedByRevision()
                ->paginate(15)
                ->withQueryString(),
            'statuses' => Quotation::STATUSES,
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            'branches' => BranchAccess::options(),
            'filters' => [
                'search' => $search,
                'branch_id' => $request->input('branch_id'),
                'status' => $status,
                'created_by' => $createdBy,
            ],
        ]);
    }

    /**
     * Export the filtered quotations to an Excel spreadsheet.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $search = trim((string) $request->input('search', ''));

        $quotations = Quotation::query()
            ->with(['customer', 'contact', 'builder', 'project', 'creator'])
            ->pipe(fn ($query) => BranchFilter::apply($query, $request))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('number', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('contact', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('builder', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('project', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->input('status'), fn ($query, $value) => $query->where('status', $value))
            ->when($request->input('created_by'), fn ($query, $value) => $query->where('created_by', $value))
            ->groupedByRevision()
            ->get();

        $rows = $quotations->map(fn (Quotation $quotation): array => [
            $quotation->number,
            $quotation->customer?->name ?? $quotation->contact?->name ?? $quotation->builder?->name ?? $quotation->project?->name,
            $quotation->project?->name,
            $quotation->quotation_date?->format('Y-m-d'),
            ucfirst($quotation->status),
            $quotation->total,
            $quotation->creator?->name,
        ])->all();

        return Excel::download(
            new GenericSheetExport(
                ['Number', 'Party', 'Project', 'Date', 'Status', 'Total', 'Created By'],
                $rows,
            ),
            'quotations.xlsx',
        );
    }

    /**
     * Show the form for creating a new quotation.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('quotations/Create', [
            ...$this->formData(),
            'defaults' => $this->prefillDefaults($request),
        ]);
    }

    /**
     * Store a newly created quotation.
     */
    public function store(SaveQuotationRequest $request): RedirectResponse
    {
        $quotation = DB::transaction(function () use ($request) {
            $computed = $this->computeQuotation($request);

            $quotation = Quotation::create([
                ...$request->safe()->except(['items']),
                'number' => 'TEMP',
                ...$computed['totals'],
                'created_by' => $request->user()->id,
            ]);

            $quotation->update(['number' => $this->generateQuotationNumber($quotation)]);
            $quotation->items()->createMany($computed['rows']);

            return $quotation;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Quotation created.')]);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Display the given quotation.
     */
    public function show(Quotation $quotation): Response
    {
        $quotation->load(['customer.state', 'contact.state', 'project.state', 'enquiry.contact:id,name', 'builder.state', 'creator', 'branch', 'items.product.brand']);

        $rootId = $quotation->rootId();

        return Inertia::render('quotations/Show', [
            'quotation' => $quotation,
            // The screen shows the same document that prints.
            'invoice' => (new QuotationInvoice($quotation))->toArray(),
            'company' => QuotationDocument::company($quotation, request()->getHost()),
            'terms' => QuotationDocument::terms($quotation),
            'printedDetails' => QuotationDocument::details($quotation),
            'shareUrl' => URL::signedRoute('quotations.shared', $quotation),
            'statuses' => Quotation::STATUSES,
            'versions' => Quotation::query()
                ->where(fn ($query) => $query->where('id', $rootId)->orWhere('parent_id', $rootId))
                ->orderBy('version')
                ->get(['id', 'number', 'version', 'status', 'total', 'created_at']),
        ]);
    }

    /**
     * Show the form for editing the given quotation.
     */
    public function edit(Quotation $quotation): Response
    {
        $quotation->load(['items.product', 'branch', 'creator']);
        // Quotations raised before the details box was editable show what they printed with.
        $quotation->details ??= QuotationDocument::defaultDetails($quotation->branch, $quotation->creator);
        $quotation->terms = QuotationDocument::terms($quotation);

        return Inertia::render('quotations/Edit', [
            'quotation' => $quotation,
            ...$this->formData($quotation->items->pluck('product_id')),
        ]);
    }

    /**
     * Update the given quotation.
     */
    public function update(SaveQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        DB::transaction(function () use ($request, $quotation) {
            $computed = $this->computeQuotation($request);

            $quotation->update([
                ...$request->safe()->except(['items']),
                ...$computed['totals'],
            ]);

            $quotation->items()->delete();
            $quotation->items()->createMany($computed['rows']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Quotation updated.')]);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Remove the given quotation.
     */
    public function destroy(Quotation $quotation): RedirectResponse
    {
        $quotation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Quotation deleted.')]);

        return to_route('quotations.index');
    }

    /**
     * Download the quotation as a PDF document.
     */
    public function pdf(Quotation $quotation): HttpResponse
    {
        return $this->renderPdf($quotation)->download("{$quotation->number}.pdf");
    }

    /**
     * Stream the quotation PDF inline so the browser can print it.
     */
    public function print(Quotation $quotation): HttpResponse
    {
        return $this->renderPdf($quotation)->stream("{$quotation->number}.pdf");
    }

    /**
     * Publicly stream the quotation PDF via a signed share link (no auth).
     */
    public function shared(Quotation $quotation): HttpResponse
    {
        return $this->renderPdf($quotation)->stream("{$quotation->number}.pdf");
    }

    /**
     * Update the quotation status and record an audit entry.
     */
    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Quotation::STATUSES)],
        ]);

        $previous = $quotation->status;

        if ($previous !== $validated['status']) {
            $quotation->update($validated);

            $quotation->auditLogs()->create([
                'user_id' => $request->user()->id,
                'action' => 'status_changed',
                'description' => "Status changed from {$previous} to {$validated['status']}.",
                'changes' => ['old' => ['status' => $previous], 'new' => ['status' => $validated['status']]],
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Quotation status updated.')]);

        return back();
    }

    /**
     * Email the quotation PDF to its contact and mark it as sent.
     */
    public function email(Request $request, Quotation $quotation): RedirectResponse
    {
        $quotation->load(['customer', 'branch']);

        $email = $quotation->customer?->email;

        if (! $email) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This customer has no email address.')]);

            return back();
        }

        Mail::to($email)->queue(new QuotationMail($quotation));

        if ($quotation->status === 'draft') {
            $quotation->update(['status' => 'sent']);
        }

        $quotation->auditLogs()->create([
            'user_id' => $request->user()->id,
            'action' => 'emailed',
            'description' => "Quotation emailed to {$email}.",
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Quotation emailed to :email.', ['email' => $email])]);

        return back();
    }

    /**
     * Create a new revision (version) of the quotation, copying its items and
     * marking the source version as superseded.
     */
    public function revise(Request $request, Quotation $quotation): RedirectResponse
    {
        $revision = DB::transaction(function () use ($request, $quotation) {
            $quotation->load(['items', 'parent']);

            $rootId = $quotation->rootId();
            $rootNumber = $quotation->parent_id ? $quotation->parent->number : $quotation->number;

            $nextVersion = (int) Quotation::query()
                ->where(fn ($query) => $query->where('id', $rootId)->orWhere('parent_id', $rootId))
                ->max('version') + 1;

            $revision = Quotation::create([
                ...$quotation->only([
                    'branch_id', 'customer_id', 'contact_id', 'project_id', 'enquiry_id', 'builder_id',
                    'gstin', 'supply_type', 'rate_tier', 'valid_until', 'subtotal', 'discount', 'agent_commission', 'freight', 'freight_tax_percent', 'site_address',
                    'tax_percent', 'tax_amount', 'cgst_amount', 'sgst_amount',
                    'igst_amount', 'total', 'notes', 'terms', 'details',
                ]),
                'number' => "{$rootNumber}-R{$nextVersion}",
                'version' => $nextVersion,
                'parent_id' => $rootId,
                'quotation_date' => now()->toDateString(),
                'status' => 'draft',
                'created_by' => $request->user()->id,
            ]);

            $revision->items()->createMany(
                $quotation->items->map(fn (QuotationItem $item): array => [
                    'product_id' => $item->product_id,
                    'description' => $item->description,
                    'hsn_code' => $item->hsn_code,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'rate_tier' => $item->rate_tier,
                    'price_basis' => $item->price_basis,
                    'list_price' => $item->list_price,
                    'price_percent' => $item->price_percent,
                    'base_price' => $item->base_price,
                    'unit_price' => $item->unit_price,
                    'tax_percentage' => $item->tax_percentage,
                    'tax_amount' => $item->tax_amount,
                ])->all(),
            );

            if ($quotation->status !== 'revised') {
                $quotation->update(['status' => 'revised']);
            }

            $revision->auditLogs()->create([
                'user_id' => $request->user()->id,
                'action' => 'revised',
                'description' => "Created as revision v{$nextVersion} of {$rootNumber}.",
            ]);

            $quotation->auditLogs()->create([
                'user_id' => $request->user()->id,
                'action' => 'superseded',
                'description' => "Superseded by revision {$revision->number}.",
            ]);

            return $revision;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Revision :number created.', ['number' => $revision->number])]);

        return to_route('quotations.show', $revision);
    }

    /**
     * Build the DomPDF document for the given quotation.
     */
    private function renderPdf(Quotation $quotation): PdfDocument
    {
        return QuotationDocument::render($quotation, request()->getHost());
    }

    /**
     * The units a quotation line can be quoted in: the standard units, then any
     * other unit the catalogue uses, each listed once whatever its case.
     *
     * @return list<string>
     */
    private function unitOptions(): array
    {
        return collect(Product::UNITS)
            ->merge(Product::withoutGlobalScope(BrandScope::class)->whereNotNull('unit')->where('unit', '!=', '')->distinct()->orderBy('unit')->pluck('unit'))
            ->unique(fn (string $unit): string => mb_strtolower($unit))
            ->values()
            ->all();
    }

    /**
     * What the pop-ups that add a customer, contact, project or builder from
     * the quotation offer: the same choices as those records' create pages.
     *
     * @return array<string, mixed>|null
     */
    private function recordFormOptions(): ?array
    {
        if (! request()->user()->canAny(['customers.create', 'contacts.create', 'projects.create', 'builders.create'])) {
            return null;
        }

        return [
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'code']),
            'routes' => Route::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            'branches' => BranchAccess::canChooseBranch() ? BranchAccess::options() : [],
            'contactTypes' => ContactType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'projectCategories' => ProjectCategory::query()->orderBy('name')->get(['id', 'name']),
            'builders' => Builder::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => Contact::query()->with('contactType:id,name')->orderBy('name')->get(['id', 'name', 'contact_type_id']),
            'statuses' => Project::STATUSES,
        ];
    }

    /**
     * Shared lookup data for the create/edit forms.
     *
     * @param  iterable<int, int|null>  $keepProductIds  Inactive products the quotation already uses.
     * @return array<string, mixed>
     */
    private function formData(iterable $keepProductIds = []): array
    {
        return [
            // A quotation can be raised on a party from any branch, so the
            // pickers list every branch's records.
            'customers' => Customer::withoutGlobalScope(BranchScope::class)->orderBy('name')->get(['id', 'name', 'rate_tier', 'gst_number']),
            'contacts' => Contact::withoutGlobalScope(BranchScope::class)->with('contactType:id,name')->orderBy('name')->get(['id', 'name', 'contact_type_id', 'phone', 'email', 'gst_number', 'rate_tier']),
            'projects' => Project::withoutGlobalScope(BranchScope::class)->orderBy('name')->get(['id', 'name', 'address', 'gst_number', 'rate_tier']),
            'enquiries' => Enquiry::withoutGlobalScope(BranchScope::class)
                ->with(['contact' => fn ($query) => $query->withoutGlobalScope(BranchScope::class)->select(['id', 'name'])])
                ->latest()->get(['id', 'contact_id', 'project_id'])
                ->map(fn (Enquiry $enquiry): array => [
                    'id' => $enquiry->id,
                    'name' => "#{$enquiry->id} — ".($enquiry->contact?->name ?? __('Enquiry')),
                ]),
            'recordFormOptions' => $this->recordFormOptions(),
            'builders' => Builder::withoutGlobalScope(BranchScope::class)->orderBy('name')->get(['id', 'name', 'gst_number', 'rate_tier']),
            'products' => $this->productOptions($keepProductIds),
            'statuses' => Quotation::STATUSES,
            'rateTiers' => ProductBranchPrice::RATE_TIERS,
            'lineRateTiers' => QuotationItem::rateTiers(),
            'gstSlabs' => Product::GST_SLABS,
            'units' => $this->unitOptions(),
            'branches' => BranchAccess::canChooseBranch() ? BranchAccess::options() : [],
            // Users who cannot pick a branch quote from their own, so the form
            // needs it to look up branch rates.
            'defaultBranchId' => BranchAccess::defaultBranchId(),
            // What the details box and the terms start as, for each branch the
            // quotation can be raised from.
            'branchDefaults' => Branch::query()
                ->whereIn('id', BranchAccess::canChooseBranch()
                    ? BranchAccess::options()->pluck('id')->all()
                    : array_filter([BranchAccess::defaultBranchId()]))
                ->get()
                ->mapWithKeys(fn (Branch $branch): array => [
                    $branch->id => [
                        'details' => QuotationDocument::defaultDetails($branch, request()->user()),
                        'terms' => (string) $branch->quotation_terms,
                    ],
                ]),
        ];
    }

    /**
     * One page of active products for the line-item picker, matching what was
     * typed, so the form never has to load the whole catalogue.
     */
    public function products(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $page = $this->productOptionsQuery()
            ->selectable()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                foreach (preg_split('/\s+/', $search) as $term) {
                    $query->where(fn ($query) => $query
                        ->where('name', 'like', '%'.$term.'%')
                        ->orWhere('code', 'like', '%'.$term.'%'));
                }
            }))
            ->simplePaginate(self::PRODUCT_PAGE_SIZE);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Product $product): array => $this->productOption($product))->values(),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
        ]);
    }

    /**
     * The products a quotation's lines already use, so the edit form can show
     * and price them without searching. Every other product is searched for.
     *
     * @param  iterable<int, int|null>  $productIds
     * @return list<array<string, mixed>>
     */
    private function productOptions(iterable $productIds = []): array
    {
        $productIds = array_values(array_filter(collect($productIds)->all()));

        if ($productIds === []) {
            return [];
        }

        return $this->productOptionsQuery()
            ->whereKey($productIds)
            ->get()
            ->map(fn (Product $product): array => $this->productOption($product))
            ->all();
    }

    /**
     * Products as the picker reads them, alphabetically, with their branch
     * prices. Branch prices are branch-scoped, so a user only receives
     * branches they can reach.
     *
     * @return EloquentBuilder<Product>
     */
    private function productOptionsQuery(): EloquentBuilder
    {
        return Product::query()
            ->with(['brand:id,name', 'branchPrices:id,product_id,branch_id,cost,mrp,rate_basis,sr_discount,sr_rate,pr_discount,pr_rate,cr_discount,cr_rate'])
            ->orderBy('name')
            ->select(['id', 'code', 'name', 'brand_id', 'image_path', 'unit', 'price', 'taxable_amount', 'hsn_code', 'tax_type', 'tax_percentage']);
    }

    /**
     * A product for the line-item picker, with its ex-tax SR / PR / CR rate per
     * branch so the form can price lines by their rate tier, and the MRP or
     * cost (with the tier percentages that imply any freight) that a line's
     * percentage is stated against.
     *
     * @return array<string, mixed>
     */
    private function productOption(Product $product): array
    {
        return [
            ...$product->only(['id', 'code', 'name', 'image_url', 'unit', 'price', 'taxable_amount', 'hsn_code', 'tax_type', 'tax_percentage']),
            'brand' => $product->brand?->only(['id', 'name']),
            'rates' => $product->branchPrices->mapWithKeys(fn (ProductBranchPrice $price): array => [
                $price->branch_id => [
                    'SR' => $price->sr_rate,
                    'PR' => $price->pr_rate,
                    'CR' => $price->cr_rate,
                    'mrp' => $price->mrp,
                    'cost' => $price->cost,
                    'rate_basis' => $price->rate_basis,
                    'sr_discount' => $price->sr_discount,
                    'pr_discount' => $price->pr_discount,
                    'cr_discount' => $price->cr_discount,
                ],
            ])->all(),
        ];
    }

    /**
     * Resolve prefill values for the create form from query parameters.
     *
     * When an enquiry is supplied its contact and project are inherited, and a
     * project's builder is inherited when a builder isn't explicitly provided.
     *
     * @return array<string, int|null>
     */
    private function prefillDefaults(Request $request): array
    {
        $defaults = [
            'customer_id' => $request->integer('customer_id') ?: null,
            'contact_id' => $request->integer('contact_id') ?: null,
            'project_id' => $request->integer('project_id') ?: null,
            'enquiry_id' => $request->integer('enquiry_id') ?: null,
            'builder_id' => $request->integer('builder_id') ?: null,
        ];

        if ($defaults['enquiry_id'] && $enquiry = Enquiry::withoutGlobalScope(BranchScope::class)->find($defaults['enquiry_id'])) {
            $defaults['contact_id'] ??= $enquiry->contact_id;
            $defaults['project_id'] ??= $enquiry->project_id;
        }

        if ($defaults['project_id'] && ! $defaults['builder_id'] && $project = Project::withoutGlobalScope(BranchScope::class)->find($defaults['project_id'])) {
            $defaults['builder_id'] = $project->builder_id;
        }

        return $defaults;
    }

    /**
     * Compute the persisted line items and GST totals from the request.
     *
     * Tax is calculated per line on the discount-adjusted taxable value, then
     * split into CGST + SGST for intra-state supply, or IGST for inter-state.
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     totals: array{subtotal: float, discount: float, tax_amount: float, cgst_amount: float, sgst_amount: float, igst_amount: float, total: float}
     * }
     */
    private function computeQuotation(SaveQuotationRequest $request): array
    {
        return $this->computeQuotationTotals(
            $request->validated('items', []),
            (float) $request->validated('discount', 0),
            $request->validated('supply_type', 'intra'),
            (float) $request->validated('agent_commission', 0),
            (float) $request->validated('freight', 0),
            (float) $request->validated('freight_tax_percent', Quotation::DEFAULT_FREIGHT_TAX_PERCENT),
        );
    }
}
