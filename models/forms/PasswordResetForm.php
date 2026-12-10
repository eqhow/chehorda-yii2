<?php

namespace app\models\forms;

use yii\base\Model;

/**
 * Установка нового пароля по токену.
 */
class PasswordResetForm extends Model
{
    public $token = '';
    public $email = '';
    public $password = '';
    public $password_repeat = '';

    public function rules(): array
    {
        return [
            [['token', 'password', 'password_repeat'], 'required', 'message' => 'Поле «{attribute}» обязательно для заполнения.'],
            [['token'], 'string', 'length' => 64, 'message' => 'Некорректный токен восстановления.'],
            [['password'], 'string', 'min' => 6, 'max' => 72, 'tooShort' => 'Пароль должен содержать не менее 6 символов.'],
            [['password'], 'match', 'pattern' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s]).{6,72}$/u', 'message' => 'Пароль должен содержать заглавную и строчную букву, цифру и специальный символ.'],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password', 'message' => 'Пароли не совпадают.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'token' => 'Токен',
            'password' => 'Новый пароль',
            'password_repeat' => 'Повтор пароля',
        ];
    }
}
