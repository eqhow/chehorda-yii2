-- ---------------------------------------------------------------------------
-- Демонстрационные данные для проекта «Чехорда»
-- Пароли: admin@chehorda.ru / Admin123! , rodion@example.ru / User123!
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;

INSERT INTO `users`
(`id`, `name`, `login`, `password`, `registration_date`, `email_verified`, `is_admin`, `created_at`, `updated_at`)
VALUES
(1, 'Администратор Чехорды', 'admin@chehorda.ru', '$2y$12$kLm2FwYFPPpwdrAx19X8SeityoI3z1dy6frYsntEBhA48RkujLoAG', NOW() - INTERVAL 30 DAY, 1, 1, NOW() - INTERVAL 30 DAY, NOW() - INTERVAL 30 DAY),
(2, 'Родион Лопатовский', 'rodion@example.ru', '$2y$12$xeu0tMDNU4RAZJ1aO2CkUOh.S9rR9AOLRa/gHt6FLu7dQW3yn.qYS', NOW() - INTERVAL 20 DAY, 1, 0, NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY),
(3, 'Елена Смирнова', 'elena@example.ru', '$2y$12$xeu0tMDNU4RAZJ1aO2CkUOh.S9rR9AOLRa/gHt6FLu7dQW3yn.qYS', NOW() - INTERVAL 10 DAY, 1, 0, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY);

INSERT INTO `event_types` (`id`, `name`, `description`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Концерт', 'Музыкальные концерты и квартирники', 10, NOW(), NOW()),
(2, 'Спектакль', 'Театральные постановки', 20, NOW(), NOW()),
(3, 'Выставка', 'Художественные выставки и экспозиции', 30, NOW(), NOW()),
(4, 'Мастер-класс', 'Практические занятия и воркшопы', 40, NOW(), NOW()),
(5, 'Квиз', 'Интеллектуальные и музыкальные квизы', 50, NOW(), NOW());

INSERT INTO `events`
(`id`, `name`, `type_id`, `event_date`, `location`, `status`, `description`, `image_path`, `created_at`, `updated_at`)
VALUES
(1, 'Новогодний концерт «Зимняя сказка»', 1, '2026-12-20 19:00:00', 'ДК «Чехорда», Санкт-Петербург, Невский пр., 100', 'planned', 'Праздничный концерт с участием оркестра и вокальных коллективов.', NULL, NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 15 DAY),
(2, 'Спектакль «Три сестры»', 2, '2027-01-15 18:30:00', 'Театральный зал «Чехорда», Санкт-Петербург, ул. Садовая, 12', 'planned', 'Классическая постановка по пьесе А. П. Чехова.', NULL, NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 12 DAY),
(3, 'Выставка «Петербург в акварели»', 3, '2027-01-22 12:00:00', 'Галерея «Чехорда», Санкт-Петербург, наб. реки Мойки, 20', 'active', 'Работы петербургских художников-акварелистов.', NULL, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY),
(4, 'Мастер-класс по вокалу', 4, '2027-02-05 17:00:00', 'Студия «Чехорда», Санкт-Петербург, ул. Рубинштейна, 5', 'planned', 'Основы сценической речи и вокальной техники для начинающих.', NULL, NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 8 DAY),
(5, 'Квиз «Музыкальная битва»', 5, '2027-02-14 20:00:00', 'Лофт «Чехорда», Санкт-Петербург, Лиговский пр., 50', 'active', 'Командная интеллектуальная игра о музыке разных эпох.', NULL, NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 7 DAY),
(6, 'Концерт «Весеннее настроение»', 1, '2027-03-08 18:00:00', 'Большой зал «Чехорда», Санкт-Петербург, Невский пр., 100', 'planned', 'Праздничный концерт к 8 Марта.', NULL, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY),
(7, 'Квартирник «Осенний блюз»', 1, '2026-11-01 19:00:00', 'Лофт «Чехорда», Санкт-Петербург, Лиговский пр., 50', 'completed', 'Камерный концерт, который уже прошёл.', NULL, NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 30 DAY),
(8, 'Концерт «Первый снег»', 1, '2026-12-01 19:00:00', 'Большой зал «Чехорда», Санкт-Петербург, Невский пр., 100', 'cancelled', 'Концерт отменён организатором.', NULL, NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 3 DAY);

INSERT INTO `orders`
(`id`, `user_id`, `event_id`, `order_date`, `status`, `comment`, `created_at`, `updated_at`)
VALUES
(1, 2, 1, NOW() - INTERVAL 6 DAY, 'active', 'Прошу места ближе к сцене', NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY),
(2, 3, 1, NOW() - INTERVAL 4 DAY, 'active', NULL, NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
(3, 3, 3, NOW() - INTERVAL 3 DAY, 'completed', 'Посетила выставку', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 2 DAY),
(4, 2, 7, NOW() - INTERVAL 35 DAY, 'completed', NULL, NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 31 DAY),
(5, 2, 3, NOW() - INTERVAL 9 DAY, 'cancelled', 'Планы изменились', NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 8 DAY),
(6, 3, 5, NOW() - INTERVAL 2 DAY, 'active', 'Команда «Меломаны»', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY);

INSERT INTO `reviews`
(`id`, `user_id`, `event_id`, `rating`, `comment`, `created_at`, `updated_at`)
VALUES
(1, 2, 7, 5, 'Отличный камерный концерт, очень тёплая атмосфера.', NOW() - INTERVAL 29 DAY, NOW() - INTERVAL 29 DAY),
(2, 3, 1, 4, 'Интересная программа, немного затянуто второе отделение.', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);

ALTER TABLE `users` AUTO_INCREMENT = 4;
ALTER TABLE `event_types` AUTO_INCREMENT = 6;
ALTER TABLE `events` AUTO_INCREMENT = 9;
ALTER TABLE `orders` AUTO_INCREMENT = 7;
ALTER TABLE `reviews` AUTO_INCREMENT = 3;
