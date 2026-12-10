# Чехорда — REST API бронирования мероприятий

Курсовой проект по ПМ.09 «Проектирование, разработка и оптимизация веб-приложений»
(МДК 09.01), специальность 09.02.07 «Информационные системы и программирование».

Студент: Лопатовский Родион Дмитриевич, группа ИР-23-4.
Руководитель: Л. В. Ильюшенков.
Тема: «Разработка веб-приложения для бронирования мероприятий «Чехорда»».

Проект представляет собой REST API на Yii2 (basic template), развёрнутый на сервере
HestiaCP. API отдаёт афишу мероприятий, принимает бронирования и отзывы, поддерживает
регистрацию, подтверждение email, восстановление пароля и административное управление.

---

## 1. Адреса и доступы

| Назначение | Значение |
|---|---|
| Базовый адрес API | `http://k-lopatovsky.xn--80ahdri7a.site` |
| Справочная информация | `GET http://k-lopatovsky.xn--80ahdri7a.site/` |
| Администратор | `admin@chehorda.ru` / `Admin123!` |
| Демонстрационный пользователь | `rodion@example.ru` / `User123!` |
| База данных | `lopatovsky_chehorda`, пользователь `lopatovsky_chehorda` |
| Панель HestiaCP | `https://xn--80ahdri7a.site:9080/` |

> HTTPS для поддомена `k-lopatovsky.xn--80ahdri7a.site` на момент сдачи не выпущен:
> Let's Encrypt возвращает 404 при проверке `/.well-known/acme-challenge/`.
> API работает по HTTP. После выпуска сертификата достаточно заменить схему в
> `config/params.php` (`apiBaseUrl`) и в переменной `baseUrl` коллекции Postman.

---

## 2. Стек

* PHP 8.2+ (на сервере — PHP 8.5.10);
* Yii2 2.0.54, basic template;
* MariaDB 11.8 (InnoDB, utf8mb4);
* Apache 2.4 + mod_rewrite (HestiaCP);
* Composer-зависимости уже включены в каталог `vendor/`;
* Postman 2.1 для проверки API.

Использованные расширения PHP: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`,
`gd`, `intl`, `zip`.

---

## 3. Структура проекта

```
chehorda-yii2/
├── .htaccess                 # переадресация public_html → api/
├── api/
│   ├── .htaccess             # фронт-контроллер Yii2
│   ├── index.php             # входная точка, CORS, обработка OPTIONS
│   └── uploads/              # загруженные изображения (events/, profiles/)
├── components/
│   └── ApiException.php      # HTTP-исключение с ошибками валидации
├── config/
│   ├── web.php               # конфигурация приложения и маршруты
│   ├── db.php                # подключение к БД (читает db.local.php)
│   ├── db.local.php          # локальные реквизиты БД (не для VCS)
│   └── params.php            # параметры приложения
├── controllers/
│   ├── FunctionController.php # базовый контроллер: send(), validation(), upload
│   ├── SiteController.php     # GET / и обработчик ошибок
│   ├── AuthController.php     # регистрация, вход, email, пароль
│   ├── ProfileController.php  # профиль и фотография
│   ├── EventTypeController.php
│   ├── EventController.php
│   ├── OrderController.php
│   ├── ReviewController.php
│   └── AdminController.php
├── database/
│   ├── schema.sql            # структура БД
│   └── seed.sql              # демонстрационные данные
├── models/
│   ├── User.php, EventType.php, Event.php, Order.php, Review.php
│   └── forms/                # формы валидации запросов
├── postman/
│   ├── Chehorda.postman_collection.json
│   └── Chehorda.postman_environment.json
├── runtime/                  # кеш, логи, письма (запись)
├── vendor/                   # зависимости Yii2
└── README.md
```

Публично доступен только каталог `api/`. Корневой `.htaccess` перенаправляет
запросы в `api/`, поэтому конфигурация, модели, SQL и `vendor` недоступны по HTTP.

---

## 4. Развёртывание

### 4.1. Требования

* Apache 2.4 с `AllowOverride All` и `mod_rewrite`;
* PHP 8.2+ с перечисленными расширениями;
* MariaDB 10.6+;
* каталоги `runtime/` и `api/uploads/` должны быть доступны на запись веб-серверу.

### 4.2. Файлы

Содержимое проекта загружается в `public_html` домена. В корне `public_html`
размещается `.htaccess`:

```apache
RewriteEngine On
RewriteRule ^(.*)$ api/$1 [L]
```

Файл `api/.htaccess` — стандартный для Yii2:

```apache
RewriteEngine on
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule . index.php [L]
```

Так как приложение физически находится в подкаталоге `api`, а публично доступно
с корня домена, в `config/web.php` задано `'baseUrl' => ''` у компонента `request`.
Без этого Yii2 не сможет определить `pathInfo` при переадресации.

### 4.3. База данных

```sql
CREATE DATABASE lopatovsky_chehorda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lopatovsky_chehorda'@'localhost' IDENTIFIED BY 'Chehorda2026!';
GRANT ALL PRIVILEGES ON lopatovsky_chehorda.* TO 'lopatovsky_chehorda'@'localhost';
FLUSH PRIVILEGES;
```

Импорт:

```bash
mysql -u lopatovsky_chehorda -p lopatovsky_chehorda < database/schema.sql
mysql -u lopatovsky_chehorda -p lopatovsky_chehorda < database/seed.sql
```

Реквизиты подключения хранятся в `config/db.local.php` (создаётся на сервере,
не попадает в репозиторий). Пример:

```php
<?php
return [
    'class' => \yii\db\Connection::class,
    'dsn' => 'mysql:host=localhost;dbname=lopatovsky_chehorda;charset=utf8mb4',
    'username' => 'lopatovsky_chehorda',
    'password' => 'Chehorda2026!',
    'charset' => 'utf8mb4',
    'enableSchemaCache' => true,
    'schemaCacheDuration' => 3600,
    'schemaCache' => 'cache',
];
```

### 4.4. Права на каталоги

```bash
chmod -R 775 runtime api/uploads
```

### 4.5. Проверка

```bash
curl http://k-lopatovsky.xn--80ahdri7a.site/
curl -X POST http://k-lopatovsky.xn--80ahdri7a.site/login \
  -H 'Content-Type: application/json' \
  -d '{"login":"admin@chehorda.ru","password":"Admin123!"}'
