<?php

namespace App\Http\Controllers;

use App\Enums\RepAvailability;
use App\Enums\UserRole;
use App\Http\Requests\StoreRepRequest;
use App\Http\Requests\UpdateRepRequest;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RepController extends Controller
{
    public function create(Settings $settings): View
    {
        $this->authorize('create', User::class);

        return view('reps.create', [
            'rep' => new User([
                'role' => UserRole::Rep,
                'availability' => RepAvailability::Available,
                'daily_cap' => $settings->defaultDailyCap(),
                'monthly_cap' => $settings->defaultMonthlyCap(),
            ]),
            'roles' => UserRole::options(),
            'availabilities' => RepAvailability::options(),
        ]);
    }

    public function store(StoreRepRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $rep = User::create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->input('phone') ?: null,
            'role' => $request->string('role')->toString(),
            'availability' => $request->string('availability')->toString(),
            'daily_cap' => $request->input('daily_cap') ?: null,
            'monthly_cap' => $request->input('monthly_cap') ?: null,
            'password' => $request->string('password')->toString(),
        ]);

        return redirect()->route('team.index')->with('status', $rep->name.' joined the team.');
    }

    public function edit(User $rep): View
    {
        $this->authorize('update', $rep);

        return view('reps.edit', [
            'rep' => $rep,
            'roles' => UserRole::options(),
            'availabilities' => RepAvailability::options(),
        ]);
    }

    public function update(UpdateRepRequest $request, User $rep): RedirectResponse
    {
        $this->authorize('update', $rep);

        $attributes = [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->input('phone') ?: null,
            'role' => $request->string('role')->toString(),
            'availability' => $request->string('availability')->toString(),
            'daily_cap' => $request->input('daily_cap') ?: null,
            'monthly_cap' => $request->input('monthly_cap') ?: null,
        ];

        if ($request->filled('password')) {
            $attributes['password'] = $request->string('password')->toString();
        }

        $rep->update($attributes);

        return redirect()->route('team.index')->with('status', $rep->name.' updated.');
    }
}
