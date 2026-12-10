<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Отзыв о мероприятии.
 *
 * @property int $id
 * @property int $user_id
 * @property int $event_id
 * @property int $rating
 * @property string|null $comment
 * @property string $created_at
 * @property string $updated_at
 *
 * @property User $user
 * @property Event $event
 */
class Review extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%reviews}}';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class => [
                'class' => TimestampBehavior::class,
                'value' => static fn () => date('Y-m-d H:i:s'),
            ],
        ];
    }

    public function rules(): array
    {
        return [
            [['event_id', 'rating'], 'required'],
            [['event_id'], 'integer'],
            [['event_id'], 'exist', 'targetClass' => Event::class, 'targetAttribute' => 'id', 'message' => 'Указанное мероприятие не существует.'],
            [['rating'], 'integer', 'min' => 1, 'max' => 5, 'message' => 'Оценка должна быть целым числом от 1 до 5.'],
            [['comment'], 'string', 'max' => 500],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'Идентификатор',
            'user_id' => 'Пользователь',
            'event_id' => 'Мероприятие',
            'rating' => 'Оценка',
            'comment' => 'Комментарий',
            'created_at' => 'Дата создания',
        ];
    }

    public function fields(): array
    {
        return [
            'id',
            'user_id',
            'user' => static function (self $model) {
                $user = $model->user;
                if ($user === null) {
                    return null;
                }
                return [
                    'id' => (int) $user->id,
                    'name' => $user->name,
                ];
            },
            'event_id',
            'event' => static function (self $model) {
                $event = $model->event;
                if ($event === null) {
                    return null;
                }
                return [
                    'id' => (int) $event->id,
                    'name' => $event->name,
                    'event_date' => $event->event_date,
                ];
            },
            'rating' => static fn (self $model) => (int) $model->rating,
            'comment',
            'created_at',
            'updated_at',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getEvent(): ActiveQuery
    {
        return $this->hasOne(Event::class, ['id' => 'event_id']);
    }
}
