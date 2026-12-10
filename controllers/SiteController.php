<?php

namespace app\controllers;

use app\components\ApiException;
use Yii;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\Response;

/**
 * Справочный маршрут API и обработчик ошибок.
 */
class SiteController extends Controller
{
    public $enableCsrfValidation = false;

    /**
     * GET /api — справочная информация о сервисе.
     */
    public function actionIndex(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return [
            'code' => 200,
            'message' => 'API сервиса бронирования мероприятий «Чехорда»',
            'data' => [
                'name' => 'Чехорда REST API',
                'version' => '1.0.0',
                'base_url' => rtrim(Yii::$app->params['apiBaseUrl'], '/'),
                'server_time' => date(DATE_ATOM),
                'authentication' => 'Bearer-токен в заголовке Authorization, срок действия 24 часа',
                'formats' => ['application/json', 'multipart/form-data'],
                'endpoints' => $this->endpoints(),
            ],
        ];
    }

    /**
     * Обработчик ошибок приложения.
     *
     * @return array<string, mixed>
     */
    public function actionError(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $exception = Yii::$app->errorHandler->exception;

        if ($exception instanceof ApiException) {
            Yii::$app->response->statusCode = $exception->statusCode;
            $error = [
                'code' => $exception->statusCode,
                'message' => $exception->getMessage(),
            ];
            if ($exception->errors !== []) {
                $error['errors'] = $exception->errors;
            }

            return ['error' => $error];
        }

        $status = $exception instanceof HttpException ? $exception->statusCode : 500;
        $messages = [
            400 => 'Некорректный запрос',
            401 => 'Требуется авторизация',
            403 => 'Недостаточно прав для выполнения операции',
            404 => 'Запрашиваемый ресурс не найден',
            405 => 'Метод не поддерживается',
            409 => 'Конфликт данных',
            413 => 'Размер загружаемого файла превышает допустимый',
            422 => 'Ошибка валидации',
            429 => 'Слишком много запросов',
            500 => 'Внутренняя ошибка сервера',
        ];

        Yii::$app->response->statusCode = $status;

        $data = [
            'error' => [
                'code' => $status,
                'message' => $messages[$status] ?? 'Ошибка запроса',
            ],
        ];

        if (YII_DEBUG && $exception !== null) {
            $data['debug'] = [
                'type' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];
        }

        return $data;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function endpoints(): array
    {
        return [
            ['method' => 'GET', 'url' => '/', 'access' => 'guest', 'description' => 'Справочная информация об API'],
            ['method' => 'POST', 'url' => '/register', 'access' => 'guest', 'description' => 'Регистрация пользователя'],
            ['method' => 'POST', 'url' => '/login', 'access' => 'guest', 'description' => 'Вход, получение Bearer-токена'],
            ['method' => 'POST', 'url' => '/logout', 'access' => 'user', 'description' => 'Выход, аннулирование токена'],
            ['method' => 'GET', 'url' => '/verify-email?token=...', 'access' => 'guest', 'description' => 'Подтверждение email'],
            ['method' => 'POST', 'url' => '/resend-verification', 'access' => 'user', 'description' => 'Повторная отправка письма'],
            ['method' => 'POST', 'url' => '/forgot-password', 'access' => 'guest', 'description' => 'Запрос сброса пароля'],
            ['method' => 'POST', 'url' => '/reset-password', 'access' => 'guest', 'description' => 'Установка нового пароля'],
            ['method' => 'GET', 'url' => '/profile', 'access' => 'user', 'description' => 'Профиль пользователя'],
            ['method' => 'PUT', 'url' => '/profile', 'access' => 'user', 'description' => 'Изменение профиля'],
            ['method' => 'POST', 'url' => '/profile/photo', 'access' => 'user', 'description' => 'Загрузка фотографии профиля'],
            ['method' => 'DELETE', 'url' => '/profile/photo', 'access' => 'user', 'description' => 'Удаление фотографии профиля'],
            ['method' => 'GET', 'url' => '/event-types', 'access' => 'guest', 'description' => 'Список типов мероприятий'],
            ['method' => 'POST', 'url' => '/event-types', 'access' => 'admin', 'description' => 'Создание типа мероприятия'],
            ['method' => 'GET', 'url' => '/events', 'access' => 'guest', 'description' => 'Афиша с фильтрами и пагинацией'],
            ['method' => 'GET', 'url' => '/events/{id}', 'access' => 'guest', 'description' => 'Карточка мероприятия'],
            ['method' => 'POST', 'url' => '/events', 'access' => 'admin', 'description' => 'Создание мероприятия'],
            ['method' => 'PUT', 'url' => '/events/{id}', 'access' => 'admin', 'description' => 'Изменение мероприятия'],
            ['method' => 'DELETE', 'url' => '/events/{id}', 'access' => 'admin', 'description' => 'Удаление мероприятия'],
            ['method' => 'POST', 'url' => '/events/{id}/photo', 'access' => 'admin', 'description' => 'Загрузка изображения мероприятия'],
            ['method' => 'GET', 'url' => '/orders', 'access' => 'user', 'description' => 'Список бронирований'],
            ['method' => 'POST', 'url' => '/orders', 'access' => 'user', 'description' => 'Бронирование мероприятия'],
            ['method' => 'PATCH', 'url' => '/orders/{id}', 'access' => 'user', 'description' => 'Изменение статуса брони'],
            ['method' => 'DELETE', 'url' => '/orders/{id}', 'access' => 'admin', 'description' => 'Удаление брони'],
            ['method' => 'GET', 'url' => '/reviews', 'access' => 'guest', 'description' => 'Публичные отзывы'],
            ['method' => 'POST', 'url' => '/reviews', 'access' => 'user', 'description' => 'Добавление отзыва'],
            ['method' => 'PUT', 'url' => '/reviews/{id}', 'access' => 'user', 'description' => 'Изменение своего отзыва'],
            ['method' => 'DELETE', 'url' => '/reviews/{id}', 'access' => 'user', 'description' => 'Удаление отзыва'],
            ['method' => 'GET', 'url' => '/admin/stats', 'access' => 'admin', 'description' => 'Статистика системы'],
            ['method' => 'GET', 'url' => '/admin/users', 'access' => 'admin', 'description' => 'Список пользователей'],
        ];
    }
}
