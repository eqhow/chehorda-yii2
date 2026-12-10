<?php

namespace app\controllers;

use app\models\Event;
use app\models\Order;
use app\models\Review;
use app\models\User;
use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\filters\auth\HttpBearerAuth;

/**
 * Административная статистика и управление пользователями.
 */
class AdminController extends FunctionController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];

        return $behaviors;
    }

    public function actionStats()
    {
        $this->requireAdmin();

        $eventsByStatus = (new Query())
            ->select(['status', 'count' => new Expression('COUNT(*)')])
            ->from('{{%events}}')
            ->groupBy('status')
            ->indexBy('status')
            ->all();

        $ordersByStatus = (new Query())
            ->select(['status', 'count' => new Expression('COUNT(*)')])
            ->from('{{%orders}}')
            ->groupBy('status')
            ->indexBy('status')
            ->all();

        $averageRating = (new Query())
            ->select(new Expression('AVG([[rating]])'))
            ->from('{{%reviews}}')
            ->scalar();

        $topEvents = (new Query())
            ->select([
                'e.id',
                'e.name',
                'e.event_date',
                'orders_count' => new Expression('COUNT(o.id)'),
            ])
            ->from(['e' => '{{%events}}'])
            ->leftJoin(['o' => '{{%orders}}'], 'o.event_id = e.id AND o.status = :active', [':active' => Order::STATUS_ACTIVE])
            ->groupBy(['e.id', 'e.name', 'e.event_date'])
            ->orderBy(['orders_count' => SORT_DESC, 'e.event_date' => SORT_ASC])
            ->limit(5)
            ->all();

        return $this->send(200, [
            'code' => 200,
            'data' => [
                'users' => [
                    'total' => (int) User::find()->count(),
                    'verified' => (int) User::find()->where(['email_verified' => 1])->count(),
                    'admins' => (int) User::find()->where(['is_admin' => 1])->count(),
                ],
                'events' => [
                    'total' => (int) Event::find()->count(),
                    'upcoming' => (int) Event::find()
                        ->where(['>=', 'event_date', date('Y-m-d H:i:s')])
                        ->andWhere(['status' => [Event::STATUS_PLANNED, Event::STATUS_ACTIVE]])
                        ->count(),
                    'by_status' => array_map(static fn ($row) => (int) $row['count'], $eventsByStatus),
                ],
                'orders' => [
                    'total' => (int) Order::find()->count(),
                    'active' => (int) Order::find()->where(['status' => Order::STATUS_ACTIVE])->count(),
                    'by_status' => array_map(static fn ($row) => (int) $row['count'], $ordersByStatus),
                ],
                'reviews' => [
                    'total' => (int) Review::find()->count(),
                    'average_rating' => $averageRating !== null ? round((float) $averageRating, 2) : null,
                ],
                'top_events' => array_map(static function ($row) {
                    return [
                        'id' => (int) $row['id'],
                        'name' => $row['name'],
                        'event_date' => $row['event_date'],
                        'orders_count' => (int) $row['orders_count'],
                    ];
                }, $topEvents),
            ],
        ]);
    }

    public function actionUsers()
    {
        $this->requireAdmin();

        $request = Yii::$app->request;
        $query = User::find();

        $q = trim((string) $request->get('q', ''));
        if ($q !== '') {
            $query->andWhere(['or', ['like', 'name', $q], ['like', 'login', $q]]);
        }

        $role = $request->get('role');
        if ($role === 'admin') {
            $query->andWhere(['is_admin' => 1]);
        } elseif ($role === 'user') {
            $query->andWhere(['is_admin' => 0]);
        }

        $verified = $request->get('email_verified');
        if ($verified !== null && $verified !== '') {
            $query->andWhere(['email_verified' => (int) (bool) $verified]);
        }

        [$page, $perPage] = $this->pagination();
        $total = (int) (clone $query)->count();
        $items = $query
            ->orderBy(['id' => SORT_ASC])
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->all();

        return $this->send(200, [
            'code' => 200,
            'count' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'items' => array_map(static fn (User $user) => $user->toArray(), $items),
        ]);
    }

    public function actionUpdateUser($id)
    {
        $admin = $this->requireAdmin();

        $user = User::findOne((int) $id);
        if ($user === null) {
            return $this->error(404, 'Пользователь не найден.');
        }

        $data = Yii::$app->request->getBodyParams();

        if (array_key_exists('is_admin', $data)) {
            $isAdmin = (int) (bool) $data['is_admin'];
            if ($user->id === $admin->id && $isAdmin === 0) {
                return $this->error(409, 'Нельзя снять права администратора с самого себя.');
            }
            $user->is_admin = $isAdmin;
        }

        if (array_key_exists('email_verified', $data)) {
            $user->email_verified = (int) (bool) $data['email_verified'];
            if ($user->email_verified === 1) {
                $user->email_token = null;
                $user->email_token_expires = null;
            }
        }

        $user->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Пользователь обновлён',
            'data' => $user->toArray(),
        ]);
    }
}
