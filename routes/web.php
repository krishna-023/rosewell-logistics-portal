<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\DispatchImportController;
use App\Http\Controllers\GoogleSheetsController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'page'])->defaults('page', 'home')->name('home');
Route::get('/services', [SiteController::class, 'page'])->defaults('page', 'services')->name('services');
Route::get('/about', [SiteController::class, 'page'])->defaults('page', 'about')->name('about');
Route::get('/quote', [QuoteRequestController::class, 'create'])->name('quote.create');
Route::post('/quote', [QuoteRequestController::class, 'store'])->middleware('throttle:5,1')->name('quote.store');
Route::get('/contact', [SiteController::class, 'page'])->defaults('page', 'contact')->name('contact');

Route::middleware('guest')->prefix('dispatch')->name('dispatch.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
});

Route::middleware(['auth', 'role:admin,dispatcher'])->prefix('dispatch')->name('dispatch.')->group(function () {
    Route::get('/', [DispatchController::class, 'index'])->name('index');
    Route::get('/today', [DispatchController::class, 'today'])->name('today');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/loads/create', [DispatchController::class, 'create'])->name('loads.create');
    Route::post('/loads', [DispatchController::class, 'store'])->name('loads.store');
    Route::get('/loads/{load}/edit', [DispatchController::class, 'edit'])->name('loads.edit');
    Route::put('/loads/{load}', [DispatchController::class, 'update'])->name('loads.update');
    Route::patch('/loads/{load}/status', [DispatchController::class, 'updateStatus'])->name('loads.status');
    Route::patch('/loads/{load}/payment', [DispatchController::class, 'togglePaid'])->name('loads.payment');
    Route::post('/loads/{load}/copy', [DispatchController::class, 'copy'])->name('loads.copy');
    Route::delete('/loads/{load}', [DispatchController::class, 'destroy'])->name('loads.destroy');

    Route::post('/bulk/status', [DispatchController::class, 'bulkStatus'])->name('bulk.status');
    Route::post('/bulk/paid', [DispatchController::class, 'bulkPaid'])->name('bulk.paid');
    Route::post('/undo', [DispatchController::class, 'undo'])->name('undo');
    Route::get('/export.tsv', [DispatchController::class, 'exportTsv'])->name('export.tsv');
    Route::get('/export.csv', [DispatchController::class, 'exportCsv'])->name('export.csv');
    Route::get('/export.xlsx', [DispatchController::class, 'exportXlsx'])->name('export.xlsx');
});

Route::middleware(['auth', 'role:admin'])->prefix('dispatch')->name('dispatch.')->group(function () {
    Route::post('/bulk/delete', [DispatchController::class, 'bulkDelete'])->name('bulk.delete');
    Route::post('/clear-all', [DispatchController::class, 'clearAll'])->name('clear');

    Route::post('/import/paste', [DispatchImportController::class, 'paste'])->name('import.paste');
    Route::post('/import/file', [DispatchImportController::class, 'file'])->name('import.file');
    Route::post('/google/import', [GoogleSheetsController::class, 'import'])->name('google.import');
    Route::post('/google/export', [GoogleSheetsController::class, 'export'])->name('google.export');
    Route::get('/google/open', [GoogleSheetsController::class, 'open'])->name('google.open');

    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');
});

