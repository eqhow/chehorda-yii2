<?php

namespace app\models\forms;

use yii\base\Model;

/**
 * Форма входа.
 */
class LoginForm extends Model
{
    public $login = '';
    public $password = '';

    public function rules(): array
    {
        return [
            [['login', 'password'], 'required', 'message' => 'Поле «{attribute}» обязательно для заполнения.'],
            [['login'], 'string', 'max' => 150],
            [['password'], 'string', 'max' => 72],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'login' => 'Email',
            'password' => 'Пароль',
        ];
    }
}
