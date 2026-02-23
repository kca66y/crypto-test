<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\TransactionController;

Route::prefix('crypto')->group(function () {
    // Account
    Route::get('/accounts/{userId}/{currency}/balance', [AccountController::class, 'balance']);

    // Transactions
    Route::post('/transactions/deposit-webhook', [TransactionController::class, 'depositWebhook']);
    Route::post('/transactions/withdraw', [TransactionController::class, 'withdrawHold']);
    Route::post('/transactions/{ref}/finalize', [TransactionController::class, 'finalizeWithdraw']);
});