```

---

## 5. Модель данных

| Таблица | Назначение | Основные поля |
|---|---|---|
| `users` | Пользователи | `id`, `name`, `login` (email), `password` (хеш), `email_verified`, `email_token`, `reset_token`, `auth_token`, `auth_token_expires`, `is_admin`, `photo_path`, `failed_attempts`, `locked_until`, `created_at`, `updated_at` |
| `event_types` | Справочник типов | `id`, `name`, `description`, `sort_order`, `created_at`, `updated_at` |
| `events` | Мероприятия | `id`, `name`, `type_id`, `event_date`, `location`, `status`, `description`, `image_path`, `created_at`, `updated_at` |
| `orders` | Бронирования | `id`, `user_id`, `event_id`, `order_date`, `status`, `comment`, `created_at`, `updated_at` |
| `reviews` | Отзывы | `id`, `user_id`, `event_id`, `rating` (1–5), `comment`, `created_at`, `updated_at` |

Связи и ограничения:

* `events.type_id → event_types.id` (RESTRICT);
* `orders.user_id → users.id`, `orders.event_id → events.id` (CASCADE);
* `reviews.user_id → users.id`, `reviews.event_id → events.id` (CASCADE);
* уникальный индекс `reviews(user_id, event_id)` — один отзыв на мероприятие;
* `CHECK (rating BETWEEN 1 AND 5)`.

Статусы мероприятий: `planned`, `active`, `cancelled`, `completed`.
Статусы бронирований: `active`, `cancelled`, `completed`.

---

## 6. Аутентификация

Используется stateless-аутентификация по Bearer-токену (`HttpBearerAuth` +
`IdentityInterface`), сессии не применяются (`enableSession => false`).

1. `POST /login` возвращает `token` — 64 шестнадцатеричных символа.
2. Токен передаётся в заголовке:

```
Authorization: Bearer <token>
```

3. Срок действия — 24 часа (`tokenLifetime`).
4. При выходе `POST /logout` токен аннулируется.
5. Пароли хранятся только в виде хеша (`Yii::$app->security->generatePasswordHash`,
   bcrypt). В JSON пароль никогда не возвращается.
6. После трёх неудачных попыток входа учётная запись блокируется на 10 минут
   (`loginMaxAttempts`, `loginLockSeconds`).
7. Для бронирования и отзывов требуется подтверждённый email.

---

## 7. Соглашения API

* Формат — JSON UTF-8; загрузка файлов — `multipart/form-data`.
* Публичный базовый URL — корень домена (без `/api`), например
  `http://k-lopatovsky.xn--80ahdri7a.site/events`.
* Даты — `Y-m-d H:i:s` (например, `2026-12-20 19:00:00`); в запросах допускается
  `Y-m-d H:i` и ISO-подобные строки, которые понимает `strtotime()`.
