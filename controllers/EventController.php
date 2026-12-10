<?php

namespace app\controllers;

use app\models\Event;
use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\filters\auth\HttpBearerAuth;
use yii\web\UploadedFile;

/**
 * Афиша мероприятий и управление мероприятиями.
 */
class EventController extends FunctionController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'only' => ['create', 'update', 'delete', 'upload-photo', 'delete-photo'],
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $request = Yii::$app->request;
        $query = Event::find()->with('type');

        $typeId = $request->get('type_id');
        if ($typeId !== null && $typeId !== '') {
            if (!ctype_digit((string) $typeId)) {
                return $this->error(422, 'Ошибка валидации', ['type_id' => ['Параметр type_id должен быть целым числом.']]);
            }
            $query->andWhere(['type_id' => (int) $typeId]);
        }

        $status = $request->get('status');
        if ($status !== null && $status !== '') {
            if (!in_array($status, Event::statuses(), true)) {
                return $this->error(422, 'Ошибка валидации', ['status' => ['Недопустимый статус мероприятия.']]);
            }
            $query->andWhere(['status' => $status]);
        }

        $q = trim((string) $request->get('q', ''));
        if ($q !== '') {
            $query->andWhere(['or',
                ['like', 'name', $q],
                ['like', 'location', $q],
                ['like', 'description', $q],
            ]);
        }

        $dateFrom = (string) $request->get('date_from', '');
        if ($dateFrom !== '') {
            $timestamp = strtotime($dateFrom);
            if ($timestamp === false) {
                return $this->error(422, 'Ошибка валидации', ['date_from' => ['Некорректная дата.']]);
            }
            $query->andWhere(['>=', 'event_date', date('Y-m-d 00:00:00', $timestamp)]);
        }

        $dateTo = (string) $request->get('date_to', '');
        if ($dateTo !== '') {
            $timestamp = strtotime($dateTo);
            if ($timestamp === false) {
                return $this->error(422, 'Ошибка валидации', ['date_to' => ['Некорректная дата.']]);
            }
            $query->andWhere(['<=', 'event_date', date('Y-m-d 23:59:59', $timestamp)]);
        }

        $sort = (string) $request->get('sort', 'event_date');
        $descending = str_starts_with($sort, '-');
        $sortField = ltrim($sort, '-');
        if (!in_array($sortField, ['name', 'event_date', 'created_at'], true)) {
            return $this->error(422, 'Ошибка валидации', ['sort' => ['Допустимые поля сортировки: name, event_date, created_at.']]);
        }

        [$page, $perPage] = $this->pagination();
        $total = (int) (clone $query)->count();

        /** @var Event[] $items */
        $items = $query
            ->orderBy([$sortField => $descending ? SORT_DESC : SORT_ASC])
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->all();

        $this->fillStats($items);

        Yii::$app->response->headers->set('X-Total-Count', (string) $total);

        return $this->send(200, [
            'code' => 200,
            'count' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'items' => array_map(static fn (Event $event) => $event->toArray(), $items),
        ]);
    }

    public function actionView($id)
    {
        $model = Event::find()->where(['id' => (int) $id])->with('type')->one();
        if ($model === null) {
            return $this->error(404, 'Мероприятие не найдено.');
        }
        $this->fillStats([$model]);

        return $this->send(200, [
            'code' => 200,
            'data' => $model->toArray(),
        ]);
    }

    public function actionCreate()
    {
        $this->requireAdmin();

        $model = new Event();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }
        $model->save(false);

        return $this->send(201, [
            'code' => 201,
            'message' => 'Мероприятие создано',
            'data' => $model->toArray(),
        ]);
    }

    public function actionUpdate($id)
    {
        $this->requireAdmin();

        $model = Event::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Мероприятие не найдено.');
        }

        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }
        $model->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Мероприятие обновлено',
            'data' => $model->toArray(),
        ]);
    }

    public function actionDelete($id)
    {
        $this->requireAdmin();

        $model = Event::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Мероприятие не найдено.');
        }

        $this->deleteImage($model->image_path);
        $model->delete();

        return $this->send(204, null);
    }

    public function actionUploadPhoto($id)
    {
        $this->requireAdmin();

        $model = Event::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Мероприятие не найдено.');
        }

        $file = UploadedFile::getInstanceByName('photo');
        if ($file === null) {
            return $this->error(422, 'Файл не передан.', ['photo' => ['Выберите файл изображения в поле photo.']]);
        }

        $path = $this->saveImage($file, 'events');
        $this->deleteImage($model->image_path);
        $model->image_path = $path;
        $model->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Изображение мероприятия загружено',
            'data' => [
                'image_path' => $path,
                'image_url' => $this->fileUrl($path),
            ],
        ]);
    }

    public function actionDeletePhoto($id)
    {
        $this->requireAdmin();

        $model = Event::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Мероприятие не найдено.');
        }

        $this->deleteImage($model->image_path);
        $model->image_path = null;
        $model->save(false);

        return $this->send(204, null);
    }

    /**
     * Добавляет к мероприятиям рейтинг и количество отзывов/броней.
     *
     * @param Event[] $events
     */
    private function fillStats(array $events): void
    {
        if ($events === []) {
            return;
        }

        $ids = array_map(static fn (Event $event) => (int) $event->id, $events);

        $reviewStats = (new Query())
            ->select([
                'event_id',
                'rating' => new Expression('AVG([[rating]])'),
                'reviews_count' => new Expression('COUNT(*)'),
            ])
            ->from('{{%reviews}}')
            ->where(['event_id' => $ids])
            ->groupBy('event_id')
            ->indexBy('event_id')
            ->all();

        $orderStats = (new Query())
            ->select([
                'event_id',
                'orders_count' => new Expression('COUNT(*)'),
            ])
            ->from('{{%orders}}')
            ->where(['event_id' => $ids, 'status' => 'active'])
            ->groupBy('event_id')
            ->indexBy('event_id')
            ->all();

        foreach ($events as $event) {
            $event->rating = isset($reviewStats[$event->id]) ? (float) $reviewStats[$event->id]['rating'] : null;
            $event->reviews_count = isset($reviewStats[$event->id]) ? (int) $reviewStats[$event->id]['reviews_count'] : 0;
            $event->orders_count = isset($orderStats[$event->id]) ? (int) $orderStats[$event->id]['orders_count'] : 0;
        }
    }
}
