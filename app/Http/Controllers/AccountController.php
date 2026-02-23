<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    private function getAccount(int $userId, string $currency): Account
    {
        return Account::query()->firstOrCreate([
            'user_id' => $userId,
            'currency' => strtoupper($currency),
        ]);
    }

    public function balance(int $userId, string $currency): JsonResponse
    {
        $account = $this->getAccount($userId, $currency);

        $postedCredits = (int) DB::table('transactions')
            ->where('account_id', $account->id)
            ->where('status', 'posted')
            ->where('direction', 'credit')
            ->sum('amount');

        $postedDebits = (int) DB::table('transactions')
            ->where('account_id', $account->id)
            ->where('status', 'posted')
            ->where('direction', 'debit')
            ->sum('amount');

        $pendingDebits = (int) DB::table('transactions')
            ->where('account_id', $account->id)
            ->where('status', 'pending')
            ->where('direction', 'debit')
            ->sum('amount');

        $posted = $postedCredits - $postedDebits;

        return response()->json([
            'ok' => true,
            'currency' => $account->currency,
            'posted' => $posted,
            'reserved' => $pendingDebits,
            'available' => $posted - $pendingDebits,
        ]);
    }
}
