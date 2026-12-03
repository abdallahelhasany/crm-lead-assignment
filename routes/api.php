<?php

use App\Http\Controllers\Api\LeadController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth.api-key', 'throttle:60,1'])->prefix('v1')->group(function (): void {
    Route::post('/leads', [LeadController::class, 'store'])->name('api.leads.store');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('api.leads.show');
});
