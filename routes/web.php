<?php

use App\Http\Controllers\AssignmentRuleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\RepController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::post('/leads/{lead}/reassign', [LeadController::class, 'reassign'])->name('leads.reassign');
    Route::post('/leads/{lead}/contact', [LeadController::class, 'contact'])->name('leads.contact');
    Route::post('/leads/{lead}/close', [LeadController::class, 'close'])->name('leads.close');
    Route::post('/leads/{lead}/retry', [LeadController::class, 'retry'])->name('leads.retry');

    Route::get('/queue', QueueController::class)->name('queue.index');

    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::patch('/team/{rep}/availability', [TeamController::class, 'updateAvailability'])->name('team.availability');

    Route::get('/rules', [AssignmentRuleController::class, 'index'])->name('rules.index');
    Route::get('/rules/create', [AssignmentRuleController::class, 'create'])->name('rules.create');
    Route::post('/rules', [AssignmentRuleController::class, 'store'])->name('rules.store');
    Route::get('/rules/{rule}/edit', [AssignmentRuleController::class, 'edit'])->name('rules.edit');
    Route::put('/rules/{rule}', [AssignmentRuleController::class, 'update'])->name('rules.update');
    Route::delete('/rules/{rule}', [AssignmentRuleController::class, 'destroy'])->name('rules.destroy');
    Route::post('/rules/{rule}/move', [AssignmentRuleController::class, 'move'])->name('rules.move');

    Route::get('/reps/create', [RepController::class, 'create'])->name('reps.create');
    Route::post('/reps', [RepController::class, 'store'])->name('reps.store');
    Route::get('/reps/{rep}/edit', [RepController::class, 'edit'])->name('reps.edit');
    Route::put('/reps/{rep}', [RepController::class, 'update'])->name('reps.update');

    Route::get('/imports/create', [ImportController::class, 'create'])->name('imports.create');
    Route::post('/imports', [ImportController::class, 'store'])->name('imports.store');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/api-keys', [SettingsController::class, 'storeKey'])->name('settings.keys.store');
    Route::delete('/settings/api-keys/{apiKey}', [SettingsController::class, 'destroyKey'])->name('settings.keys.destroy');
});

Route::fallback(function (Request $request) {
    if ($request->is('api/*')) {
        return response()->json(['message' => 'Not found.'], 404);
    }

    return response()->view('errors.404', [], 404);
});
