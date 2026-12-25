<?php

namespace App\Support;

use App\Models\User;
use App\Models\VisitReport;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The meetings and calls a person planned in their own visit reports.
 *
 * @phpstan-type FollowUp array{id: int, due_on: string, actions: list<'meet'|'call'>, parties: list<array{type: string, id: int, name: string, phone: string|null}>, objective: string, report: string|null, visit_type: string, visit_date: string, location: string|null}
 */
class FollowUps
{
    private const string DEFAULT_TIMEZONE = 'Asia/Kolkata';

    /**
     * @return array{items: list<FollowUp>, total: int}
     */
    public static function today(User $user): array
    {
        $today = self::todayFor($user);

        $visits = self::query($user)
            ->where(fn (Builder $query) => $query
                ->whereDate('next_meeting_date', $today)
                ->orWhereDate('next_call_date', $today))
            ->orderBy('id')
            ->get();

        return [
            'items' => array_values($visits->map(fn (VisitReport $visit): array => self::present($visit, $today))->all()),
            'total' => $visits->count(),
        ];
    }

    /**
     * The next follow-ups after today, soonest first.
     *
     * @return array{items: list<FollowUp>, total: int}
     */
    public static function upcoming(User $user, int $limit = 20): array
    {
        $tomorrow = Carbon::parse(self::todayFor($user))->addDay()->toDateString();

        $query = self::query($user)
            ->where(fn (Builder $query) => $query
                ->where('next_meeting_date', '>=', $tomorrow)
                ->orWhere('next_call_date', '>=', $tomorrow));

        $visits = $query->clone()
            // Whichever of the two is still to come, and the sooner of both.
            ->orderByRaw(
                'case when next_meeting_date >= ? and (next_call_date is null or next_call_date < ? or next_meeting_date <= next_call_date) then next_meeting_date else next_call_date end',
                [$tomorrow, $tomorrow],
            )
            ->orderBy('id')
            ->limit($limit)
            ->get();

        return [
            'items' => array_values($visits->map(fn (VisitReport $visit): array => self::present(
                $visit,
                (string) collect([$visit->next_meeting_date, $visit->next_call_date])
                    ->map(fn (?CarbonInterface $date): ?string => $date?->toDateString())
                    ->filter(fn (?string $date): bool => $date !== null && $date >= $tomorrow)
                    ->min(),
            ))->all()),
            'total' => $query->count(),
        ];
    }

    /**
     * The server keeps UTC, where "today" starts hours late for the user.
     */
    private static function todayFor(User $user): string
    {
        return now($user->timezone ?: self::DEFAULT_TIMEZONE)->toDateString();
    }

    /**
     * @return Builder<VisitReport>
     */
    private static function query(User $user): Builder
    {
        return VisitReport::query()
            ->with(['contacts', 'customers', 'builders', 'projects', 'location:id,name'])
            ->where('user_id', $user->id);
    }

    /**
     * @return FollowUp
     */
    private static function present(VisitReport $visit, string $dueOn): array
    {
        $parties = [];

        foreach (['contact' => $visit->contacts, 'customer' => $visit->customers, 'builder' => $visit->builders, 'project' => $visit->projects] as $type => $records) {
            foreach ($records as $record) {
                /** @var Model $record */
                $parties[] = [
                    'type' => $type,
                    'id' => (int) $record->getKey(),
                    'name' => (string) $record->getAttribute('name'),
                    'phone' => $type === 'project' ? null : $record->getAttribute('phone'),
                ];
            }
        }

        return [
            'id' => $visit->id,
            'due_on' => $dueOn,
            'actions' => array_values(array_filter([
                $visit->next_meeting_date?->toDateString() === $dueOn ? 'meet' : null,
                $visit->next_call_date?->toDateString() === $dueOn ? 'call' : null,
            ])),
            'parties' => $parties,
            'objective' => $visit->objective,
            'report' => $visit->report,
            'visit_type' => $visit->visit_type,
            'visit_date' => $visit->visit_date->toDateString(),
            'location' => $visit->location?->name,
        ];
    }
}
