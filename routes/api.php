<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\SiteController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->as('api.v1.')->group(function (): void {
    Route::post('auth/token', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('auth.token.store');

    Route::middleware(['auth:sanctum', 'idempotency'])->group(function (): void {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::delete('auth/token', [AuthController::class, 'destroy'])->name('auth.token.destroy');
        Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('areas', [\App\Http\Controllers\Api\V1\AreaController::class, 'index'])->name('areas.index');
        Route::get('sites', [SiteController::class, 'index'])->name('sites.index');
        Route::get('sites/{site:uuid}', [SiteController::class, 'show'])->name('sites.show');
        Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
        Route::get('assets/{asset:uuid}', [AssetController::class, 'show'])->name('assets.show');
        Route::get('service-types', [\App\Http\Controllers\Api\V1\ServiceTypeController::class, 'index'])->name('service-types.index');
        Route::get('service-requests', [\App\Http\Controllers\Api\V1\ServiceRequestController::class, 'index'])->name('service-requests.index');
        Route::post('service-requests', [\App\Http\Controllers\Api\V1\ServiceRequestController::class, 'store'])->name('service-requests.store');
        Route::get('service-requests/{request}', [\App\Http\Controllers\Api\V1\ServiceRequestController::class, 'show'])->name('service-requests.show');
        Route::get('work-orders', [\App\Http\Controllers\Api\V1\WorkOrderController::class, 'index'])->name('work-orders.index');
        Route::post('work-orders', [\App\Http\Controllers\Api\V1\WorkOrderController::class, 'store'])->name('work-orders.store');
        Route::get('work-orders/{workOrder}', [\App\Http\Controllers\Api\V1\WorkOrderController::class, 'show'])->name('work-orders.show');
        Route::patch('work-orders/{workOrder}/status', [\App\Http\Controllers\Api\V1\WorkOrderController::class, 'status'])->name('work-orders.status');
        Route::get('visits', [\App\Http\Controllers\Api\V1\VisitController::class, 'index'])->name('visits.index');
        Route::post('work-orders/{workOrder}/visits', [\App\Http\Controllers\Api\V1\VisitController::class, 'store'])->name('visits.store');
        Route::post('visits/{visit}/check-in', [\App\Http\Controllers\Api\V1\VisitController::class, 'checkIn'])->name('visits.check-in');
        Route::post('visits/{visit}/check-out', [\App\Http\Controllers\Api\V1\VisitController::class, 'checkOut'])->name('visits.check-out');
        Route::post('visits/{visit}/evidence', [\App\Http\Controllers\Api\V1\VisitController::class, 'evidence'])->name('visits.evidence');
        Route::get('attachments/{attachment}', [\App\Http\Controllers\EvidenceController::class, 'show'])->name('attachments.show');
        Route::get('invoices', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('schedule-batches', [\App\Http\Controllers\Api\V1\ScheduleController::class, 'index'])->name('schedule-batches.index');
        Route::post('schedule-batches', [\App\Http\Controllers\Api\V1\ScheduleController::class, 'run'])->name('schedule-batches.run');
        Route::get('schedule-batches/{batch}', [\App\Http\Controllers\Api\V1\ScheduleController::class, 'show'])->name('schedule-batches.show');
        Route::get('conflicts', [\App\Http\Controllers\Api\V1\ConflictController::class, 'index'])->name('conflicts.index');
        Route::get('conflicts/{conflict}', [\App\Http\Controllers\Api\V1\ConflictController::class, 'show'])->name('conflicts.show');
        Route::post('conflicts/{conflict}/resolve', [\App\Http\Controllers\Api\V1\ConflictController::class, 'resolve'])->name('conflicts.resolve');
        Route::post('work-order-assets/{workOrderAsset}/checklist-answers', [\App\Http\Controllers\Api\V1\ChecklistController::class, 'store'])->name('checklist-answers.store');
        Route::get('archive', [\App\Http\Controllers\Api\V1\ArchiveController::class, 'index'])->name('archive.index');
        Route::get('archive/{uuid}', [\App\Http\Controllers\Api\V1\ArchiveController::class, 'show'])->name('archive.show');
        Route::get('archive/{uuid}/attachments/{attachment}', [\App\Http\Controllers\Api\V1\ArchiveController::class, 'attachment'])->name('archive.attachments.show');
    });
});
