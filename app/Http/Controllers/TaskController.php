<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    /**
     * Finished tasks pile up, so the board only shows the latest of them.
     */
    public const int DONE_LIMIT = 50;

    /**
     * Display the task board.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('tasks/Index', [
            'tasks' => fn () => $this->boardTasks($request),
            'doneLimit' => self::DONE_LIMIT,
            'linkOptions' => Inertia::defer(fn () => TaskLinks::options($request->user())),
            'users' => fn () => User::query()->inView()->orderBy('name')->get(['id', 'name']),
            'filters' => ['assigned_to' => $request->input('assigned_to')],
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(SaveTaskRequest $request): RedirectResponse
    {
        Task::create([...$request->validated(), 'created_by' => $request->user()->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task created.')]);

        return back();
    }

    /**
     * Update the given task.
     */
    public function update(SaveTaskRequest $request, Task $task): RedirectResponse
    {
        $this->ensureVisible($request, $task);

        $task->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task updated.')]);

        return back();
    }

    /**
     * Move the given task to another column of the board.
     */
    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $this->ensureVisible($request, $task);

        $task->update($request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
        ]));

        return back();
    }

    /**
     * Remove the given task.
     */
    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->ensureVisible($request, $task);

        $task->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task deleted.')]);

        return back();
    }

    /**
     * Open tasks by due date, then the latest finished ones.
     *
     * @return array<int, array<string, mixed>>
     */
    private function boardTasks(Request $request): array
    {
        $query = Task::query()
            ->visibleTo($request->user())
            ->with([...TaskLinks::relations(), 'assignee:id,name', 'creator:id,name'])
            ->when($request->integer('assigned_to'), fn ($query, int $userId) => $query->where('assigned_to', $userId));

        $open = $query->clone()->where('status', '!=', 'done')
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('id')->get();

        $done = $query->clone()->where('status', 'done')
            ->latest('updated_at')->latest('id')->limit(self::DONE_LIMIT)->get();

        return $open->toBase()->concat($done)->map(fn (Task $task): array => [
            ...$task->only(['id', 'title', 'description', 'assigned_to', 'status']),
            'due_date' => $task->due_date?->format('Y-m-d'),
            'assignee' => $task->assignee?->only(['id', 'name']),
            'creator' => $task->creator?->only(['id', 'name']),
            'links' => TaskLinks::forTask($task, $request->user()),
        ])->all();
    }

    private function ensureVisible(Request $request, Task $task): void
    {
        abort_unless(Task::query()->visibleTo($request->user())->whereKey($task->id)->exists(), 404);
    }
}
