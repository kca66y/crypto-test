<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransactionController extends Controller
{
    /**
     * @throws Throwable
     */
    public function depositWebhook(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'currency' => 'required|string|max:16',
            'tx_hash' => 'required|string|max:128',
            'amount' => 'required|integer|min:1',
            'confirmations' => 'required|integer|min:0',
        ]);

        $requiredConfirmations = 3;

        $account = $this->getAccount($data['user_id'], $data['currency']);
        $ref = 'deposit:'.$data['tx_hash'];

        $tx = DB::transaction(function () use ($account, $data, $ref, $requiredConfirmations) {

            $tx = Transaction::query()->firstOrCreate(
                ['account_id' => $account->id, 'ref' => $ref],
                [
                    'direction' => 'credit',
                    'amount' => (int) $data['amount'],
                    'status' => ((int) $data['confirmations'] >= $requiredConfirmations) ? 'posted' : 'pending',
                ]
            );

            if ((int) $data['confirmations'] >= $requiredConfirmations && $tx->status !== 'posted') {
                $tx->status = 'posted';
                $tx->save();
            }

            return $tx->fresh();
        });

        return response()->json([
            'ok' => true,
            'ref' => $ref,
            'status' => $tx->status,
        ]);
    }

    /**
     * @throws Throwable
     */
    public function withdrawHold(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'currency' => 'required|string|max:16',
            'amount' => 'required|integer|min:1',
        ]);

        $idem = $request->header('Idempotency-Key');
        if (! $idem) {
            return response()->json(['ok' => false, 'error' => 'Missing Idempotency-Key'], 422);
        }

        $account = $this->getAccount($data['user_id'], $data['currency']);

        try {
            $result = DB::transaction(function () use ($account, $data, $idem) {

                Account::query()->whereKey($account->id)->lockForUpdate()->first();

                $existing = Transaction::query()
                    ->where('account_id', $account->id)
                    ->where('idempotency_key', $idem)
                    ->first();

                if ($existing) {
                    return ['ref' => $existing->ref, 'status' => $existing->status, 'transaction_id' => $existing->id];
                }

                $amount = (int) $data['amount'];
                $available = $this->balanceAvailable($account->id);

                if ($available < $amount) {
                    throw new DomainException('insufficient_funds');
                }

                $ref = 'withdrawal:'.bin2hex(random_bytes(8));

                $tx = Transaction::query()->create([
                    'account_id' => $account->id,
                    'direction' => 'debit',
                    'amount' => $amount,
                    'status' => 'pending',
                    'ref' => $ref,
                    'idempotency_key' => $idem,
                ]);

                return ['ref' => $ref, 'status' => $tx->status, 'transaction_id' => $tx->id];
            });

        } catch (DomainException $e) {
            if ($e->getMessage() === 'insufficient_funds') {
                return response()->json(['ok' => false, 'error' => 'Insufficient funds'], 422);
            }

            report($e);

            return response()->json(['ok' => false, 'error' => 'Service unavailable'], 503);

        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'Service unavailable'], 503);
        }

        return response()->json(['ok' => true] + $result);
    }

    /**
     * @throws Throwable
     */
    public function finalizeWithdraw(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'currency' => 'required|string|max:16',
            'result' => 'required|in:posted,void',
        ]);

        $account = $this->getAccount($data['user_id'], $data['currency']);

        DB::transaction(static function () use ($account, $ref, $data) {
            $tx = Transaction::query()
                ->where('account_id', $account->id)
                ->where('ref', $ref)
                ->where('direction', 'debit')
                ->lockForUpdate()
                ->firstOrFail();

            if ($tx->status !== 'pending') {
                return;
            }

            $tx->status = $data['result'];
            $tx->save();
        });

        return response()->json(['ok' => true, 'ref' => $ref, 'result' => $data['result']]);
    }

    private function getAccount(int $userId, string $currency): Account
    {
        return Account::query()->firstOrCreate([
            'user_id' => $userId,
            'currency' => strtoupper($currency),
        ]);
    }

    private function balanceAvailable(int $accountId): int
    {
        $postedCredits = (int) DB::table('transactions')
            ->where('account_id', $accountId)->where('status', 'posted')->where('direction', 'credit')
            ->sum('amount');

        $postedDebits = (int) DB::table('transactions')
            ->where('account_id', $accountId)->where('status', 'posted')->where('direction', 'debit')
            ->sum('amount');

        $pendingDebits = (int) DB::table('transactions')
            ->where('account_id', $accountId)->where('status', 'pending')->where('direction', 'debit')
            ->sum('amount');

        return $postedCredits - $postedDebits - $pendingDebits;
    }
}
