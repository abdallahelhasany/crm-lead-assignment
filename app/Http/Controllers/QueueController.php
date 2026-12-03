<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Services\Assignment\EligibilityChecker;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function __invoke(EligibilityChecker $eligibility): View
    {
        $this->authorize('viewAny', Lead::class);

        $waiting = Lead::query()->waiting()->oldest('id')->paginate(20);

        $reps = User::query()
            ->whereIn('role', [UserRole::Rep->value, UserRole::Manager->value])
            ->withCount([
                'assignments as daily_assignments_count' => fn ($query) => $query->where('created_at', '>=', Carbon::now()->startOfDay()),
                'assignments as monthly_assignments_count' => fn ($query) => $query->where('created_at', '>=', Carbon::now()->startOfMonth()),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (User $rep) => [
                'rep' => $rep,
                'blocked' => $eligibility->reason($rep),
            ]);

        return view('queue.index', [
            'waiting' => $waiting,
            'reps' => $reps,
            'eligibleCount' => $reps->whereNull('blocked')->count(),
        ]);
    }
}
