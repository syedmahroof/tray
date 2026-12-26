<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Scopes\BranchScope;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Something one person asks another to do, such as sending a customer their
 * statement. It belongs to a company rather than a branch, so it can be given
 * to a colleague in any of the company's branches.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int|null $customer_id
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property Carbon|null $due_date
 * @property string $status
 * @property-read Customer|null $customer
 * @property-read User|null $assignee
 * @property-read User|null $creator
 */
#[Fillable(['company_id', 'title', 'description', 'customer_id', 'assigned_to', 'created_by', 'due_date', 'status'])]
class Task extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const array STATUSES = ['todo', 'in_progress', 'done'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'todo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
        ];
    }

    /**
     * The tasks the user may see: every one for Admins, otherwise those they
     * were given or handed out themselves.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return;
        }

        $query->where(fn (Builder $query) => $query
            ->where('assigned_to', $user->id)
            ->orWhere('created_by', $user->id));
    }

    /**
     * The customer the task is about, named even when they belong to a branch
     * the person doing the task cannot open.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withoutGlobalScope(BranchScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
