<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardFilterRequest;
use App\Models\Branch;
use App\Models\Builder;
use App\Models\Contact;
use App\Models\ContactType;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\Project;
use App\Models\User;
use App\Models\VisitReport;
use App\Support\ReminderNotifications;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder as Query;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardFilterRequest $request): Response
    {
        $user = $request->user();

        $filters = $request->validated();

        return Inertia::render('Dashboard', [
            'filters' => (object) $filters,
            'filterUsers' => $request->canFilter() ? User::query()->inView()->orderBy('name')->get(['id', 'name']) : null,
            'counts' => [
                'contacts' => $user->can('contacts.view') ? $this->filtered(Contact::query(), $filters)->count() : null,
                'enquiries' => $user->can('enquiries.view') ? $this->filtered(Enquiry::query(), $filters, 'assigned_to')->count() : null,
                'projects' => $user->can('projects.view') ? $this->filtered(Project::query(), $filters)->count() : null,
                'products' => $user->can('products.view') ? $this->filtered(Product::query(), $filters)->count() : null,
                'builders' => $user->can('builders.view') ? $this->filtered(Builder::query(), $filters)->count() : null,
                'branches' => $user->can('branches.view') ? Branch::query()->count() : null,
                'users' => $user->can('users.view') ? User::query()->inView()->count() : null,
            ],
            'enquiriesByStatus' => $user->can('enquiries.view') ? $this->enquiriesByStatus($filters) : null,
            'enquiriesByMonth' => $user->can('enquiries.view') ? $this->enquiriesByMonth($filters) : null,
            'contactsByType' => $user->can('contacts.view') ? $this->contactsByType($filters) : null,
            'todayFollowups' => $this->todayFollowups($user),
            'upcomingFollowups' => $this->upcomingFollowups($user),
            'reminders' => $this->reminders($user),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{status: string, count: int}>
     */
    private function enquiriesByStatus(array $filters): array
    {
        $counts = $this->filtered(Enquiry::query(), $filters, 'assigned_to')
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return array_map(
            fn (string $status): array => ['status' => $status, 'count' => $counts->get($status, 0)],
            Enquiry::STATUSES,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{month: string, count: int}>
     */
    private function enquiriesByMonth(array $filters): array
    {
        $query = $this->filtered(Enquiry::query(), $filters, 'assigned_to');

        if (isset($filters['from']) || isset($filters['to'])) {
            return $query->orderBy('created_at')->pluck('created_at')
                ->countBy(fn (CarbonInterface $date): string => $date->format('M Y'))
                ->map(fn (int $count, string $month): array => ['month' => $month, 'count' => $count])
                ->values()->all();
        }

        $start = Carbon::now()->startOfMonth()->subMonths(5);

        /** @var array<string, int> $counts */
        $counts = $query
            ->where('created_at', '>=', $start)
            ->pluck('created_at')
            ->map(fn (CarbonInterface $createdAt): string => $createdAt->format('Y-m'))
            ->countBy()
            ->all();

        return collect(range(0, 5))
            ->map(function (int $offset) use ($start, $counts): array {
                $month = $start->copy()->addMonths($offset);

                return [
                    'month' => $month->format('M'),
                    'count' => $counts[$month->format('Y-m')] ?? 0,
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{type: string, count: int}>
     */
    private function contactsByType(array $filters): array
    {
        return ContactType::query()
            ->withCount(['contacts' => fn ($query) => $this->filtered($query, $filters)])
            ->orderByDesc('contacts_count')
            ->get()
            ->map(fn (ContactType $contactType): array => [
                'type' => $contactType->name,
                'count' => $contactType->contacts_count,
            ])
            ->all();
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  Query<T>  $query
     * @param  array<string, mixed>  $filters
     * @return Query<T>
     */
    private function filtered(Query $query, array $filters, string $userColumn = 'created_by'): Query
    {
        return $query
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where($userColumn, $id))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', $date.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('created_at', '<', Carbon::parse($date)->addDay()->startOfDay()));
    }

    private function todayFollowups(User $user)
    {
        return VisitReport::query()
            ->with(['projects', 'customers', 'contacts'])
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereDate('next_meeting_date', now()->toDateString())
                    ->orWhereDate('next_call_date', now()->toDateString());
            })
            ->orderBy('next_meeting_date')
            ->get();
    }

    private function upcomingFollowups(User $user)
    {
        return VisitReport::query()
            ->with(['projects', 'customers', 'contacts'])
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereDate('next_meeting_date', '>', now()->toDateString())
                    ->orWhereDate('next_call_date', '>', now()->toDateString());
            })
            ->orderBy('next_meeting_date')
            ->limit(5)
            ->get();
    }

    private function reminders(User $user)
    {
        return ReminderNotifications::dueQuery($user)
            ->with('remindable')
            ->limit(5)
            ->get()
            ->map(fn ($reminder) => [
                'id' => $reminder->id,
                'title' => $reminder->title,
                'remind_at' => $reminder->remind_at->toIso8601String(),
                'url' => ReminderNotifications::remindableUrl($reminder),
                'subject' => ReminderNotifications::remindableSubject($reminder),
            ]);
    }
}
