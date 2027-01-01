<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Scopes\BranchScope;
use Database\Factories\QuotationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $number
 * @property int $version
 * @property int|null $parent_id
 * @property int|null $contact_id
 * @property int|null $project_id
 * @property int|null $enquiry_id
 * @property int|null $builder_id
 * @property string|null $gstin
 * @property string $supply_type
 * @property string|null $rate_tier
 * @property Carbon $quotation_date
 * @property Carbon|null $valid_until
 * @property string $status
 * @property string $subtotal
 * @property string $discount
 * @property string $agent_commission
 * @property string $freight
 * @property string $freight_tax_percent
 * @property string|null $site_address
 * @property string $tax_percent
 * @property string $tax_amount
 * @property string $cgst_amount
 * @property string $sgst_amount
 * @property string $igst_amount
 * @property string $total
 * @property string|null $notes
 * @property string|null $terms
 * @property string|null $details
 * @property int|null $created_by
 * @property-read Contact|null $contact
 * @property-read Project|null $project
 * @property-read Enquiry|null $enquiry
 * @property-read Builder|null $builder
 * @property-read User|null $creator
 * @property-read Quotation|null $parent
 * @property-read Collection<int, Quotation> $revisions
 * @property-read Collection<int, QuotationItem> $items
 */
#[Fillable([
    'branch_id', 'number', 'version', 'parent_id', 'customer_id', 'contact_id', 'project_id',
    'enquiry_id', 'builder_id', 'gstin', 'supply_type', 'rate_tier', 'quotation_date',
    'valid_until', 'status', 'subtotal', 'discount', 'agent_commission', 'freight', 'freight_tax_percent', 'site_address', 'tax_percent', 'tax_amount',
    'cgst_amount', 'sgst_amount', 'igst_amount', 'total', 'notes', 'terms',
    'details', 'created_by',
])]
class Quotation extends Model
{
    /**
     * The GST rate freight is charged at unless the quotation says otherwise.
     */
    public const float DEFAULT_FREIGHT_TAX_PERCENT = 18.0;

    use BelongsToBranch;

    /** @use HasFactory<QuotationFactory> */
    use HasFactory;

    public const array STATUSES = ['draft', 'sent', 'accepted', 'rejected', 'expired', 'revised'];

    public const array SUPPLY_TYPES = ['intra', 'inter'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'quotation_date' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'agent_commission' => 'decimal:2',
            'freight' => 'decimal:2',
            'freight_tax_percent' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class)->withoutGlobalScope(BranchScope::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withoutGlobalScope(BranchScope::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withoutGlobalScope(BranchScope::class);
    }

    /**
     * @return BelongsTo<Enquiry, $this>
     */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class)->withoutGlobalScope(BranchScope::class);
    }

    /**
     * @return BelongsTo<Builder, $this>
     */
    public function builder(): BelongsTo
    {
        return $this->belongsTo(Builder::class)->withoutGlobalScope(BranchScope::class);
    }

    /**
     * The original quotation this revision descends from.
     *
     * @return BelongsTo<Quotation, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'parent_id');
    }

    /**
     * Later revisions that descend from this quotation.
     *
     * @return HasMany<Quotation, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(Quotation::class, 'parent_id');
    }

    /**
     * The id of the root quotation for this revision group.
     */
    public function rootId(): int
    {
        return $this->parent_id ?? $this->id;
    }

    /**
     * Newest quotation first, with each one's revisions kept beside it however
     * much later they were made: the latest revision on top, the original last.
     *
     * @param  EloquentBuilder<Quotation>  $query
     */
    #[Scope]
    protected function groupedByRevision(EloquentBuilder $query): void
    {
        $query->orderByRaw('COALESCE(quotations.parent_id, quotations.id) DESC')
            ->orderByDesc('quotations.version')
            ->orderByDesc('quotations.id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<QuotationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }
}
