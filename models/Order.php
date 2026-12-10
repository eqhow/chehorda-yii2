<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Бронирование мероприятия.
 *
 * @property int $id
 * @property int $user_id
 * @property int $event_id
 * @property string $order_date
 * @property string $status
 * @property string|null $comment
 * @property string $created_at
 * @property string $updated_at
 *
 * @property User $user
 * @property Event $event
 */
class Order extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    public static function tableName(): string
    {
        return '{{%orders}}';
    }

    public static function statuses(): array
    {
        return [self::STATUS_ACTIVE, self::STATUS_CANCELLED, self::STATUS_COMPLETED];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_ACTIVE => 'активна',
            self::STATUS_CANCELLED => 'отменена',
            self::STATUS_COMPLETED => 'завершена',
        ];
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
            [['event_id'], 'required'],
            [['event_id'], 'integer'],
            [['event_id'], 'exist', 'targetClass' => Event::class, 'targetAttribute' => 'id', 'message' => 'Указанное мероприятие не существует.'],
            [['comment'], 'string', 'max' => 500],
            [['status'], 'in', 'range' => self::statuses(), 'message' => 'Недопустимый статус бронирования.'],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'Идентификатор',
            'user_id' => 'Пользователь',
            'event_id' => 'Мероприятие',
            'order_date' => 'Дата бронирования',
            'status' => 'Статус',
            'comment' => 'Комментарий',
        ];
    }

    public function fields(): array
    {
        return [
            'id',
            'user_id',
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
                    'location' => $event->location,
                    'status' => $event->status,
                ];
            },
            'user' => static function (self $model) {
                $user = $model->user;
                if ($user === null) {
                    return null;
                }
                return [
                    'id' => (int) $user->id,
                    'name' => $user->name,
                    'login' => $user->login,
                ];
            },
            'order_date',
            'status',
            'status_label' => static fn (self $model) => self::statusLabels()[$model->status] ?? $model->status,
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
