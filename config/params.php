<?php

return [
    'adminEmail' => 'admin@chehorda.ru',
    'senderEmail' => 'no-reply@chehorda.ru',
    'senderName' => 'Чехорда',

    // Базовый адрес API (используется в письмах и в справочном ответе)
    'apiBaseUrl' => 'http://k-lopatovsky.xn--80ahdri7a.site/api',

    // В учебном проекте токены подтверждения почты и сброса пароля
    // дополнительно возвращаются в ответе API, чтобы коллекцию Postman
    // можно было пройти без доступа к почтовому ящику.
    // В реальной эксплуатации значение должно быть false.
    'exposeTokens' => true,

    'tokenLifetime' => 86400,          // срок жизни Bearer-токена, секунд (24 часа)
    'emailTokenLifetime' => 86400,     // срок жизни токена подтверждения почты (24 часа)
    'resetTokenLifetime' => 3600,      // срок жизни токена сброса пароля (1 час)

    'passwordMinLength' => 6,
    'passwordMaxLength' => 72,

    'uploadMaxSize' => 2 * 1024 * 1024, // 2 МБ
    'uploadAllowedExtensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
    'uploadAllowedMimeTypes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],

    'loginMaxAttempts' => 3,
    'loginLockSeconds' => 600,
];
