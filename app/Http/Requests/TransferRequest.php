<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class TransferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from_user_id' => ['required', 'integer', 'exists:users,id', 'different:to_user_id'],
            'to_user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'from_user_id.required' => 'ID отправителя обязателен',
            'from_user_id.integer' => 'ID отправителя должен быть числом',
            'from_user_id.exists' => 'Отправитель не найден',
            'from_user_id.different' => 'Нельзя переводить самому себе',
            'to_user_id.required' => 'ID получателя обязателен',
            'to_user_id.integer' => 'ID получателя должен быть числом',
            'to_user_id.exists' => 'Получатель не найден',
            'amount.required' => 'Сумма обязательна',
            'amount.numeric' => 'Сумма должна быть числом',
            'amount.min' => 'Сумма должна быть больше 0',
            'amount.max' => 'Сумма слишком большая',
            'comment.string' => 'Комментарий должен быть строкой',
            'comment.max' => 'Комментарий слишком длинный',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param Validator $validator
     * @return void
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}



