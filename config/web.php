<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'chehorda-api',
    'name' => 'Чехорда — бронирование мероприятий',
    'language' => 'ru-RU',
    'timeZone' => 'Europe/Moscow',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'container' => [
        'singletons' => [
            \yii\mail\MailerInterface::class => [
                'class' => \yii\symfonymailer\Mailer::class,
                // В учебном проекте письма складываются в runtime/mail.
                // Для реальной отправки установите useFileTransport => false.
                'useFileTransport' => true,
                'viewPath' => '@app/mail',
            ],
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
        '@uploads' => '@app/api/uploads',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'chehorda-rest-api-secret-2026',
            // Приложение развёрнуто в подкаталоге api, публично доступно
            // по адресу /api (например /api/events).
            'baseUrl' => '/api',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => \yii\web\JsonParser::class,
            ],
        ],
        'response' => [
            'format' => \yii\web\Response::FORMAT_JSON,
            'charset' => 'UTF-8',
            'on beforeSend' => function ($event) {
                /** @var \yii\web\Response $response */
                $response = $event->sender;
                if ($response->statusCode < 400) {
                    return;
                }
                if (is_array($response->data) && isset($response->data['error'])) {
                    return;
                }

                $messages = [
                    400 => 'Некорректный запрос',
                    401 => 'Требуется авторизация',
                    403 => 'Недостаточно прав для выполнения операции',
                    404 => 'Запрашиваемый ресурс не найден',
                    405 => 'Метод не поддерживается',
                    409 => 'Конфликт данных',
                    413 => 'Размер загружаемого файла превышает допустимый',
                    415 => 'Неподдерживаемый тип данных',
                    422 => 'Ошибка валидации',
                    429 => 'Слишком много запросов',
                    500 => 'Внутренняя ошибка сервера',
                ];
                $status = $response->statusCode;
                $error = [
                    'code' => $status,
                    'message' => $messages[$status] ?? 'Ошибка запроса',
                ];

                if ($status === 422 && is_array($response->data) && !empty($response->data['errors'])) {
                    $error['errors'] = $response->data['errors'];
                }

                $response->data = ['error' => $error];
            },
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'user' => [
            'identityClass' => \app\models\User::class,
            'enableSession' => false,
            'enableAutoLogin' => false,
            'loginUrl' => null,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => \yii\mail\MailerInterface::class,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                    'logVars' => [],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'enableStrictParsing' => true,
            'showScriptName' => false,
            'rules' => [
                '' => 'site/index',

                // Аутентификация
                'POST register' => 'auth/register',
                'POST login' => 'auth/login',
                'POST logout' => 'auth/logout',
                'GET verify-email' => 'auth/verify-email',
                'POST resend-verification' => 'auth/resend-verification',
                'POST forgot-password' => 'auth/forgot-password',
                'POST reset-password' => 'auth/reset-password',

                // Профиль
                'GET profile' => 'profile/view',
                'PUT,PATCH profile' => 'profile/update',
                'POST profile/photo' => 'profile/upload-photo',
                'DELETE profile/photo' => 'profile/delete-photo',

                // Типы мероприятий
                'GET event-types' => 'event-type/index',
                'POST event-types' => 'event-type/create',
                'GET event-types/<id:\d+>' => 'event-type/view',
                'PUT,PATCH event-types/<id:\d+>' => 'event-type/update',
                'DELETE event-types/<id:\d+>' => 'event-type/delete',

                // Мероприятия
                'GET events' => 'event/index',
                'POST events' => 'event/create',
                'GET events/<id:\d+>' => 'event/view',
                'PUT,PATCH events/<id:\d+>' => 'event/update',
                'DELETE events/<id:\d+>' => 'event/delete',
                'POST events/<id:\d+>/photo' => 'event/upload-photo',
                'DELETE events/<id:\d+>/photo' => 'event/delete-photo',
                'GET events/<id:\d+>/reviews' => 'review/by-event',

                // Бронирования
                'GET orders' => 'order/index',
                'POST orders' => 'order/create',
                'GET orders/<id:\d+>' => 'order/view',
                'PUT,PATCH orders/<id:\d+>' => 'order/update',
                'DELETE orders/<id:\d+>' => 'order/delete',

                // Отзывы
                'GET reviews' => 'review/index',
                'POST reviews' => 'review/create',
                'GET reviews/<id:\d+>' => 'review/view',
                'PUT,PATCH reviews/<id:\d+>' => 'review/update',
                'DELETE reviews/<id:\d+>' => 'review/delete',

                // Администрирование
                'GET admin/stats' => 'admin/stats',
                'GET admin/users' => 'admin/users',
                'PATCH admin/users/<id:\d+>' => 'admin/update-user',
            ],
        ],
    ],
    'params' => $params,
];

return $config;
