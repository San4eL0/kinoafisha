-- Схема и данные для развёртывания на хостинге (без CREATE DATABASE / USE).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS films;
DROP TABLE IF EXISTS users;

CREATE TABLE films (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    genre VARCHAR(100) NOT NULL,
    duration_min SMALLINT UNSIGNED NOT NULL DEFAULT 90,
    age_rating TINYINT UNSIGNED NOT NULL DEFAULT 0,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_films_genre (genre)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE sessions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    film_id INT UNSIGNED NOT NULL,
    hall VARCHAR(64) NOT NULL,
    starts_at DATETIME NOT NULL,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sessions_film_id (film_id),
    KEY idx_sessions_starts_at (starts_at),
    CONSTRAINT fk_sessions_film FOREIGN KEY (film_id) REFERENCES films (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    email VARCHAR(120) NOT NULL,
    login VARCHAR(20) NOT NULL,
    phone VARCHAR(30) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_login (login)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO films (id, title, genre, duration_min, age_rating, description) VALUES
(1, 'Тайна старого маяка', 'Детектив', 112, 12, 'Молодой журналист расследует исчезновение смотрителя маяка и находит старую карту.'),
(2, 'Космический рейс', 'Фантастика', 128, 6, 'Экипаж исследовательского корабля отправляется к неизвестной планете.'),
(3, 'Лесные приключения', 'Анимация', 86, 0, 'Весёлые зверята спасают лес от лесорубов и учатся дружбе.'),
(4, 'Последний рубеж', 'Боевик', 134, 18, 'Отряд спецназа должен остановить контрабандистов на границе.'),
(5, 'Письма из прошлого', 'Драма', 118, 16, 'История семьи, восстановленная по письмам, найденным на чердаке.'),
(6, 'Смешные каникулы', 'Комедия', 96, 12, 'Две семьи случайно снимают один и тот же дом на летний отпуск.');

INSERT INTO sessions (film_id, hall, starts_at, price) VALUES
(1, 'Зал 1', TIMESTAMP(CURDATE(), '10:00:00'), 350.00),
(2, 'Зал 2', TIMESTAMP(CURDATE(), '12:00:00'), 420.00),
(3, 'Зал 3', TIMESTAMP(CURDATE(), '14:00:00'), 280.00),
(5, 'Зал 1', TIMESTAMP(CURDATE(), '18:00:00'), 450.00),
(4, 'Зал 2', TIMESTAMP(CURDATE(), '21:30:00'), 550.00),
(1, 'Зал 2', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:30:00'), 380.00),
(2, 'Зал 1', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '15:00:00'), 450.00),
(6, 'Зал 3', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '17:00:00'), 300.00),
(4, 'Зал 1', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '20:00:00'), 600.00),
(5, 'Зал 2', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '22:00:00'), 480.00),
(3, 'Зал 2', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00'), 270.00),
(6, 'Зал 1', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '13:00:00'), 320.00),
(1, 'Зал 3', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:30:00'), 400.00),
(2, 'Зал 3', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '21:00:00'), 470.00),
(6, 'Зал 2', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '12:00:00'), 310.00),
(5, 'Зал 3', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '19:30:00'), 500.00),
(4, 'Зал 3', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 4 DAY), '20:30:00'), 580.00);

INSERT INTO users (name, email, login, phone, password_hash, role) VALUES
('Администратор', 'admin@kinoafisha.local', 'admin', NULL, '$2y$10$nnaiZtVui4gRVudVTafYPu.ANN4Lu7smv4coXOjyKPf7UTsXbqXMS', 'admin');

SET FOREIGN_KEY_CHECKS = 1;
