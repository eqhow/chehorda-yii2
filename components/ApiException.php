<?php

namespace app\components;

use yii\web\HttpException;

/**
 * Исключение с HTTP-кодом и дополнительными ошибками валидации.
 */
class ApiException extends HttpException
{
    /** @var array<string, array<int, string>> */
    public array $errors = [];

    /**
     * @param array<string, array<int, string>> $errors
     */
    public function __construct(int $status, string $message, array $errors = [], ?\Throwable $previous = null)
    {
        parent::__construct($status, $message, 0, $previous);
        $this->errors = $errors;
    }
}
