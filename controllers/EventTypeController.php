<?php

namespace app\controllers;

use app\models\Event;
use app\models\EventType;
use Yii;
use yii\filters\auth\HttpBearerAuth;

/**
 * Справочник типов мероприятий.
 */
class EventTypeController extends FunctionController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'only' => ['create', 'update', 'delete'],
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $items = EventType::find()
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->all();

        return $this->send(200, [
            'code' => 200,
            'count' => count($items),
            'items' => array_map(static fn (EventType $type) => $type->toArray(), $items),
        ]);
    }

    public function actionView($id)
    {
        $model = EventType::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Тип мероприятия не найден.');
        }

        return $this->send(200, [
            'code' => 200,
            'data' => $model->toArray(),
        ]);
    }

    public function actionCreate()
    {
        $this->requireAdmin();

        $model = new EventType();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }
        $model->save(false);

        return $this->send(201, [
            'code' => 201,
            'message' => 'Тип мероприятия создан',
            'data' => $model->toArray(),
        ]);
    }

    public function actionUpdate($id)
    {
        $this->requireAdmin();

        $model = EventType::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Тип мероприятия не найден.');
        }

        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }
        $model->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Тип мероприятия обновлён',
            'data' => $model->toArray(),
        ]);
    }

    public function actionDelete($id)
    {
        $this->requireAdmin();

        $model = EventType::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Тип мероприятия не найден.');
        }

        if (Event::find()->where(['type_id' => $model->id])->exists()) {
            return $this->error(409, 'Нельзя удалить тип мероприятия, к которому привязаны мероприятия.');
        }

        $model->delete();

        return $this->send(204, null);
    }
}
