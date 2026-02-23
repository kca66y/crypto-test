<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['id' => 1]);
    }

    public function test_deposit_flow(): void
    {
        $this->postJson('/api/crypto/transactions/deposit-webhook', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'tx_hash' => 'tx1',
            'amount' => 1000,
            'confirmations' => 0,
        ])->assertOk();

        $this->getJson('/api/crypto/accounts/'.$this->user->id.'/BTC/balance')
            ->assertJson([
                'available' => 0,
            ]);

        $this->postJson('/api/crypto/transactions/deposit-webhook', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'tx_hash' => 'tx1',
            'amount' => 1000,
            'confirmations' => 3,
        ])->assertOk();

        $this->getJson('/api/crypto/accounts/'.$this->user->id.'/BTC/balance')
            ->assertJson([
                'available' => 1000,
            ]);
    }

    public function test_withdraw_hold(): void
    {
        $this->postJson('/api/crypto/transactions/deposit-webhook', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'tx_hash' => 'tx2',
            'amount' => 1000,
            'confirmations' => 3,
        ]);

        $this->postJson('/api/crypto/transactions/withdraw', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'amount' => 400,
        ], [
            'Idempotency-Key' => 'w1',
        ])->assertOk();

        $this->getJson('/api/crypto/accounts/'.$this->user->id.'/BTC/balance')
            ->assertJson([
                'posted' => 1000,
                'reserved' => 400,
                'available' => 600,
            ]);
    }

    public function test_insufficient_funds(): void
    {
        $this->postJson('/api/crypto/transactions/withdraw', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'amount' => 9999,
        ], [
            'Idempotency-Key' => 'w2',
        ])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'error' => 'Insufficient funds',
            ]);
    }

    public function test_withdraw_idempotency(): void
    {
        $this->postJson('/api/crypto/transactions/deposit-webhook', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'tx_hash' => 'tx3',
            'amount' => 1000,
            'confirmations' => 3,
        ]);

        $headers = ['Idempotency-Key' => 'same-key'];

        $first = $this->postJson('/api/crypto/transactions/withdraw', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'amount' => 200,
        ], $headers)->json();

        $second = $this->postJson('/api/crypto/transactions/withdraw', [
            'user_id' => $this->user->id,
            'currency' => 'BTC',
            'amount' => 200,
        ], $headers)->json();

        $this->assertEquals($first['transaction_id'], $second['transaction_id']);
    }
}
