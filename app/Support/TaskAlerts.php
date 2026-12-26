<?php

namespace App\Support;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The bell's list of tasks others gave the user and they have not started.
 * Moving a task out of "To do" clears its alert.
 */
class TaskAlerts
{
    /**
     * @return array{items: list<array{id: int, title: string, about: string|null, from: string|null}>, total: int}
     */
    public static function forUser(?User $user, int $limit = 5): array
    {
        if ($user === null || ! $user->can('tasks.view')) {
            return ['items' => [], 'total' => 0];
        }

        $query = Task::query()
            ->where('assigned_to', $user->id)
            ->where('status', 'todo')
            ->where(fn (Builder $query) => $query->whereNull('created_by')->orWhere('created_by', '!=', $user->id));

        return [
            'items' => array_values($query->clone()->with([...TaskLinks::relations(), 'creator:id,name'])->latest('id')->limit($limit)->get()
                ->map(fn (Task $task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'about' => implode(', ', array_column(TaskLinks::forTask($task, $user), 'name')) ?: null,
                    'from' => $task->creator?->name,
                ])->all()),
            'total' => $query->count(),
        ];
    }
}
