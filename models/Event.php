<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Мероприятие афиши.
 *
 * @property int $id
 * @property string $name
 * @property int $type_id
 * @property string $event_date
 * @property string|null $location
 * @property string $status
 * @property string|null $description
 * @property string|null $image_path
 * @property string $created_at
 * @property string $updated_at
 *
 * @property EventType $type
 * @property Order[] $orders
 * @property Review[] $reviews
 */
class Event extends ActiveRecord
{
    public const STATUS_PLANNED = 'planned';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    /** @var float|null Средний рейтинг (заполняется запросом списка/карточки) */
    public $rating;
    /** @var int|null Количество отзывов (заполняется запросом) */
    public $reviews_count;
    /** @var int|null Количество активных броней (заполняется запросом) */
    public $orders_count;

    public static function tableName(): string
    {
        return '{{%events}}';
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_PLANNED,
            self::STATUS_ACTIVE,
            self::STATUS_CANCELLED,
            self::STATUS_COMPLETED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PLANNED => 'запланировано',
            self::STATUS_ACTIVE => 'активно',
            self::STATUS_CANCELLED => 'отменено',
            self::STATUS_COMPLETED => 'завершено',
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

    public function beforeValidate(): bool
    {
        if (is_string($this->event_date) && $this->event_date !== '') {
            $timestamp = strtotime($this->event_date);
            if ($timestamp !== false) {
                $this->event_date = date('Y-m-d H:i:s', $timestamp);
            }
        }
        if (is_string($this->status) && $this->status !== '') {
            $this->status = strtolower($this->status);
        }

        return parent::beforeValidate();
    }

    public function rules(): array
    {
        return [
            [['name', 'type_id', 'event_date', 'location'], 'required'],
            [['name'], 'string', 'min' => 2, 'max' => 150],
            [['description'], 'string', 'max' => 3000],
            [['type_id'], 'integer'],
            [['type_id'], 'exist', 'targetClass' => EventType::class, 'targetAttribute' => 'id', 'message' => 'Указанный тип мероприятия не существует.'],
            [['event_date'], 'date', 'format' => 'php:Y-m-d H:i:s', 'message' => 'Укажите корректную дату и время мероприятия.'],
            [['event_date'], 'validateFutureDate'],
            [['location'], 'string', 'max' => 200],
            [['status'], 'in', 'range' => self::statuses(), 'message' => 'Недопустимый статус мероприятия.'],
            [['status'], 'default', 'value' => self::STATUS_PLANNED],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'Идентификатор',
            'name' => 'Название',
            'type_id' => 'Тип мероприятия',
            'event_date' => 'Дата и время',
            'location' => 'Место проведения',
            'status' => 'Статус',
            'description' => 'Описание',
            'image_path' => 'Изображение',
        ];
    }

    public function fields(): array
    {
        return [
            'id',
            'name',
            'type_id',
            'type' => static function (self $model) {
                $type = $model->type;
                return $type === null ? null : ['id' => (int) $type->id, 'name' => $type->name];
            },
            'type_name' => static function (self $model) {
                $type = $model->type;
                return $type === null ? null : $type->name;
            },
            'event_date',
            'event_date_formatted' => static fn (self $model) => date('d.m.Y H:i', strtotime($model->event_date)),
            'location',
            'status',
            'status_label' => static fn (self $model) => self::statusLabels()[$model->status] ?? $model->status,
            'description',
            'image_path',
            'image_url' => static fn (self $model) => $model->getImageUrl(),
            'can_book' => static fn (self $model) => $model->canBook(),
            'rating' => static fn (self $model) => $model->rating !== null ? round((float) $model->rating, 2) : null,
            'reviews_count' => static fn (self $model) => (int) ($model->reviews_count ?? 0),
            'orders_count' => static fn (self $model) => (int) ($model->orders_count ?? 0),
            'created_at',
            'updated_at',
        ];
    }

    public function validateFutureDate(string $attribute): void
    {
        // Дату проверяем только у нового мероприятия или когда её меняют:
        // редактирование уже прошедшего мероприятия (описание, статус) остаётся доступным.
        if (!$this->isNewRecord && !$this->isAttributeChanged($attribute)) {
            return;
        }

        $timestamp = strtotime((string) $this->$attribute);
        if ($timestamp !== false && $timestamp <= time()) {
            $this->addError($attribute, 'Дата мероприятия должна быть в будущем.');
        }
    }

    public function canBook(): bool
    {
        return in_array($this->status, [self::STATUS_PLANNED, self::STATUS_ACTIVE], true)
            && strtotime($this->event_date) > time();
    }

    public function getImageUrl(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }
        return rtrim(\Yii::$app->request->hostInfo, '/') . '/' . ltrim($this->image_path, '/');
    }

    public function getType(): ActiveQuery
    {
        return $this->hasOne(EventType::class, ['id' => 'type_id']);
    }

    public function getOrders(): ActiveQuery
    {
        return $this->hasMany(Order::class, ['event_id' => 'id']);
    }

    public function getReviews(): ActiveQuery
    {
        return $this->hasMany(Review::class, ['event_id' => 'id']);
    }
}
