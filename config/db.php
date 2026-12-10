<?php

// Локальные параметры подключения не хранятся в репозитории.
// Файл config/db.local.php создаётся при развёртывании.
$local = __DIR__ . '/db.local.php';
if (is_file($local)) {
    return require $local;
}

return [
    'class' => \yii\db\Connection::class,
    'dsn' => 'mysql:host=localhost;dbname=chehorda;charset=utf8mb4',
    'username' => 'chehorda',
    'password' => '',
    'charset' => 'utf8mb4',
];
