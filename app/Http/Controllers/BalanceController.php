<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepositRequest;
use App\Http\Requests\TransferRequest;
use App\Http\Requests\WithdrawRequest;
use App\Services\BalanceService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class BalanceController extends Controller
{
    protected BalanceService $balanceService;

    public function __construct(BalanceService $balanceService)
    {
        $this->balanceService = $balanceService;
    }

    /**
     * Пополнение баланса
     *
     * @param DepositRequest $request
     * @return JsonResponse
     */
    public function deposit(DepositRequest $request): JsonResponse
    {
        try {
            $result = $this->balanceService->deposit(
                $request->validated('user_id'),
                $request->validated('amount'),
                $request->validated('comment')
            );

            return response()->json([
                'success' => true,
                'message' => 'Средства успешно зачислены',
                'data' => $result,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Пользователь не найден',
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Списание средств
     *
     * @param WithdrawRequest $request
     * @return JsonResponse
     */
    public function withdraw(WithdrawRequest $request): JsonResponse
    {
        try {
            $result = $this->balanceService->withdraw(
                $request->validated('user_id'),
                $request->validated('amount'),
                $request->validated('comment')
            );

            return response()->json([
                'success' => true,
                'message' => 'Средства успешно списаны',
                'data' => $result,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Пользователь не найден',
            ], 404);
        } catch (Exception $e) {
            // Проверяем на недостаток средств
            if (str_contains($e->getMessage(), 'Недостаточно')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 409);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Перевод между пользователями
     *
     * @param TransferRequest $request
     * @return JsonResponse
     */
    public function transfer(TransferRequest $request): JsonResponse
    {
        try {
            $result = $this->balanceService->transfer(
                $request->validated('from_user_id'),
                $request->validated('to_user_id'),
                $request->validated('amount'),
                $request->validated('comment')
            );

            return response()->json([
                'success' => true,
                'message' => 'Перевод успешно выполнен',
                'data' => $result,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Один из пользователей не найден',
            ], 404);
        } catch (Exception $e) {
            // Проверяем на недостаток средств
            if (str_contains($e->getMessage(), 'Недостаточно')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 409);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Получение баланса пользователя
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function getBalance(int $userId): JsonResponse
    {
        try {
            $result = $this->balanceService->getBalance($userId);

            return response()->json([
                'success' => true,
                'data' => $result,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Пользователь не найден',
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}



