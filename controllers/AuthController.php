<?php

namespace app\controllers;

use app\models\forms\LoginForm;
use app\models\forms\PasswordResetForm;
use app\models\forms\PasswordResetRequestForm;
use app\models\forms\RegisterForm;
use app\models\User;
use Yii;
use yii\filters\auth\HttpBearerAuth;

/**
 * Регистрация, вход, выход, подтверждение email и восстановление пароля.
 */
class AuthController extends FunctionController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'only' => ['logout', 'resend-verification'],
        ];

        return $behaviors;
    }

    public function actionRegister()
    {
        $model = new RegisterForm();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        $params = Yii::$app->params;
        $user = new User();
        $user->name = $model->name;
        $user->login = $model->login;
        $user->setPassword($model->password);
        $user->email_verified = 0;
        $user->is_admin = 0;
        $user->email_token = $this->generateToken();
        $user->email_token_expires = date('Y-m-d H:i:s', time() + $params['emailTokenLifetime']);
        $user->registration_date = date('Y-m-d H:i:s');
        $user->save(false);

        $this->sendVerificationEmail($user);

        $data = [
            'user_id' => (int) $user->id,
            'email' => $user->login,
            'email_verified' => 0,
        ];
        if (!empty($params['exposeTokens'])) {
            $data['verification_token'] = $user->email_token;
            $data['verification_url'] = $this->verificationUrl($user);
        }

        return $this->send(201, [
            'code' => 201,
            'message' => 'Регистрация прошла успешно. Подтвердите адрес электронной почты.',
            'data' => $data,
        ]);
    }

    public function actionLogin()
    {
        $model = new LoginForm();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        /** @var User|null $user */
        $user = User::find()->where(['login' => $model->login])->one();

        if ($user === null) {
            return $this->send(401, [
                'error' => [
                    'code' => 401,
                    'message' => 'Неверный email или пароль',
                ],
            ]);
        }

        if (!empty($user->locked_until) && strtotime($user->locked_until) > time()) {
            $seconds = max(1, strtotime($user->locked_until) - time());

            return $this->send(429, [
                'error' => [
                    'code' => 429,
                    'message' => 'Слишком много неудачных попыток входа. Повторите попытку через ' . $seconds . ' с.',
                ],
            ]);
        }

        if (!$user->validatePassword($model->password)) {
            $user->failed_attempts = (int) $user->failed_attempts + 1;
            $maxAttempts = (int) Yii::$app->params['loginMaxAttempts'];
            if ($user->failed_attempts >= $maxAttempts) {
                $user->locked_until = date('Y-m-d H:i:s', time() + (int) Yii::$app->params['loginLockSeconds']);
                $user->save(false);

                return $this->send(429, [
                    'error' => [
                        'code' => 429,
                        'message' => 'Слишком много неудачных попыток входа. Вход заблокирован на 10 минут.',
                    ],
                ]);
            }
            $user->save(false);

            return $this->send(401, [
                'error' => [
                    'code' => 401,
                    'message' => 'Неверный email или пароль',
                ],
            ]);
        }

        $user->failed_attempts = 0;
        $user->locked_until = null;
        $user->auth_token = $this->generateToken();
        $user->auth_token_expires = date('Y-m-d H:i:s', time() + (int) Yii::$app->params['tokenLifetime']);
        $user->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Вход выполнен',
            'data' => [
                'token' => $user->auth_token,
                'expires_at' => date(DATE_ATOM, strtotime($user->auth_token_expires)),
                'role' => $user->isAdmin() ? 'admin' : 'user',
                'user' => $user->toArray(),
            ],
        ]);
    }

    public function actionLogout()
    {
        $user = $this->currentUser();
        if ($user !== null) {
            $user->auth_token = null;
            $user->auth_token_expires = null;
            $user->save(false);
        }

        return $this->send(204, null);
    }

    public function actionVerifyEmail()
    {
        $token = (string) Yii::$app->request->get('token', '');
        $email = (string) Yii::$app->request->get('email', '');

        if ($token === '') {
            return $this->error(422, 'Не передан токен подтверждения.', ['token' => ['Токен обязателен.']]);
        }

        /** @var User|null $user */
        $user = User::find()->where(['email_token' => $token])->one();
        if ($user === null || empty($user->email_token_expires) || strtotime($user->email_token_expires) < time()) {
            return $this->error(422, 'Ссылка подтверждения недействительна или истекла.');
        }
        if ($email !== '' && strcasecmp($email, $user->login) !== 0) {
            return $this->error(422, 'Ссылка подтверждения недействительна или истекла.');
        }

        $user->email_verified = 1;
        $user->email_token = null;
        $user->email_token_expires = null;
        $user->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Адрес электронной почты подтверждён.',
        ]);
    }

    public function actionResendVerification()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Требуется авторизация.');
        }
        if ($user->isEmailVerified()) {
            return $this->error(409, 'Адрес электронной почты уже подтверждён.');
        }

        $user->email_token = $this->generateToken();
        $user->email_token_expires = date('Y-m-d H:i:s', time() + (int) Yii::$app->params['emailTokenLifetime']);
        $user->save(false);
        $this->sendVerificationEmail($user);

        $data = ['email' => $user->login];
        if (!empty(Yii::$app->params['exposeTokens'])) {
            $data['verification_token'] = $user->email_token;
            $data['verification_url'] = $this->verificationUrl($user);
        }

        return $this->send(200, [
            'code' => 200,
            'message' => 'Письмо с подтверждением отправлено повторно.',
            'data' => $data,
        ]);
    }

    public function actionForgotPassword()
    {
        $model = new PasswordResetRequestForm();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        /** @var User|null $user */
        $user = User::find()->where(['login' => $model->email])->one();
        $data = [];

        if ($user !== null) {
            $user->reset_token = $this->generateToken();
            $user->reset_expires = date('Y-m-d H:i:s', time() + (int) Yii::$app->params['resetTokenLifetime']);
            $user->save(false);
            $this->sendResetEmail($user);

            if (!empty(Yii::$app->params['exposeTokens'])) {
                $data['reset_token'] = $user->reset_token;
                $data['reset_url'] = $this->resetUrl($user);
            }
        }

        return $this->send(200, [
            'code' => 200,
            'message' => 'Если email зарегистрирован, письмо со ссылкой восстановления отправлено.',
            'data' => $data,
        ]);
    }

    public function actionResetPassword()
    {
        $model = new PasswordResetForm();
        $model->load(Yii::$app->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }

        /** @var User|null $user */
        $user = User::find()->where(['reset_token' => $model->token])->one();
        if ($user === null || empty($user->reset_expires) || strtotime($user->reset_expires) < time()) {
            return $this->error(422, 'Ссылка восстановления недействительна или истекла.');
        }
        if ($model->email !== '' && strcasecmp($model->email, $user->login) !== 0) {
            return $this->error(422, 'Ссылка восстановления недействительна или истекла.');
        }

        $user->setPassword($model->password);
        $user->reset_token = null;
        $user->reset_expires = null;
        $user->auth_token = null;
        $user->auth_token_expires = null;
        $user->failed_attempts = 0;
        $user->locked_until = null;
        $user->save(false);

        return $this->send(200, [
            'code' => 200,
            'message' => 'Пароль изменён. Войдите с новым паролем.',
        ]);
    }
}
