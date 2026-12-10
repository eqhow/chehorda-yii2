<?php

namespace app\controllers;

use app\components\ApiException;
use app\models\User;
use Yii;
use yii\base\Model;
use yii\rest\Controller;
use yii\web\UploadedFile;

/**
 * Базовый контроллер REST API.
 *
 * Содержит общие методы формирования ответов, валидации и загрузки файлов.
 */
class FunctionController extends Controller
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        // API всегда отвечает JSON, в том числе при открытии маршрута в браузере.
        $behaviors['contentNegotiator']['formats'] = [
            'application/json' => \yii\web\Response::FORMAT_JSON,
            'text/html' => \yii\web\Response::FORMAT_JSON,
            '*/*' => \yii\web\Response::FORMAT_JSON,
        ];

        return $behaviors;
    }

    /**
     * Формирует ответ с заданным HTTP-кодом.
     *
     * @param mixed $data
     * @return mixed
     */
    protected function send(int $code, $data = null)
    {
        Yii::$app->response->statusCode = $code;

        return $data;
    }

    /**
     * Возвращает ошибку валидации модели в едином формате.
     *
     * @return mixed
     */
    protected function validation(Model $model)
    {
        return $this->send(422, [
            'error' => [
                'code' => 422,
                'message' => 'Ошибка валидации',
                'errors' => $model->getErrors(),
            ],
        ]);
    }

    /**
     * Возвращает ошибку в едином формате.
     *
     * @param array<string, array<int, string>> $errors
     * @return mixed
     */
    protected function error(int $code, string $message, array $errors = [])
    {
        $error = ['code' => $code, 'message' => $message];
        if ($errors !== []) {
            $error['errors'] = $errors;
        }

        return $this->send($code, ['error' => $error]);
    }

    /**
     * Текущий пользователь или null.
     */
    protected function currentUser(): ?\app\models\User
    {
        $identity = Yii::$app->user->identity;
        return $identity instanceof \app\models\User ? $identity : null;
    }

    /**
     * Проверяет, что текущий пользователь — администратор.
     */
    protected function requireAdmin(): \app\models\User
    {
        $user = $this->currentUser();
        if ($user === null || !$user->isAdmin()) {
            throw new ApiException(403, 'Недостаточно прав для выполнения операции.');
        }

        return $user;
    }

    /**
     * Параметры постраничной навигации.
     *
     * @return array{0:int,1:int}
     */
    protected function pagination(): array
    {
        $request = Yii::$app->request;
        $page = max(1, (int) $request->get('page', 1));
        $perPage = (int) $request->get('per_page', 20);
        if ($perPage < 1) {
            $perPage = 20;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        return [$page, $perPage];
    }

    /**
     * Проверяет и сохраняет загруженное изображение.
     *
     * @param string $folder подкаталог внутри uploads (events, profiles)
     * @return string относительный путь к файлу
     */
    protected function saveImage(UploadedFile $file, string $folder): string
    {
        $params = Yii::$app->params;

        if ($file->getHasError()) {
            throw new ApiException(413, 'Не удалось загрузить файл. Проверьте размер файла.');
        }

        if ($file->size !== null && $file->size > $params['uploadMaxSize']) {
            throw new ApiException(413, 'Размер файла превышает 2 МБ.');
        }

        $extension = strtolower((string) $file->getExtension());
        if (!in_array($extension, $params['uploadAllowedExtensions'], true)) {
            throw new ApiException(422, 'Допустимы файлы JPEG, PNG, WebP и GIF.', [
                'photo' => ['Недопустимое расширение файла.'],
            ]);
        }

        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $file->tempName) ?: null;
                finfo_close($finfo);
            }
        }
        if ($mime === null) {
            $mime = $file->getType();
        }
        if (!in_array($mime, $params['uploadAllowedMimeTypes'], true)) {
            throw new ApiException(422, 'Фактический тип файла не является изображением JPEG, PNG, WebP или GIF.', [
                'photo' => ['Недопустимый MIME-тип файла.'],
            ]);
        }

        if (@getimagesize($file->tempName) === false) {
            throw new ApiException(422, 'Файл не является корректным изображением.', [
                'photo' => ['Не удалось прочитать изображение.'],
            ]);
        }

        $directory = Yii::getAlias('@uploads/' . $folder);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new ApiException(500, 'Не удалось создать каталог для загрузки файлов.');
        }

        $name = hash('sha256', $file->getBaseName() . microtime(true)) . '.' . $extension;
        if (!$file->saveAs($directory . '/' . $name)) {
            throw new ApiException(500, 'Не удалось сохранить загруженный файл.');
        }

        return 'uploads/' . $folder . '/' . $name;
    }

    /**
     * Удаляет ранее загруженный файл изображения.
     */
    protected function deleteImage(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }
        $path = Yii::getAlias('@app/api/' . ltrim($relativePath, '/'));
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Абсолютный URL файла по относительному пути.
     */
    protected function fileUrl(?string $relativePath): ?string
    {
        if (empty($relativePath)) {
            return null;
        }

        return rtrim(Yii::$app->request->hostInfo, '/') . '/' . ltrim($relativePath, '/');
    }

    // ------------------------------------------------------------------
    // Токены и почтовые уведомления
    // ------------------------------------------------------------------

    /**
     * Криптостойкий токен (64 шестнадцатеричных символа).
     */
    protected function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Ссылка подтверждения адреса электронной почты.
     */
    protected function verificationUrl(User $user): string
    {
        return rtrim(Yii::$app->params['apiBaseUrl'], '/')
            . '/verify-email?token=' . urlencode((string) $user->email_token)
            . '&email=' . urlencode($user->login);
    }

    /**
     * Ссылка восстановления пароля.
     */
    protected function resetUrl(User $user): string
    {
        return rtrim(Yii::$app->params['apiBaseUrl'], '/')
            . '/reset-password?token=' . urlencode((string) $user->reset_token)
            . '&email=' . urlencode($user->login);
    }

    protected function sendVerificationEmail(User $user): void
    {
        $body = "Здравствуйте, {$user->name}!\n\n"
            . "Спасибо за регистрацию на площадке «Чехорда».\n"
            . "Подтвердите адрес электронной почты по ссылке (действует 24 часа):\n"
            . $this->verificationUrl($user) . "\n\n"
            . "Если вы не регистрировались, просто проигнорируйте письмо.";

        $this->sendMail($user->login, 'Подтверждение email — Чехорда', $body);
    }

    protected function sendResetEmail(User $user): void
    {
        $body = "Здравствуйте, {$user->name}!\n\n"
            . "Вы запросили восстановление пароля на площадке «Чехорда».\n"
            . "Ссылка действует 1 час:\n"
            . $this->resetUrl($user) . "\n\n"
            . "Если вы не запрашивали сброс, просто проигнорируйте письмо.";

        $this->sendMail($user->login, 'Восстановление пароля — Чехорда', $body);
    }

    protected function sendMail(string $to, string $subject, string $body): void
    {
        try {
            /** @var \yii\mail\MailerInterface $mailer */
            $mailer = Yii::$app->mailer;
            $mailer->compose()
                ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                ->setTo($to)
                ->setSubject($subject)
                ->setTextBody($body)
                ->send();
        } catch (\Throwable $e) {
            Yii::warning('Не удалось отправить письмо: ' . $e->getMessage(), __METHOD__);
        }
    }
}
