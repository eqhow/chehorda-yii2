<?php

namespace app\models\forms;

use app\models\User;
use yii\base\Model;

/**
 * Форма регистрации.
 */
class RegisterForm extends Model
{
    public $name = '';
    public $login = '';
    public $password = '';
    public $password_repeat = '';
    public $agreement = false;

    public function rules(): array
    {
        return [
            [['name', 'login', 'password', 'password_repeat'], 'required', 'message' => 'Поле «{attribute}» обязательно для заполнения.'],
            [['name'], 'string', 'min' => 2, 'max' => 100, 'tooShort' => 'Имя должно содержать не менее 2 символов.', 'tooLong' => 'Имя должно содержать не более 100 символов.'],
            [['name'], 'match', 'pattern' => '/^[\p{L}\s\-]+$/u', 'message' => 'Имя может содержать только буквы, пробел и дефис.'],
            [['login'], 'filter', 'filter' => 'trim'],
            [['login'], 'email', 'message' => 'Укажите корректный адрес электронной почты.'],
            [['login'], 'string', 'max' => 150],
            [['login'], 'unique', 'targetClass' => User::class, 'targetAttribute' => 'login', 'message' => 'Пользователь с таким email уже зарегистрирован.'],
            [['password'], 'string', 'min' => 6, 'max' => 72, 'tooShort' => 'Пароль должен содержать не менее 6 символов.', 'tooLong' => 'Пароль должен содержать не более 72 символов.'],
            [['password'], 'match', 'pattern' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s]).{6,72}$/u', 'message' => 'Пароль должен содержать заглавную и строчную букву, цифру и специальный символ.'],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password', 'message' => 'Пароли не совпадают.'],
            [['agreement'], 'boolean'],
            [['agreement'], 'compare', 'compareValue' => true, 'message' => 'Необходимо согласие на обработку персональных данных.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Имя',
            'login' => 'Email',
            'password' => 'Пароль',
            'password_repeat' => 'Повтор пароля',
            'agreement' => 'Согласие на обработку персональных данных',
        ];
    }
}
