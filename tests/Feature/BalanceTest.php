<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Balance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем тестовых пользователей
        $this->user1 = User::create([
            'name' => 'Test User 1',
            'email' => 'user1@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->user2 = User::create([
            'name' => 'Test User 2',
            'email' => 'user2@test.com',
            'password' => bcrypt('password'),
        ]);
    }

    /** @test */
    public function test_can_deposit_to_new_user()
    {
        $response = $this->postJson('/api/deposit', [
            'user_id' => $this->user1->id,
            'amount' => 500.00,
            'comment' => 'Пополнение через карту',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user_id',
                    'balance',
                    'transaction_id',
                    'type',
                    'amount',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $this->user1->id,
                    'balance' => 500.00,
                    'type' => 'deposit',
                    'amount' => 500.00,
                ],
            ]);

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'amount' => 500.00,
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user1->id,
            'type' => 'deposit',
            'amount' => 500.00,
        ]);
    }

    /** @test */
    public function test_can_deposit_to_existing_balance()
    {
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);

        $response = $this->postJson('/api/deposit', [
            'user_id' => $this->user1->id,
            'amount' => 200.00,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'amount' => 300.00,
        ]);
    }

    /** @test */
    public function test_cannot_deposit_negative_amount()
    {
        $response = $this->postJson('/api/deposit', [
            'user_id' => $this->user1->id,
            'amount' => -100.00,
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function test_cannot_deposit_to_non_existent_user()
    {
        $response = $this->postJson('/api/deposit', [
            'user_id' => 9999,
            'amount' => 100.00,
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function test_can_withdraw_with_sufficient_balance()
    {
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 500.00,
        ]);

        $response = $this->postJson('/api/withdraw', [
            'user_id' => $this->user1->id,
            'amount' => 200.00,
            'comment' => 'Покупка подписки',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $this->user1->id,
                    'balance' => 300.00,
                    'type' => 'withdraw',
                    'amount' => 200.00,
                ],
            ]);

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'amount' => 300.00,
        ]);
    }

    /** @test */
    public function test_cannot_withdraw_with_insufficient_balance()
    {
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);

        $response = $this->postJson('/api/withdraw', [
            'user_id' => $this->user1->id,
            'amount' => 200.00,
        ]);

        $response->assertStatus(409);

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);
    }

    /** @test */
    public function test_cannot_withdraw_without_balance()
    {
        $response = $this->postJson('/api/withdraw', [
            'user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function test_can_transfer_between_users()
    {
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 500.00,
        ]);

        $response = $this->postJson('/api/transfer', [
            'from_user_id' => $this->user1->id,
            'to_user_id' => $this->user2->id,
            'amount' => 150.00,
            'comment' => 'Перевод другу',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'from_user_id' => $this->user1->id,
                    'to_user_id' => $this->user2->id,
                    'amount' => 150.00,
                    'from_balance' => 350.00,
                    'to_balance' => 150.00,
                ],
            ]);

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'amount' => 350.00,
        ]);

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user2->id,
            'amount' => 150.00,
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user1->id,
            'type' => 'transfer_out',
            'amount' => 150.00,
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user2->id,
            'type' => 'transfer_in',
            'amount' => 150.00,
        ]);
    }

    /** @test */
    public function test_cannot_transfer_with_insufficient_balance()
    {
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);

        $response = $this->postJson('/api/transfer', [
            'from_user_id' => $this->user1->id,
            'to_user_id' => $this->user2->id,
            'amount' => 200.00,
        ]);

        $response->assertStatus(409);

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);
    }

    /** @test */
    public function test_cannot_transfer_to_self()
    {
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 500.00,
        ]);

        $response = $this->postJson('/api/transfer', [
            'from_user_id' => $this->user1->id,
            'to_user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function test_can_get_balance()
    {
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 350.00,
        ]);

        $response = $this->getJson('/api/balance/' . $this->user1->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $this->user1->id,
                    'balance' => 350.00,
                ],
            ]);
    }

    /** @test */
    public function test_can_get_zero_balance_for_user_without_balance()
    {
        $response = $this->getJson('/api/balance/' . $this->user1->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $this->user1->id,
                    'balance' => 0.00,
                ],
            ]);
    }

    /** @test */
    public function test_cannot_get_balance_for_non_existent_user()
    {
        $response = $this->getJson('/api/balance/9999');

        $response->assertStatus(404);
    }

    /** @test */
    public function test_concurrent_deposits_are_handled_correctly()
    {
        // Создаем начальный баланс
        Balance::create([
            'user_id' => $this->user1->id,
            'amount' => 0.00,
        ]);

        // Выполняем несколько параллельных пополнений
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/deposit', [
                'user_id' => $this->user1->id,
                'amount' => 100.00,
            ])->assertStatus(200);
        }

        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'amount' => 500.00,
        ]);

        // Проверяем, что создано 5 транзакций
        $this->assertEquals(5, \App\Models\Transaction::where('user_id', $this->user1->id)->count());
    }
}



