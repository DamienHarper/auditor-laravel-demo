<?php

use App\Http\Controllers\AuditHistoryController;
use Illuminate\Support\Facades\Route;

// Pages of the audit trail built in the application, read like the viewer: signed-in users only (gate viewAudit),
// logged by the access log of the viewer. Loaded by bootstrap/app.php with their middleware.

Route::get('history', AuditHistoryController::class)->name('history');