* Списки возвращают `count`, `page`, `per_page`, `items` и заголовок
  `X-Total-Count`.
* Пагинация: `page` (с 1), `per_page` (1–100, по умолчанию 20).
* Сортировка: `sort=name`, `sort=-event_date` (минус — по убыванию).
* CORS: `Access-Control-Allow-Origin: *`, методы `GET, POST, PUT, PATCH, DELETE,
  OPTIONS`, заголовки `Content-Type, Authorization, Accept`; preflight `OPTIONS`
  возвращает `200` без тела.
* CSRF для API отключён: запросы аутентифицируются токеном, а не cookie.

### 7.1. Успешные ответы

Одиночный ресурс:

```json
{
  "code": 200,
  "message": "Профиль пользователя",
  "data": { "id": 1, "name": "Администратор Чехорды" }
}
```

Список:

```json
{
  "code": 200,
  "count": 8,
  "page": 1,
  "per_page": 20,
  "items": []
}
```

Создание — `201`, удаление — `204` без тела.

### 7.2. Ошибки

Единый формат:

```json
{
  "error": {
    "code": 422,
    "message": "Ошибка валидации",
    "errors": {
      "name": ["Значение «Название» должно содержать минимум 2 символа."]
    }
  }
}
```

| Код | Когда возвращается |
|---|---|
| 400 | Некорректный JSON или параметры запроса |
| 401 | Нет токена, токен неверный или истёк |
| 403 | Недостаточно прав (не администратор, email не подтверждён, чужая бронь/отзыв) |
| 404 | Ресурс или маршрут не найден |
| 409 | Дубль брони/отзыва, недоступное мероприятие, конфликт удаления |
| 413 | Файл больше 2 МБ |
| 415 | Неподдерживаемый Content-Type |
| 422 | Ошибка валидации полей |
| 429 | Превышено число попыток входа |
| 500 | Внутренняя ошибка сервера |

---

## 8. Маршруты API

### 8.1. Справочные и аутентификация

| Метод | Маршрут | Доступ | Описание |
|---|---|---|---|
| GET | `/` | гость | Справка об API и список маршрутов |
| POST | `/register` | гость | Регистрация (`name`, `login`, `password`, `password_repeat`, `agreement`) |
| POST | `/login` | гость | Вход, выдача Bearer-токена |
| POST | `/logout` | пользователь | Аннулирование токена |
| GET | `/verify-email?token=...&email=...` | гость | Подтверждение email |
| POST | `/resend-verification` | пользователь | Повторное письмо |
| POST | `/forgot-password` | гость | Запрос сброса пароля (`email`) |
| POST | `/reset-password` | гость | Новый пароль (`token`, `password`, `password_repeat`) |

### 8.2. Профиль

| Метод | Маршрут | Доступ | Описание |
|---|---|---|---|
| GET | `/profile` | пользователь | Текущий профиль |
| PUT/PATCH | `/profile` | пользователь | Изменение `name`, `login` |
| POST | `/profile/photo` | пользователь | Загрузка фото (поле `photo`) |
| DELETE | `/profile/photo` | пользователь | Удаление фото |

При смене email сбрасывается `email_verified`, создаётся новый токен и отправляется
письмо; в учебном режиме токен также возвращается в ответе.

### 8.3. Типы мероприятий

| Метод | Маршрут | Доступ |
|---|---|---|
| GET | `/event-types` | гость |
| GET | `/event-types/{id}` | гость |
| POST | `/event-types` | администратор |
| PUT/PATCH | `/event-types/{id}` | администратор |
| DELETE | `/event-types/{id}` | администратор |

Удаление типа, к которому привязаны мероприятия, возвращает `409`.

### 8.4. Мероприятия

| Метод | Маршрут | Доступ | Описание |
|---|---|---|---|
| GET | `/events` | гость | Афиша: `type_id`, `status`, `q`, `date_from`, `date_to`, `sort`, `page`, `per_page` |
| GET | `/events/{id}` | гость | Карточка мероприятия |
| GET | `/events/{id}/reviews` | гость | Отзывы и средний рейтинг |
| POST | `/events` | администратор | Создание |
| PUT/PATCH | `/events/{id}` | администратор | Изменение |
| DELETE | `/events/{id}` | администратор | Удаление |
| POST | `/events/{id}/photo` | администратор | Загрузка изображения (поле `photo`) |
| DELETE | `/events/{id}/photo` | администратор | Удаление изображения |

Поля мероприятия: `name`, `type_id`, `event_date`, `location`, `status`,
`description`, `image_path` (только чтение).

### 8.5. Бронирования

