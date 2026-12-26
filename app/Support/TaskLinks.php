<?php

namespace App\Support;

use App\Models\Builder;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The records a task can be about: any mix of a customer, contact, builder,
 * project, enquiry and quotation.
 */
class TaskLinks
{
    /**
     * Each kind, and the name its routes and permissions go by.
     *
     * @var array<string, array{model: class-string<Model>, resource: string}>
     */
    public const array KINDS = [
        'customer' => ['model' => Customer::class, 'resource' => 'customers'],
        'contact' => ['model' => Contact::class, 'resource' => 'contacts'],
        'builder' => ['model' => Builder::class, 'resource' => 'builders'],
        'project' => ['model' => Project::class, 'resource' => 'projects'],
        'enquiry' => ['model' => Enquiry::class, 'resource' => 'enquiries'],
        'quotation' => ['model' => Quotation::class, 'resource' => 'quotations'],
    ];

    /**
     * What to eager load before calling forTask.
     *
     * @return list<string>
     */
    public static function relations(): array
    {
        return [...array_keys(self::KINDS), 'enquiry.customer', 'enquiry.contact'];
    }

    /**
     * The records the task is about. Each is named even when it belongs to a
     * branch the user cannot open, but only has a url when they can open it.
     *
     * @return list<array{kind: string, id: int, name: string, url: string|null}>
     */
    public static function forTask(Task $task, User $user): array
    {
        $links = [];

        foreach (self::KINDS as $kind => ['resource' => $resource]) {
            $record = $task->getRelation($kind);

            if ($record instanceof Model) {
                $links[] = [
                    'kind' => $kind,
                    'id' => (int) $record->getKey(),
                    'name' => self::nameOf($record),
                    'url' => self::canOpen($record, $resource, $user) ? route("{$resource}.show", $record) : null,
                ];
            }
        }

        return $links;
    }

    /**
     * The records of each kind the user may pick from.
     *
     * @return array<string, list<array{id: int, name: string}>>
     */
    public static function options(User $user): array
    {
        $options = [];

        foreach (self::KINDS as $kind => ['model' => $model, 'resource' => $resource]) {
            if (! $user->can("{$resource}.view")) {
                continue;
            }

            $records = match ($kind) {
                'enquiry' => Enquiry::query()->with(['customer', 'contact'])->latest('id')->get(['id', 'customer_id', 'contact_id']),
                'quotation' => Quotation::query()->latest('id')->get(['id', 'number']),
                default => $model::query()->orderBy('name')->get(['id', 'name']),
            };

            $options[$kind] = array_values($records->map(fn (Model $record): array => [
                'id' => (int) $record->getKey(),
                'name' => self::nameOf($record),
            ])->all());
        }

        return $options;
    }

    private static function nameOf(Model $record): string
    {
        return match (true) {
            $record instanceof Enquiry => implode(' — ', array_filter(["#{$record->id}", $record->customer->name ?? $record->contact?->name])),
            $record instanceof Quotation => $record->number,
            default => (string) $record->getAttribute('name'),
        };
    }

    private static function canOpen(Model $record, string $resource, User $user): bool
    {
        if (! $user->can("{$resource}.view")) {
            return false;
        }

        // Asked for every card on the board, so looked up once per request.
        $branchIds = once(fn (): ?array => $user->hasAnyRole(['Super Admin', 'Admin']) ? null : $user->accessibleBranchIds());

        return $branchIds === null || in_array((int) $record->getAttribute('branch_id'), $branchIds, true);
    }
}
