<?php

namespace app\controllers;

use app\models\Event;
use app\models\forms\ReviewForm;
use app\models\Order;
use app\models\Review;
use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\filters\auth\HttpBearerAuth;

/**
 * Отзывы о мероприятиях.
 */
class ReviewController extends FunctionController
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
        $request = Yii::$app->request;
        $query = Review::find()->with(['user', 'event']);

        $eventId = $request->get('event_id');
        if ($eventId !== null && $eventId !== '') {
            $query->andWhere(['event_id' => (int) $eventId]);
        }

        $userId = $request->get('user_id');
        if ($userId !== null && $userId !== '') {
            $query->andWhere(['user_id' => (int) $userId]);
        }

        $rating = $request->get('rating');
        if ($rating !== null && $rating !== '') {
            $query->andWhere(['rating' => (int) $rating]);
        }

        $sort = (string) $request->get('sort', '-created_at');
        $descending = str_starts_with($sort, '-');
        $sortField = ltrim($sort, '-');
        if (!in_array($sortField, ['created_at', 'rating'], true)) {
            return $this->error(422, 'Ошибка валидации', ['sort' => ['Допустимые поля сортировки: created_at, rating.']]);
        }

        [$page, $perPage] = $this->pagination();
        $total = (int) (clone $query)->count();

        /** @var Review[] $items */
        $items = $query
            ->orderBy([$sortField => $descending ? SORT_DESC : SORT_ASC])
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->all();

        Yii::$app->response->headers->set('X-Total-Count', (string) $total);

        return $this->send(200, [
            'code' => 200,
            'count' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'items' => array_map(static fn (Review $review) => $review->toArray(), $items),
        ]);
    }

    public function actionByEvent($id)
    {
        $event = Event::findOne((int) $id);
        if ($event === null) {
            return $this->error(404, 'Мероприятие не найдено.');
        }

        $query = Review::find()->where(['event_id' => $event->id])->with(['user', 'event']);
        [$page, $perPage] = $this->pagination();
        $total = (int) (clone $query)->count();
        $items = $query
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->all();

        $average = (new Query())
            ->select(new Expression('AVG([[rating]])'))
            ->from('{{%reviews}}')
            ->where(['event_id' => $event->id])
            ->scalar();

        return $this->send(200, [
            'code' => 200,
            'event_id' => (int) $event->id,
            'count' => $total,
            'average_rating' => $average !== null ? round((float) $average, 2) : null,
            'page' => $page,
            'per_page' => $perPage,
            'items' => array_map(static fn (Review $review) => $review->toArray(), $items),
        ]);
    }

    public function actionView($id)
    {
        $model = Review::find()->where(['id' => (int) $id])->with(['user', 'event'])->one();
        if ($model === null) {
            return $this->error(404, 'Отзыв не найден.');
        }

        return $this->send(200, [
            'code' => 200,
            'data' => $model->toArray(),
        ]);
    }

    public function actionCreate()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }
        if (!$user->isEmailVerified()) {
            return $this->error(403, 'Для добавления отзыва необходимо подтвердить адрес электронной почты.');
        }

        $model = new ReviewForm();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        $event = Event::findOne((int) $model->event_id);
        if ($event === null) {
            return $this->error(422, 'Ошибка валидации', ['event_id' => ['Указанное мероприятие не существует.']]);
        }

        $hasOrder = Order::find()
            ->where([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'status' => [Order::STATUS_ACTIVE, Order::STATUS_COMPLETED],
            ])
            ->exists();
        if (!$hasOrder) {
            return $this->error(403, 'Оставить отзыв можно только о мероприятии, которое вы бронировали.');
        }

        $exists = Review::find()->where(['user_id' => $user->id, 'event_id' => $event->id])->exists();
        if ($exists) {
            return $this->error(409, 'Вы уже оставили отзыв об этом мероприятии.');
        }

        $review = new Review();
        $review->user_id = $user->id;
        $review->event_id = $event->id;
        $review->rating = (int) $model->rating;
        $review->comment = $model->comment;
        $review->save(false);

        return $this->send(201, [
            'code' => 201,
            'message' => 'Отзыв добавлен',
            'data' => $review->toArray(),
        ]);
    }

    public function actionUpdate($id)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $review = Review::findOne((int) $id);
        if ($review === null) {
            return $this->error(404, 'Отзыв не найден.');
        }
        if ((int) $review->user_id !== (int) $user->id) {
            return $this->error(403, 'Недостаточно прав для изменения этого отзыва.');
        }

        $model = new ReviewForm();
        $model->event_id = $review->event_id;
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        $review->rating = (int) $model->rating;
        $review->comment = $model->comment;
        $review->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Отзыв обновлён',
            'data' => $review->toArray(),
        ]);
    }

    public function actionDelete($id)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $review = Review::findOne((int) $id);
        if ($review === null) {
            return $this->error(404, 'Отзыв не найден.');
        }
        if ((int) $review->user_id !== (int) $user->id && !$user->isAdmin()) {
            return $this->error(403, 'Недостаточно прав для удаления этого отзыва.');
        }

        $review->delete();

        return $this->send(204, null);
    }
}