| Метод | Маршрут | Доступ | Описание |
|---|---|---|---|
| GET | `/orders` | пользователь | Свои брони; администратор — все (`user_id`, `event_id`, `status`) |
| GET | `/orders/{id}` | владелец/админ | Бронь |
| POST | `/orders` | пользователь | Создание (`event_id`, `comment`) |
| PATCH | `/orders/{id}` | владелец/админ | Статус: пользователь может только `cancelled` |
| DELETE | `/orders/{id}` | администратор | Удаление |

Правила: повторная активная бронь того же мероприятия — `409`; отменённое или
завершённое мероприятие — `409`; бронирование без подтверждённого email — `403`.

### 8.6. Отзывы

| Метод | Маршрут | Доступ | Описание |
|---|---|---|---|
| GET | `/reviews` | гость | Публичный список (`event_id`, `user_id`, `rating`, `sort`, пагинация) |
| GET | `/reviews/{id}` | гость | Отзыв |
| POST | `/reviews` | пользователь | Создание (`event_id`, `rating`, `comment`) |
| PUT/PATCH | `/reviews/{id}` | автор | Изменение |
| DELETE | `/reviews/{id}` | автор/админ | Удаление |

Отзыв доступен только при наличии брони (`active` или `completed`); повторный
отзыв — `409`.

### 8.7. Администрирование

| Метод | Маршрут | Доступ | Описание |
|---|---|---|---|
| GET | `/admin/stats` | администратор | Сводная статистика |
| GET | `/admin/users` | администратор | Список пользователей (`q`, `role`, `email_verified`, пагинация) |
| PATCH | `/admin/users/{id}` | администратор | Изменение `is_admin`, `email_verified` |

---

## 9. Примеры запросов

### 9.1. Регистрация и подтверждение email

```bash
curl -X POST http://k-lopatovsky.xn--80ahdri7a.site/register \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "Иван Петров",
    "login": "ivan@example.ru",
    "password": "Student123!",
    "password_repeat": "Student123!",
    "agreement": true
  }'
```

В ответе `201` приходит `data.verification_token`. Подтверждение:

```bash
curl "http://k-lopatovsky.xn--80ahdri7a.site/verify-email?token=<token>&email=ivan@example.ru"
```

> В учебном проекте `params.exposeTokens = true`, поэтому токены подтверждения и
> сброса возвращаются в JSON. В производственной эксплуатации значение нужно
> установить в `false`, а ссылки отправлять только письмом.

### 9.2. Вход и профиль

```bash
curl -X POST http://k-lopatovsky.xn--80ahdri7a.site/login \
  -H 'Content-Type: application/json' \
  -d '{"login":"admin@chehorda.ru","password":"Admin123!"}'

curl http://k-lopatovsky.xn--80ahdri7a.site/profile \
  -H 'Authorization: Bearer <token>'
```

### 9.3. Афиша

```bash
curl "http://k-lopatovsky.xn--80ahdri7a.site/events?type_id=1&status=planned&sort=-event_date&per_page=5"
```

### 9.4. Бронирование

```bash
curl -X POST http://k-lopatovsky.xn--80ahdri7a.site/orders \
  -H 'Authorization: Bearer <token>' \
  -H 'Content-Type: application/json' \
  -d '{"event_id":1,"comment":"Прошу места ближе к сцене"}'
```

### 9.5. Создание мероприятия администратором

```bash
curl -X POST http://k-lopatovsky.xn--80ahdri7a.site/events \
  -H 'Authorization: Bearer <admin_token>' \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "Летний концерт",
    "type_id": 1,
    "event_date": "2027-07-15 19:00",
    "location": "Санкт-Петербург, наб. реки Мойки, 20",
    "status": "planned",
    "description": "Концерт под открытым небом"
  }'
```

### 9.6. Загрузка изображения

```bash
curl -X POST http://k-lopatovsky.xn--80ahdri7a.site/events/1/photo \
  -H 'Authorization: Bearer <admin_token>' \
  -F 'photo=@/path/to/image.jpg'
```

Файл сохраняется в `api/uploads/events/<sha256>.<ext>`, в ответе — `image_path` и
`image_url`. Разрешены JPEG, PNG, WebP и GIF до 2 МБ; MIME и содержимое
проверяются через `finfo` и `getimagesize`.

---

## 10. Коллекция Postman

Файлы:

* `postman/Chehorda.postman_collection.json`;
* `postman/Chehorda.postman_environment.json`.

Импортируйте оба файла в Postman, выберите среду «Чехорда — локальная среда».
Переменные `token` и `adminToken` заполняются автоматически запросами входа.

Порядок прохождения:

