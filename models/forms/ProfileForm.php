<?php

namespace app\models\forms;

use app\models\User;
use yii\base\Model;

/**
 * Форма изменения профиля.
 */
class ProfileForm extends Model
{
    public $name = '';
    public $login = '';
    public ?User $user = null;

    public function rules(): array
    {
        return [
            [['name', 'login'], 'required', 'message' => 'Поле «{attribute}» обязательно для заполнения.'],
            [['name'], 'string', 'min' => 2, 'max' => 100],
            [['name'], 'match', 'pattern' => '/^[\p{L}\s\-]+$/u', 'message' => 'Имя может содержать только буквы, пробел и дефис.'],
            [['login'], 'filter', 'filter' => 'trim'],
            [['login'], 'email', 'message' => 'Укажите корректный адрес электронной почты.'],
            [['login'], 'string', 'max' => 150],
            [['login'], 'unique', 'targetClass' => User::class, 'targetAttribute' => 'login', 'filter' => function ($query) {
                if ($this->user !== null) {
                    $query->andWhere(['<>', 'id', $this->user->id]);
                }
            }, 'message' => 'Пользователь с таким email уже зарегистрирован.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Имя',
            'login' => 'Email',
        ];
    }
}
