<?php

namespace app\models\forms;

use yii\base\Model;

/**
 * Форма отзыва о мероприятии.
 */
class ReviewForm extends Model
{
    public $event_id;
    public $rating;
    public $comment = '';

    public function rules(): array
    {
        return [
            [['event_id', 'rating'], 'required', 'message' => 'Поле «{attribute}» обязательно для заполнения.'],
            [['event_id'], 'integer'],
            [['rating'], 'integer', 'min' => 1, 'max' => 5, 'message' => 'Оценка должна быть целым числом от 1 до 5.'],
            [['comment'], 'string', 'max' => 500, 'tooLong' => 'Комментарий должен содержать не более 500 символов.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'event_id' => 'Мероприятие',
            'rating' => 'Оценка',
            'comment' => 'Комментарий',
        ];
    }
}
