<?php

namespace App\Services;

use App\Models\Balance;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Exception;

class BalanceService
{
    /**
     * Пополнение баланса пользователя
     *
     * @param int $userId
     * @param float $amount
     * @param string|null $comment
     * @return array
     * @throws Exception
     */
    public function deposit(int $userId, float $amount, ?string $comment = null): array
    {
        if ($amount <= 0) {
            throw new Exception('Сумма должна быть больше нуля');
        }

        return DB::transaction(function () use ($userId, $amount, $comment) {
            // Проверяем существование пользователя
            $user = User::findOrFail($userId);

            // Получаем или создаем баланс
            $balance = Balance::firstOrCreate(
                ['user_id' => $userId],
                ['amount' => 0]
            );

            // Блокируем строку для обновления
            $balance = Balance::where('user_id', $userId)->lockForUpdate()->first();
            
            $balanceBefore = $balance->amount;
            $balance->amount += $amount;
            $balance->save();

            // Создаем запись транзакции
            $transaction = Transaction::create([
                'user_id' => $userId,
                'type' => 'deposit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balance->amount,
                'comment' => $comment,
            ]);

            return [
                'user_id' => $userId,
                'balance' => (float) $balance->amount,
                'transaction_id' => $transaction->id,
                'type' => 'deposit',
                'amount' => (float) $amount,
            ];
        });
    }

    /**
     * Списание средств с баланса
     *
     * @param int $userId
     * @param float $amount
     * @param string|null $comment
     * @return array
     * @throws Exception
     */
    public function withdraw(int $userId, float $amount, ?string $comment = null): array
    {
        if ($amount <= 0) {
            throw new Exception('Сумма должна быть больше нуля');
        }

        return DB::transaction(function () use ($userId, $amount, $comment) {
            // Проверяем существование пользователя
            $user = User::findOrFail($userId);

            // Получаем баланс с блокировкой
            $balance = Balance::where('user_id', $userId)->lockForUpdate()->first();

            if (!$balance) {
                throw new Exception('Баланс пользователя не найден');
            }

            if ($balance->amount < $amount) {
                throw new Exception('Недостаточно средств на балансе');
            }

            $balanceBefore = $balance->amount;
            $balance->amount -= $amount;
            $balance->save();

            // Создаем запись транзакции
            $transaction = Transaction::create([
                'user_id' => $userId,
                'type' => 'withdraw',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balance->amount,
                'comment' => $comment,
            ]);

            return [
                'user_id' => $userId,
                'balance' => (float) $balance->amount,
                'transaction_id' => $transaction->id,
                'type' => 'withdraw',
                'amount' => (float) $amount,
            ];
        });
    }

    /**
     * Перевод средств между пользователями
     *
     * @param int $fromUserId
     * @param int $toUserId
     * @param float $amount
     * @param string|null $comment
     * @return array
     * @throws Exception
     */
    public function transfer(int $fromUserId, int $toUserId, float $amount, ?string $comment = null): array
    {
        if ($amount <= 0) {
            throw new Exception('Сумма должна быть больше нуля');
        }

        if ($fromUserId === $toUserId) {
            throw new Exception('Невозможно перевести средства самому себе');
        }

        return DB::transaction(function () use ($fromUserId, $toUserId, $amount, $comment) {
            // Проверяем существование обоих пользователей
            $fromUser = User::findOrFail($fromUserId);
            $toUser = User::findOrFail($toUserId);

            // Получаем балансы с блокировкой (в правильном порядке для избежания deadlock)
            $balances = Balance::whereIn('user_id', [$fromUserId, $toUserId])
                ->orderBy('user_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('user_id');

            $fromBalance = $balances->get($fromUserId);
            
            if (!$fromBalance) {
                throw new Exception('Баланс отправителя не найден');
            }

            if ($fromBalance->amount < $amount) {
                throw new Exception('Недостаточно средств на балансе отправителя');
            }

            // Получаем или создаем баланс получателя
            $toBalance = $balances->get($toUserId);
            if (!$toBalance) {
                $toBalance = Balance::create([
                    'user_id' => $toUserId,
                    'amount' => 0,
                ]);
                $toBalance = Balance::where('user_id', $toUserId)->lockForUpdate()->first();
            }

            // Списываем с отправителя
            $fromBalanceBefore = $fromBalance->amount;
            $fromBalance->amount -= $amount;
            $fromBalance->save();

            // Зачисляем получателю
            $toBalanceBefore = $toBalance->amount;
            $toBalance->amount += $amount;
            $toBalance->save();

            // Создаем транзакции для обоих пользователей
            $fromTransaction = Transaction::create([
                'user_id' => $fromUserId,
                'type' => 'transfer_out',
                'amount' => $amount,
                'balance_before' => $fromBalanceBefore,
                'balance_after' => $fromBalance->amount,
                'related_user_id' => $toUserId,
                'comment' => $comment,
            ]);

            $toTransaction = Transaction::create([
                'user_id' => $toUserId,
                'type' => 'transfer_in',
                'amount' => $amount,
                'balance_before' => $toBalanceBefore,
                'balance_after' => $toBalance->amount,
                'related_user_id' => $fromUserId,
                'comment' => $comment,
            ]);

            return [
                'from_user_id' => $fromUserId,
                'to_user_id' => $toUserId,
                'amount' => (float) $amount,
                'from_balance' => (float) $fromBalance->amount,
                'to_balance' => (float) $toBalance->amount,
                'transaction_id' => $fromTransaction->id,
            ];
        });
    }

    /**
     * Получение баланса пользователя
     *
     * @param int $userId
     * @return array
     * @throws Exception
     */
    public function getBalance(int $userId): array
    {
        $user = User::findOrFail($userId);
        
        $balance = Balance::where('user_id', $userId)->first();

        return [
            'user_id' => $userId,
            'balance' => $balance ? (float) $balance->amount : 0.00,
        ];
    }
}



