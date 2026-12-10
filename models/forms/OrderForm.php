<?php

namespace app\models\forms;

use yii\base\Model;

/**
 * Форма бронирования мероприятия.
 */
class OrderForm extends Model
{
    public $event_id;
    public $comment = '';

    public function rules(): array
    {
        return [
            [['event_id'], 'required', 'message' => 'Укажите мероприятие.'],
            [['event_id'], 'integer', 'message' => 'Идентификатор мероприятия должен быть целым числом.'],
            [['comment'], 'string', 'max' => 500, 'tooLong' => 'Комментарий должен содержать не более 500 символов.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'event_id' => 'Мероприятие',
            'comment' => 'Комментарий',
        ];
    }
}
