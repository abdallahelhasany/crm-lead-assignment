<?php

namespace App\Http\Controllers;

use App\Enums\AssignmentType;
use App\Enums\LeadStatus;
use App\Enums\RepAvailability;
use App\Enums\UserRole;
use App\Models\AssignmentEvent;
use App\Models\Lead;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Settings $settings): View
    {
        $startOfDay = Carbon::now()->startOfDay();

        $stats = [
            'received_today' => Lead::query()->where('created_at', '>=', $startOfDay)->count(),
            'routed_today' => AssignmentEvent::query()
                ->where('created_at', '>=', $startOfDay)
                ->whereNotNull('to_user_id')
                ->where('type', '!=', AssignmentType::ReturnedToQueue->value)
                ->count(),
            'waiting' => Lead::query()->waiting()->count(),
            'at_risk' => Lead::query()
                ->open()
                ->whereNull('first_contacted_at')
                ->whereNull('sla_breached_at')
                ->whereNotNull('sla_due_at')
                ->whereBetween('sla_due_at', [Carbon::now(), Carbon::now()->addMinutes(15)])
                ->count(),
            'breached_open' => Lead::query()
                ->open()
                ->whereNull('first_contacted_at')
                ->whereNotNull('sla_breached_at')
                ->count(),
            'available_reps' => User::query()
                ->where('role', UserRole::Rep->value)
                ->where('availability', RepAvailability::Available->value)
                ->count(),
        ];

        $recent = Lead::query()->with('assignee')->latest('id')->limit(8)->get();

        $waiting = Lead::query()->waiting()->latest('id')->limit(5)->get();

        $reps = User::query()
            ->where('role', UserRole::Rep->value)
            ->withCount($this->loadCounts())
            ->orderBy('name')
            ->get();

        return view('dashboard', [
            'stats' => $stats,
            'recent' => $recent,
            'waiting' => $waiting,
            'reps' => $reps,
            'trend' => $this->trend(),
            'slaMinutes' => $settings->slaMinutes(),
        ]);
    }

    /**
     * @return array<string, \Closure(Builder<User>): Builder<User>>
     */
    private function loadCounts(): array
    {
        return [
            'assignments as daily_assignments_count' => fn (Builder $query) => $query->where('created_at', '>=', Carbon::now()->startOfDay()),
            'assignments as monthly_assignments_count' => fn (Builder $query) => $query->where('created_at', '>=', Carbon::now()->startOfMonth()),
            'leads as open_leads_count' => fn (Builder $query) => $query->whereIn('status', [LeadStatus::Assigned->value, LeadStatus::Contacted->value]),
        ];
    }

    /**
     * @return Collection<int, array{day: Carbon, label: string, count: int, height: int}>
     */
    private function trend(): Collection
    {
        $from = Carbon::now()->subDays(6)->startOfDay();

        $counts = Lead::query()
            ->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = collect(range(6, 0))->map(function (int $offset) use ($counts): array {
            $day = Carbon::now()->subDays($offset)->startOfDay();
            $count = (int) ($counts[$day->toDateString()] ?? 0);

            return [
                'day' => $day,
                'label' => $day->format('D'),
                'count' => $count,
                'height' => 0,
            ];
        });

        $max = max(1, (int) $days->max('count'));

        return $days->map(fn (array $day) => array_merge($day, [
            'height' => max(4, (int) round($day['count'] / $max * 100)),
        ]));
    }
}
