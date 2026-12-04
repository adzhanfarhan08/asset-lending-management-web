<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect('/dashboard')
        : redirect('/login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:30,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/assets', [AssetController::class, 'index'])->middleware('can:assets.view')->name('assets.index');
    Route::post('/assets', [AssetController::class, 'store'])->middleware('can:assets.manage')->name('assets.store');
    Route::put('/assets/{asset}', [AssetController::class, 'update'])->middleware('can:assets.manage')->name('assets.update');
    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->middleware('can:assets.manage')->name('assets.destroy');

    Route::get('/loans', [LoanController::class, 'index'])->middleware('can:loans.request')->name('loans.index');
    Route::post('/loans', [LoanController::class, 'store'])->middleware('can:loans.request')->name('loans.store');
    Route::post('/loans/{loan}/return', [LoanController::class, 'returnAsset'])->middleware('can:loans.return')->name('loans.return');
    Route::post('/loans/{loan}/extension', [LoanController::class, 'requestExtension'])->middleware('can:loans.request')->name('loans.extension');
    Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel'])->middleware('can:loans.request')->name('loans.cancel');

    Route::get('/approvals', [ApprovalController::class, 'index'])->middleware('can:loans.approve')->name('approvals.index');
    Route::post('/approvals/{loan}/approve', [ApprovalController::class, 'approve'])->middleware('can:loans.approve')->name('approvals.approve');
    Route::post('/approvals/{loan}/reject', [ApprovalController::class, 'reject'])->middleware('can:loans.approve')->name('approvals.reject');
    Route::post('/approvals/{loan}/extension/approve', [ApprovalController::class, 'approveExtension'])->middleware('can:loans.approve')->name('approvals.extension.approve');
    Route::post('/approvals/{loan}/extension/reject', [ApprovalController::class, 'rejectExtension'])->middleware('can:loans.approve')->name('approvals.extension.reject');

    Route::get('/reports', [ReportController::class, 'index'])->middleware('can:reports.view')->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->middleware(['can:reports.view', 'throttle:20,1'])->name('reports.export');
});