1. `01. Аутентификация и профиль` — регистрация, подтверждение, вход пользователя и
   администратора, профиль, фотография, выход.
2. `02. Типы мероприятий` — создать тип, получить, изменить, удалить.
3. `03. Мероприятия` — афиша, карточка, создание, изменение, изображение, удаление.
4. `04. Бронирования` — создать бронь на `eventId` (по умолчанию 1), отменить,
   удалить администратором.
5. `05. Отзывы` — добавить отзыв после брони, изменить, удалить.
6. `06. Администрирование` — статистика и пользователи.
7. `07. Служебные и ошибочные сценарии` — CORS, 401, 404, 422, сброс пароля.

Запросы с файлами (`profile/photo`, `events/{id}/photo`) требуют выбрать файл в
поле `photo` перед отправкой. Для повторного прогона используйте новый email в
переменной `testEmail` или переимпортируйте `seed.sql`.

---

## 11. Проверенные сценарии

Ниже — фактически выполненные проверки на развёрнутом сервере (декабрь 2026).

| Проверка | Запрос | Код | Результат |
|---|---|---|---|
| Справка API | `GET /` | 200 | JSON со списком маршрутов |
| Регистрация | `POST /register` | 201 | Пользователь создан, выдан токен подтверждения |
| Подтверждение email | `GET /verify-email` | 200 | `email_verified = 1` |
| Вход | `POST /login` | 200 | Токен 64 hex |
| Неверный пароль | `POST /login` | 401 | Единый формат ошибки |
| Профиль без токена | `GET /profile` | 401 | «Требуется авторизация» |
| Профиль с токеном | `GET /profile` | 200 | Данные пользователя |
| Афиша с фильтром | `GET /events?type_id=1&status=planned` | 200 | Только подходящие мероприятия |
| Карточка | `GET /events/1` | 200 | Рейтинг, отзывы, брони |
| Несуществующее мероприятие | `GET /events/999` | 404 | Ошибка |
| Создание мероприятия админом | `POST /events` | 201 | Мероприятие создано |
| Создание без токена | `POST /events` | 401 | Ошибка авторизации |
| Создание пользователем | `POST /events` | 403 | Недостаточно прав |
| Загрузка PNG | `POST /events/1/photo` | 200 | Файл с SHA-256 именем |
| Удаление фото | `DELETE /events/1/photo` | 204 | Файл удалён |
| Бронирование | `POST /orders` | 201 | Бронь создана |
| Повторная бронь | `POST /orders` | 409 | Дубль отклонён |
| Бронь без email | `POST /orders` | 403 | Требуется подтверждение |
| Отмена брони | `PATCH /orders/{id}` | 200 | Статус `cancelled` |
| Отзыв без брони | `POST /reviews` | 403 | Отзыв отклонён |
| Отзыв с бронью | `POST /reviews` | 201 | Отзыв создан |
| Повторный отзыв | `POST /reviews` | 409 | Дубль отклонён |
| Статистика админа | `GET /admin/stats` | 200 | Сводные показатели |
| Статистика пользователя | `GET /admin/stats` | 403 | Недостаточно прав |
| CORS preflight | `OPTIONS /events` | 200 | Заголовки CORS |
| Некорректный JSON | `POST /login` | 400 | «Некорректный запрос» |

---

## 12. Безопасность и ограничения

* Пароли — bcrypt через Yii2 Security; в БД и логах открытых паролей нет.
* SQL — только ActiveRecord/Query Builder с параметрами; конкатенации данных в SQL нет.
* Доступ — `HttpBearerAuth`, проверка `is_admin`, владельца брони/отзыва.
* Загрузки — белый список расширений и MIME, проверка `getimagesize`, лимит 2 МБ,
  случайное SHA-256 имя, отдельные каталоги `events/` и `profiles/`.
* CORS — `*` (учебный проект); для production следует ограничить доменом клиента.
* Токены подтверждения и сброса в учебном режиме возвращаются в JSON
  (`exposeTokens => true`); в production — только письмом.
* Письма складываются в `runtime/mail` (`useFileTransport => true`); для реальной
  отправки нужно настроить SMTP и отключить file transport.
* HTTPS для поддомена пока не настроен (см. раздел 1).
* CSRF для stateless API отключён осознанно; браузерные клиенты должны хранить
  Bearer-токен вне cookie.
* Rate limiting Yii2 включён на уровне REST-контроллера; дополнительно действует
  блокировка после трёх неудачных входов.

---

## 13. Лицензия и авторство

Учебный проект. Yii2 распространяется по лицензии BSD-3-Clause.
Автор курсового проекта: Лопатовский Р. Д., 2026.
