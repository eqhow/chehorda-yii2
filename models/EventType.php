<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Тип мероприятия (справочник).
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int $sort_order
 * @property string $created_at
 * @property string $updated_at
 *
 * @property Event[] $events
 */
class EventType extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%event_types}}';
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
            [['name'], 'required'],
            [['name'], 'string', 'min' => 2, 'max' => 100],
            [['name'], 'unique', 'message' => 'Тип мероприятия с таким названием уже существует.'],
            [['description'], 'string', 'max' => 1000],
            [['sort_order'], 'integer', 'min' => 0, 'max' => 1000],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'Идентификатор',
            'name' => 'Название',
            'description' => 'Описание',
            'sort_order' => 'Порядок сортировки',
        ];
    }

    public function fields(): array
    {
        return [
            'id',
            'name',
            'description',
            'sort_order' => static fn (self $model) => (int) $model->sort_order,
            'created_at',
            'updated_at',
        ];
    }

    public function getEvents(): ActiveQuery
    {
        return $this->hasMany(Event::class, ['type_id' => 'id']);
    }
}
