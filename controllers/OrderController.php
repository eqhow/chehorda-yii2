<?php

namespace app\controllers;

use app\models\Event;
use app\models\forms\OrderForm;
use app\models\Order;
use Yii;
use yii\filters\auth\HttpBearerAuth;

/**
 * Бронирование мероприятий.
 */
class OrderController extends FunctionController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $request = Yii::$app->request;
        $query = Order::find()->with(['event', 'user']);

        if (!$user->isAdmin()) {
            $query->andWhere(['user_id' => $user->id]);
        } else {
            $userId = $request->get('user_id');
            if ($userId !== null && $userId !== '') {
                $query->andWhere(['user_id' => (int) $userId]);
            }
        }

        $eventId = $request->get('event_id');
        if ($eventId !== null && $eventId !== '') {
            $query->andWhere(['event_id' => (int) $eventId]);
        }

        $status = $request->get('status');
        if ($status !== null && $status !== '') {
            if (!in_array($status, Order::statuses(), true)) {
                return $this->error(422, 'Ошибка валидации', ['status' => ['Недопустимый статус бронирования.']]);
            }
            $query->andWhere(['status' => $status]);
        }

        [$page, $perPage] = $this->pagination();
        $total = (int) (clone $query)->count();

        /** @var Order[] $items */
        $items = $query
            ->orderBy(['order_date' => SORT_DESC, 'id' => SORT_DESC])
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->all();

        Yii::$app->response->headers->set('X-Total-Count', (string) $total);

        return $this->send(200, [
            'code' => 200,
            'count' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'items' => array_map(static fn (Order $order) => $order->toArray(), $items),
        ]);
    }

    public function actionView($id)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $model = Order::find()->where(['id' => (int) $id])->with(['event', 'user'])->one();
        if ($model === null) {
            return $this->error(404, 'Бронирование не найдено.');
        }
        if (!$user->isAdmin() && (int) $model->user_id !== (int) $user->id) {
            return $this->error(403, 'Недостаточно прав для просмотра этого бронирования.');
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
            return $this->error(403, 'Для бронирования необходимо подтвердить адрес электронной почты.');
        }

        $model = new OrderForm();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        $event = Event::findOne((int) $model->event_id);
        if ($event === null) {
            return $this->error(422, 'Ошибка валидации', ['event_id' => ['Указанное мероприятие не существует.']]);
        }
        if (!$event->canBook()) {
            return $this->error(409, 'Мероприятие недоступно для бронирования.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $exists = Order::find()
                ->where([
                    'user_id' => $user->id,
                    'event_id' => $event->id,
                    'status' => Order::STATUS_ACTIVE,
                ])
                ->exists();

            if ($exists) {
                $transaction->rollBack();
                return $this->error(409, 'Вы уже забронировали это мероприятие.');
            }

            $order = new Order();
            $order->user_id = $user->id;
            $order->event_id = $event->id;
            $order->status = Order::STATUS_ACTIVE;
            $order->comment = $model->comment;
            $order->order_date = date('Y-m-d H:i:s');
            $order->save(false);

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            throw $e;
        }

        return $this->send(201, [
            'code' => 201,
            'message' => 'Бронирование создано',
            'data' => $order->toArray(),
        ]);
    }

    public function actionUpdate($id)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $model = Order::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Бронирование не найдено.');
        }

        $isOwner = (int) $model->user_id === (int) $user->id;
        if (!$isOwner && !$user->isAdmin()) {
            return $this->error(403, 'Недостаточно прав для изменения этого бронирования.');
        }

        $data = Yii::$app->request->getBodyParams();
        $status = $data['status'] ?? null;
        if (!is_string($status) || !in_array($status, Order::statuses(), true)) {
            return $this->error(422, 'Ошибка валидации', ['status' => ['Укажите статус: active, cancelled или completed.']]);
        }

        if (!$user->isAdmin() && $status !== Order::STATUS_CANCELLED) {
            return $this->error(403, 'Пользователь может только отменить своё бронирование.');
        }

        $model->status = $status;
        $model->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Бронирование обновлено',
            'data' => $model->toArray(),
        ]);
    }

    public function actionDelete($id)
    {
        $this->requireAdmin();

        $model = Order::findOne((int) $id);
        if ($model === null) {
            return $this->error(404, 'Бронирование не найдено.');
        }

        $model->delete();

        return $this->send(204, null);
    }
}
