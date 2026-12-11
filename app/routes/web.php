<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\TotpController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransferReconcileController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\IncomePlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringChargeController;
use App\Http\Controllers\ScheduledController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\StatementImportController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Webhook del bot de Telegram (validado por secret token + chat_id, sin sesión)
Route::post('/telegram/webhook', \App\Http\Controllers\TelegramWebhookController::class)
    ->name('telegram.webhook');

Route::middleware(['auth', 'totp'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('accounts', AccountController::class);
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('sources', SourceController::class)->except('show');
    Route::resource('transactions', TransactionController::class)->except('show');
    Route::post('/transactions/{transaction}/duplicate', [TransactionController::class, 'duplicate'])->name('transactions.duplicate');
    Route::post('/transactions/reorder', [TransactionController::class, 'reorder'])->name('transactions.reorder');
    Route::patch('/transactions/{transaction}/unlink-recurring', [TransactionController::class, 'unlinkRecurring'])->name('transactions.unlink-recurring');
    Route::get('/transactions/create-modal', [TransactionController::class, 'createModal'])->name('transactions.create.modal');
    Route::get('/transactions/{transaction}/edit-modal', [TransactionController::class, 'editModal'])->name('transactions.edit.modal');
    Route::get('/accounts/{account}/adjust', [AccountController::class, 'adjustShow'])->name('accounts.adjust.show');
    Route::post('/accounts/{account}/adjust', [AccountController::class, 'adjustStore'])->name('accounts.adjust.store');
    Route::post('/accounts/{account}/import',          [StatementImportController::class, 'upload'])->name('accounts.import.upload');
    Route::get('/accounts/{account}/import/{token}',   [StatementImportController::class, 'review'])->name('accounts.import.review');
    Route::post('/accounts/{account}/import/{token}',  [StatementImportController::class, 'store'])->name('accounts.import.store');

    // Capturas de todas las cuentas a la vez
    Route::get('/import',                  [BulkImportController::class, 'create'])->name('import.create');
    Route::post('/import',                 [BulkImportController::class, 'start'])->name('import.start');
    Route::post('/import/{batch}/scan',    [BulkImportController::class, 'scan'])->name('import.scan');
    Route::post('/import/{batch}/assign',  [BulkImportController::class, 'assign'])->name('import.assign');
    Route::get('/import/{batch}',          [BulkImportController::class, 'review'])->name('import.review');
    Route::post('/import/{batch}',         [BulkImportController::class, 'store'])->name('import.store');
    Route::resource('recurring', RecurringChargeController::class)->except('show');
    Route::resource('income-plans', IncomePlanController::class)->except('show');
    Route::get('/income-plans/{incomePlan}/register',  [IncomePlanController::class, 'registerShow'])->name('income-plans.register.show');
    Route::post('/income-plans/{incomePlan}/register', [IncomePlanController::class, 'registerStore'])->name('income-plans.register.store');
    Route::post('/income-plans/{incomePlan}/toggle',   [IncomePlanController::class, 'toggle'])->name('income-plans.toggle');
    Route::post('/income-plans/{incomePlan}/duplicate', [IncomePlanController::class, 'duplicate'])->name('income-plans.duplicate');
    Route::get('/recurring/{recurring}/apply',  [RecurringChargeController::class, 'applyShow'])->name('recurring.apply.show');
    Route::post('/recurring/{recurring}/apply', [RecurringChargeController::class, 'applyStore'])->name('recurring.apply.store');
    Route::post('/recurring/{recurring}/toggle',    [RecurringChargeController::class, 'toggleActive'])->name('recurring.toggle');
    Route::post('/recurring/{recurring}/skip',      [RecurringChargeController::class, 'skip'])->name('recurring.skip');
    Route::get('/scheduled', [ScheduledController::class, 'index'])->name('scheduled.index');
    Route::get('/transfers/pending', [TransferReconcileController::class, 'index'])->name('transfers.pending');
    Route::post('/transfers/pending/auto', [TransferReconcileController::class, 'auto'])->name('transfers.pending.auto');
    Route::post('/transfers/pending/{transaction}', [TransferReconcileController::class, 'resolve'])->name('transfers.pending.resolve');

    Route::resource('goals', GoalController::class);
    Route::post('/goals/{goal}/contributions', [GoalController::class, 'contribute'])->name('goals.contribute');
    Route::delete('/goals/{goal}/contributions/{contribution}', [GoalController::class, 'destroyContribution'])->name('goals.contributions.destroy');
    Route::post('/goals/{goal}/complete', [GoalController::class, 'complete'])->name('goals.complete');
    Route::post('/goals/{goal}/reopen', [GoalController::class, 'reopen'])->name('goals.reopen');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::view('/more', 'pages.more.index')->name('more');
    Route::view('/settings', 'pages.settings.index')->name('settings');
});

Route::middleware('auth')->group(function () {
    Route::get('/totp/setup', [TotpController::class, 'setupShow'])->name('totp.setup');
    Route::post('/totp/setup', [TotpController::class, 'setupConfirm'])
        ->middleware('throttle:5,1')
        ->name('totp.setup.confirm');
    Route::get('/totp/challenge', [TotpController::class, 'challengeShow'])->name('totp.challenge');
    Route::post('/totp/challenge', [TotpController::class, 'challengeVerify'])
        ->middleware('throttle:5,1')
        ->name('totp.challenge.verify');
});

require __DIR__.'/auth.php';
