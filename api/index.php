<?php

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Настройки окружения. Для локальной отладки можно задать YII_DEBUG=1.
// ---------------------------------------------------------------------------
defined('YII_DEBUG') or define('YII_DEBUG', getenv('YII_DEBUG') === '1');
defined('YII_ENV') or define('YII_ENV', YII_DEBUG ? 'dev' : 'prod');

error_reporting(E_ALL & ~E_DEPRECATED);

if (!YII_DEBUG) {
    ini_set('display_errors', '0');
}

// ---------------------------------------------------------------------------
// Политика CORS. Разрешаем обращения к API из браузерных приложений.
// ---------------------------------------------------------------------------
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Max-Age: 86400');
header('Access-Control-Expose-Headers: X-Total-Count');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/web.php';

(new yii\web\Application($config))->run();
