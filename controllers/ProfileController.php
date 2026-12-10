<?php

namespace app\controllers;

use app\models\forms\ProfileForm;
use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\web\UploadedFile;

/**
 * Профиль пользователя и фотография.
 */
class ProfileController extends FunctionController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];

        return $behaviors;
    }

    public function actionView()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        return $this->send(200, [
            'code' => 200,
            'message' => 'Профиль пользователя',
            'data' => $user->toArray(),
        ]);
    }

    public function actionUpdate()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $model = new ProfileForm();
        $model->user = $user;
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        $emailChanged = strcasecmp($user->login, $model->login) !== 0;
        $user->name = $model->name;
        $user->login = $model->login;

        if ($emailChanged) {
            // Новый адрес электронной почты требует повторного подтверждения.
            $user->email_verified = 0;
            $user->email_token = $this->generateToken();
            $user->email_token_expires = date(
                'Y-m-d H:i:s',
                time() + (int) Yii::$app->params['emailTokenLifetime']
            );
        }
        $user->save(false);

        $data = $user->toArray();
        $message = 'Профиль обновлён';
        if ($emailChanged) {
            $this->sendVerificationEmail($user);
            $message = 'Профиль обновлён. Подтвердите новый адрес электронной почты.';
            if (!empty(Yii::$app->params['exposeTokens'])) {
                $data['verification_token'] = $user->email_token;
                $data['verification_url'] = $this->verificationUrl($user);
            }
        }

        return $this->send(200, [
            'code' => 200,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public function actionUploadPhoto()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $file = UploadedFile::getInstanceByName('photo');
        if ($file === null) {
            return $this->error(422, 'Файл не передан.', ['photo' => ['Выберите файл изображения в поле photo.']]);
        }

        $path = $this->saveImage($file, 'profiles');
        $this->deleteImage($user->photo_path);
        $user->photo_path = $path;
        $user->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Фотография профиля загружена',
            'data' => [
                'photo_path' => $path,
                'photo_url' => $this->fileUrl($path),
            ],
        ]);
    }

    public function actionDeletePhoto()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }

        $this->deleteImage($user->photo_path);
        $user->photo_path = null;
        $user->save(false);

        return $this->send(204, null);
    }
}
