<?php

namespace app\models\forms;

use yii\base\Model;

/**
 * Запрос на восстановление пароля.
 */
class PasswordResetRequestForm extends Model
{
    public $email = '';

    public function rules(): array
    {
        return [
            [['email'], 'required', 'message' => 'Укажите email.'],
            [['email'], 'filter', 'filter' => 'trim'],
            [['email'], 'email', 'message' => 'Укажите корректный адрес электронной почты.'],
        ];
    }

    public function attributeLabels(): array
    {
        return ['email' => 'Email'];
    }
}
