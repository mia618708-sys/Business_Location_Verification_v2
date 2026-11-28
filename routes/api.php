<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeletedUserController;
use App\Http\Controllers\Api\DuplicateController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\ExtensionPairingController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\OfficerController;
use App\Http\Controllers\Api\SearchAssistantBridgeController;
use App\Http\Controllers\Api\SlsController;
use App\Http\Controllers\Api\UserActivationController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserPasswordController;
use App\Http\Controllers\Api\VerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Health Check
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'ok',
                'app' => config('app.name'),
                'timestamp' => now()->toIso8601String(),
                'version' => '1.0.0',
            ],
            'meta' => [],
            'errors' => [],
        ]);
    });

    // Public / Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::middleware(['auth:sanctum'])->post('/logout', [AuthController::class, 'logout']);
        Route::middleware(['auth:sanctum', 'active'])->get('/me', [AuthController::class, 'me']);
    });

    Route::post('/search-assistant/pairings/exchange', [ExtensionPairingController::class, 'exchange'])
        ->middleware('throttle:10,1');

    // Protected API Endpoints
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        // Dashboard
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

        Route::prefix('search-assistant')->group(function () {
            Route::get('/script', [SearchAssistantBridgeController::class, 'downloadUserscript']);
            Route::get('/download-extension-zip', [SearchAssistantBridgeController::class, 'downloadExtensionZip']);
        });

        Route::middleware('permission:scraping.run')->group(function (): void {
            Route::get('/search-assistant/queue-preview', [SearchAssistantBridgeController::class, 'previewQueue']);
            Route::get('/search-assistant/workers', [SearchAssistantBridgeController::class, 'workers']);
            Route::get('/search-assistant/workers/{workerId}/batch', [SearchAssistantBridgeController::class, 'workerBatch']);
            Route::post('/search-assistant/workers/{workerId}/command', [SearchAssistantBridgeController::class, 'sendWorkerCommand']);
            Route::get('/search-assistant/pairings', [ExtensionPairingController::class, 'index']);
            Route::post('/search-assistant/pairings', [ExtensionPairingController::class, 'store']);
            Route::delete('/search-assistant/pairings/{pairing}', [ExtensionPairingController::class, 'destroy']);
        });

        Route::middleware(['extension.token', 'permission:scraping.run'])->group(function (): void {
            Route::get('/search-assistant/queue', [SearchAssistantBridgeController::class, 'getQueue']);
            Route::get('/search-assistant/my-batch', [SearchAssistantBridgeController::class, 'myBatch']);
            Route::get('/search-assistant/poll-command', [SearchAssistantBridgeController::class, 'pollCommand']);
            Route::post('/search-assistant/release-lock', [SearchAssistantBridgeController::class, 'releaseLock']);
            Route::post('/search-assistant/report-no-coord', [SearchAssistantBridgeController::class, 'reportNoCoord']);
            Route::post('/search-assistant/ingest', [SearchAssistantBridgeController::class, 'ingest']);
        });

        // Imports
        Route::middleware('permission:imports.manage')->group(function () {
            Route::get('/imports', [ImportController::class, 'index']);
            Route::post('/imports', [ImportController::class, 'store']);
            Route::get('/imports/{import}', [ImportController::class, 'show']);
            Route::get('/imports/{import}/rows', [ImportController::class, 'rows']);
            Route::post('/imports/{import}/commit', [ImportController::class, 'commit']);
            Route::post('/imports/{import}/cancel', [ImportController::class, 'cancel']);
        });

        // Businesses
        Route::middleware('permission:businesses.view')->group(function () {
            Route::get('/businesses', [BusinessController::class, 'index']);
            Route::get('/businesses/{business}', [BusinessController::class, 'show']);
        });
        Route::middleware('permission:businesses.update')->group(function () {
            Route::post('/businesses', [BusinessController::class, 'store']);
            Route::put('/businesses/{business}', [BusinessController::class, 'update']);
        });
        Route::middleware('permission:businesses.delete')->group(function () {
            Route::post('/businesses/bulk-delete', [BusinessController::class, 'bulkDestroy']);
            Route::delete('/businesses/{business}', [BusinessController::class, 'destroy']);
        });

        // Location Discovery & Confirmation
        Route::middleware('permission:scraping.run')->group(function () {
            Route::post('/businesses/{business}/location/search', [LocationController::class, 'searchSingle']);
            Route::post('/businesses/batch-search', [LocationController::class, 'batchSearch']);
        });
        Route::middleware('permission:businesses.update')->group(function () {
            Route::post('/businesses/{business}/candidates/{candidate}/confirm', [LocationController::class, 'confirmCandidate']);
            Route::post('/businesses/{business}/location/manual', [LocationController::class, 'setManualLocation']);
        });

        // Duplicate Management
        Route::middleware('permission:duplicates.manage')->group(function () {
            Route::get('/duplicates', [DuplicateController::class, 'index']);
            Route::post('/duplicates/scan', [DuplicateController::class, 'scan']);
            Route::get('/duplicates/bulk-summary', [DuplicateController::class, 'bulkSummary']);
            Route::post('/duplicates/bulk-merge', [DuplicateController::class, 'bulkMerge']);
            Route::get('/duplicates/{duplicate}', [DuplicateController::class, 'show']);
            Route::post('/duplicates/{duplicate}/confirm', [DuplicateController::class, 'confirm']);
            Route::post('/duplicates/{duplicate}/reject', [DuplicateController::class, 'reject']);
            Route::post('/duplicates/{duplicate}/merge', [DuplicateController::class, 'merge']);
        });

        // Field Verification
        Route::post('/businesses/{business}/verify', [VerificationController::class, 'verify'])
            ->middleware('permission:verification.submit');

        // Master SLS & Officers
        Route::get('/sls', [SlsController::class, 'index'])->middleware('permission:businesses.view');
        Route::middleware('permission:sls.manage')->group(function () {
            Route::post('/sls', [SlsController::class, 'store']);
            Route::get('/officers', [OfficerController::class, 'index']);
            Route::post('/officers', [OfficerController::class, 'store']);
            Route::post('/officers/{officer}/assign-sls', [OfficerController::class, 'assignSls']);
        });

        // Export
        Route::post('/exports', [ExportController::class, 'export'])->middleware('permission:businesses.view');

        // Leaderboard & Gamified Performance (Accessible to all authenticated users)
        Route::get('/leaderboard', [AuditLogController::class, 'userPerformance']);

        // Audit Logs (Admin / Supervisor)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');
        Route::get('/audit-logs/user-performance', [AuditLogController::class, 'userPerformance'])->middleware('permission:audit.view');

        Route::middleware('permission:users.manage')->group(function (): void {
            Route::apiResource('users', UserController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
            Route::post('/users/{user}/reset-password', UserPasswordController::class);
            Route::post('/users/{user}/activate', [UserActivationController::class, 'store']);
            Route::post('/users/{user}/deactivate', [UserActivationController::class, 'destroy']);
            Route::post('/users/{id}/restore', DeletedUserController::class);
        });
    });
});
