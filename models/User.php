<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * Пользователь системы.
 *
 * @property int $id
 * @property string $name
 * @property string $login
 * @property string $password
 * @property string $registration_date
 * @property int $email_verified
 * @property string|null $email_token
 * @property string|null $email_token_expires
 * @property string|null $reset_token
 * @property string|null $reset_expires
 * @property string|null $auth_token
 * @property string|null $auth_token_expires
 * @property int $is_admin
 * @property string|null $photo_path
 * @property int $failed_attempts
 * @property string|null $locked_until
 * @property string $created_at
 * @property string $updated_at
 *
 * @property Order[] $orders
 * @property Review[] $reviews
 */
class User extends ActiveRecord implements IdentityInterface
{
    public static function tableName(): string
    {
        return '{{%users}}';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class => [
                'class' => TimestampBehavior::class,
                'value' => static fn () => date('Y-m-d H:i:s'),
            ],
        ];
    }

    public function rules(): array
    {
        return [
            [['name', 'login', 'password'], 'required'],
            [['name'], 'string', 'min' => 2, 'max' => 100],
            [['name'], 'match', 'pattern' => '/^[\p{L}\s\-]+$/u', 'message' => 'Имя может содержать только буквы, пробел и дефис.'],
            [['login'], 'email', 'message' => 'Укажите корректный адрес электронной почты.'],
            [['login'], 'string', 'max' => 150],
            [['login'], 'unique', 'message' => 'Пользователь с таким email уже зарегистрирован.'],
            [['password'], 'string', 'max' => 255],
            [['email_verified', 'is_admin', 'failed_attempts'], 'integer'],
            [['registration_date', 'email_token_expires', 'reset_expires', 'auth_token_expires', 'locked_until', 'created_at', 'updated_at'], 'safe'],
            [['email_token', 'reset_token', 'auth_token'], 'string', 'max' => 64],
            [['photo_path'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'Идентификатор',
            'name' => 'Имя',
            'login' => 'Email',
            'password' => 'Пароль',
            'registration_date' => 'Дата регистрации',
            'email_verified' => 'Email подтверждён',
            'is_admin' => 'Администратор',
            'photo_path' => 'Фотография',
        ];
    }

    public function fields(): array
    {
        return [
            'id',
            'name',
            'login',
            'email_verified' => static fn (self $model) => (int) $model->email_verified,
            'is_admin' => static fn (self $model) => (int) $model->is_admin,
            'photo_path',
            'photo_url' => static fn (self $model) => $model->getPhotoUrl(),
            'registration_date',
            'created_at',
            'updated_at',
        ];
    }

    // ------------------------------------------------------------------
    // IdentityInterface
    // ------------------------------------------------------------------

    public static function findIdentity($id): ?static
    {
        return static::findOne((int) $id);
    }

    public static function findIdentityByAccessToken($token, $type = null): ?static
    {
        if (!is_string($token) || $token === '') {
            return null;
        }

        $user = static::findOne(['auth_token' => $token]);
        if ($user === null) {
            return null;
        }

        if ($user->auth_token_expires === null || strtotime($user->auth_token_expires) < time()) {
            return null;
        }

        return $user;
    }

    public function getId(): int
    {
        return (int) $this->id;
    }

    public function getAuthKey(): ?string
    {
        return null;
    }

    public function validateAuthKey($authKey): bool
    {
        return false;
    }

    // ------------------------------------------------------------------
    // Вспомогательные методы
    // ------------------------------------------------------------------

    public function validatePassword(string $password): bool
    {
        return Yii::$app->security->validatePassword($password, $this->password);
    }

    public function setPassword(string $password): void
    {
        $this->password = Yii::$app->security->generatePasswordHash($password);
    }

    public function isAdmin(): bool
    {
        return (int) $this->is_admin === 1;
    }

    public function isEmailVerified(): bool
    {
        return (int) $this->email_verified === 1;
    }

    public function getPhotoUrl(): ?string
    {
        if (empty($this->photo_path)) {
            return null;
        }
        return rtrim(Yii::$app->request->hostInfo, '/') . '/' . ltrim($this->photo_path, '/');
    }

    public function getOrders(): ActiveQuery
    {
        return $this->hasMany(Order::class, ['user_id' => 'id']);
    }

    public function getReviews(): ActiveQuery
    {
        return $this->hasMany(Review::class, ['user_id' => 'id']);
    }
}
