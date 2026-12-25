# Киноафиша — вариант 9 (PHP 8 / MySQL / MVC + демо на GitHub Pages)

Учебный backend-проект для экзамена МДК.03.02: информационный ресурс кинотеатра
«Киноафиша». Сущности варианта — **фильмы** и **сеансы**, бизнес-логика —
**расчёт возраста зрителя (возрастной ценз)** и **фильтр сеансов по дате**.

> **Демо-стенд на GitHub Pages:** https://san4el0.github.io/kinoafisha/
> Вход администратора: `admin / admin123` (уже подставлен), или «Войти как гость».
>
> GitHub Pages — статический хостинг и **не выполняет PHP/MySQL**. Поэтому в `docs/`
> лежит статическая демо-версия (HTML/CSS/JS + localStorage), приближенно
> повторяющая задания, а оригинальная PHP/MySQL/MVC-реализация сохранена в
> `app/`, `public/`, `views/`, `sql/` и ветке `feature/api`.
> Подробное объяснение отклонений — в [DEVIATIONS.md](DEVIATIONS.md).

Проект расширяет предоставленный скелет без Composer и сторонних библиотек:
нативный PHP 8.x, PDO, собственные роутер, шаблонизатор и обработчик ошибок.

## Возможности

- MVC-архитектура: контроллеры (`app/controllers`), модели (`app/models`),
  представления (`views`), ядро (`app/core`).
- CRUD для фильмов и сеансов (создание, чтение, обновление, удаление).
- Бизнес-логика варианта:
  - расчёт точного возраста зрителя по дате рождения;
  - проверка возрастного ценза (`0+`, `6+`, `12+`, `16+`, `18+`);
  - фильтрация сеансов по дате, жанру и сортировка по времени/цене;
  - скрытие недоступных по возрасту сеансов с подсчётом скрытых.
- Состояние пользователя: сессии и cookies (дата рождения, избранные фильмы,
  недавно просмотренные, простая авторизация администратора).
- REST API в формате JSON с проверкой токена `Authorization: Bearer <token>`
  и ограничением метода запроса.
- Пользовательские функции высшего порядка `filterCollection()` и
  `mapCollection()` для обработки массивов из БД callback-функциями.
- Защита: PDO prepared statements, экранирование вывода, CSRF-токены,
  проверка прав администратора, белый список сортировок.
- Кастомный обработчик ошибок: stack trace пишется в `logs/error.log`,
  на экран выводится только общее сообщение 500.
- Адаптивная вёрстка списков и форм, базовые стили.

## Структура проекта

```
EKZAMENvar9/
├── app/
│   ├── controllers/      HomeController, FilmController, SessionController, AuthController, ApiController
│   ├── core/             Router, Database, Model, Controller, View, ErrorHandler
│   ├── helpers/          functions.php (валидация, ценз, HOF, CSRF, flash)
│   └── models/           Film, Session
├── config/
│   ├── app.php           настройки приложения, админ, токен API
│   ├── db.php            данные подключения к БД (исключён из Git)
│   └── db.example.php    пример конфигурации БД
├── logs/                 logs/error.log (исключён из Git)
├── public/               веб-корень: index.php, .htaccess, assets, router.php
├── sql/
│   └── dump.sql          схема БД, тестовые данные и сложные SQL-запросы
├── sql_dump.sql          копия dump.sql (текст сложного запроса)
├── uploads/              каталог для загрузок (права 777)
├── views/                шаблоны: layouts, partials, home, films, sessions, auth, errors
└── README.md
```

## Развёртывание на виртуальном хостинге (Beget)

1. В панели управления создайте базу данных MySQL/MariaDB (например, `kinoafisha`)
   и запомните логин, пароль и имя БД.
2. Откройте phpMyAdmin → вкладка «Импорт» → выберите `sql/dump.sql`.
   Скрипт создаёт БД `kinoafisha`, таблицы `films` и `sessions` (со связью
   Foreign Key), тестовые данные и выполняет сложные SQL-запросы.
   Если имя БД на хостинге отличается — создайте БД в панели и импортируйте
   только таблицы/данные (или поправьте `CREATE DATABASE`/`USE` в дампе).
3. Скопируйте `config/db.example.php` в `config/db.php` и укажите данные БД:
   `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
4. Загрузите файлы:
   - содержимое папки `public/` — в `public_html` (веб-корень домена);
   - папки `app/`, `config/`, `views/`, `logs/`, `uploads/`, `sql/` —
     на уровень выше `public_html` (в корень аккаунта, рядом с `public_html`).
   Тогда `public/index.php` через `dirname(__DIR__)` найдёт `config/` и `app/`.
   Альтернатива: направить корень сайта на папку `public/`, если хостинг это позволяет.
5. Выставьте права: `logs/` и `uploads/` — `755` или `777` (запись логов и файлов).
6. В панели хостинга выберите PHP 8.x и убедитесь, что включены расширения
   `pdo_mysql` и `mod_rewrite` (для `.htaccess`).
7. Откройте домен в браузере. При необходимости проверьте `logs/error.log`.

## Локальный запуск

Требуются PHP 8.x с `pdo_mysql` и MySQL/MariaDB.

```bash
# 1. Импортировать дамп в локальную БД
mysql -u root -p < sql/dump.sql

# 2. Прописать доступы в config/db.php

# 3. Запустить встроенный сервер PHP из корня проекта
php -S 127.0.0.1:8000 -t public public/router.php
```

Откройте <http://127.0.0.1:8000>. Файл `public/router.php` нужен только для
локального сервера; на хостинге используется `public/.htaccess`.

## Учётные данные

- Администратор: логин `admin`, пароль `admin123` (константы в `config/app.php`,
  на реальном проекте смените пароль).
- API-токен: `kinoafisha-api-token-2026` (константа `API_TOKEN` в `config/app.php`).

## Маршруты

| Метод | URL | Назначение |
|---|---|---|
| GET | `/` | Главная: ближайшие сеансы, возрастной ценз, недавно просмотренные |
| GET | `/films/list` | Список фильмов; `?favorites=1` — только избранные |
| GET | `/films/show/{id}` | Карточка фильма и его сеансы |
| GET | `/films/create` | Форма добавления фильма (админ) |
| POST | `/films/store` | Сохранение фильма (админ) |
| GET | `/films/edit/{id}` | Форма редактирования фильма (админ) |
| POST | `/films/update/{id}` | Обновление фильма (админ) |
| POST | `/films/delete/{id}` | Удаление фильма (админ, каскадно с сеансами) |
| POST | `/films/favorite/{id}` | Добавить/убрать фильм из избранного (сессия) |
| GET | `/sessions/list` | Список сеансов; фильтры `?date=YYYY-MM-DD&genre=...&sort=...` |
| GET | `/sessions/create` | Форма добавления сеанса (админ) |
| POST | `/sessions/store` | Сохранение сеанса (админ) |
| GET | `/sessions/edit/{id}` | Форма редактирования сеанса (админ) |
| POST | `/sessions/update/{id}` | Обновление сеанса (админ) |
| POST | `/sessions/delete/{id}` | Удаление сеанса (админ) |
| POST | `/age` | Сохранить дату рождения, рассчитать возраст |
| POST | `/age/reset` | Сбросить возраст |
| GET/POST | `/admin/login` | Вход администратора |
| POST | `/admin/logout` | Выход администратора |
| GET | `/api/films` | REST API: список фильмов (JSON, нужен токен) |
| GET | `/api/films/{id}` | REST API: фильм по ID |
| GET | `/api/films/{id}/sessions` | REST API: сеансы фильма |
| GET | `/api/sessions?date=YYYY-MM-DD&genre=...&sort=...&age=16` | REST API: сеансы с фильтрами и цензом |
| GET | `/api/sessions/{id}` | REST API: сеанс по ID |
| GET | `/api/stats` | REST API: сводка `JOIN + GROUP BY + HAVING` |
| GET | `/debug/error` | Намеренная ошибка для демонстрации обработчика (задание 6.4) |

## Реализация по пунктам задания

### 1. База данных и PDO

- Таблицы `films` и `sessions` со связью `sessions.film_id → films.id`
  (`ON DELETE CASCADE`), индексы по дате и фильму.
- Сложный SQL-запрос с `JOIN`, `GROUP BY`, `HAVING`, `COUNT`, `AVG`, `SUM`,
  `MIN`, `MAX` находится в `sql/dump.sql` и `sql_dump.sql`:
  сводка по фильмам (число сеансов, средняя и суммарная цена, первый/последний
  сеанс), а также сводка по датам.
- Подключение через PDO в `app/core/Database.php` (Singleton, `ERRMODE_EXCEPTION`,
  `utf8mb4`, обработка исключений с записью в лог).

### 2. MVC и ООП

- Модели `Film` и `Session` наследуют `Model`, реализуют `getAll()`,
  `getById()`, `create()`, `update()` (и `delete()`), используют prepared statements.
- Контроллеры принимают запрос, вызывают модели и передают данные в `View::render()`.
- Маршруты описаны в `public/index.php` через `Router::add()`:
  `/films/list`, `/films/create`, `/films/edit/{id}`, `/sessions/list` и т.д.
- CRUD реализован для фильмов и сеансов; данные сохраняются в БД.

### 3. Бизнес-логика, сессии, функции высшего порядка

- `calculate_age()` — точный возраст по дате рождения (с учётом месяца и дня).
- `can_watch()` — проверка ценза: зритель допускается к сеансу, если его возраст
  не меньше рейтинга (`0+`, `6+`, `12+`, `16+`, `18+`).
- Дата рождения хранится в сессии и в cookie `visitor_birth_date` (30 дней).
- На странице сеансов работает фильтр по дате (`DATE(starts_at) = :date`),
  жанру и сортировка (белый список `time_asc/time_desc/price_asc/price_desc`).
- `filterCollection()` и `mapCollection()` — пользовательские функции высшего
  порядка: принимают массив из БД и callback, применяются в контроллерах для
  фильтрации по цензу и добавления вычисляемых полей.
- Сессии: избранное (`$_SESSION['favorites']`), недавно просмотренные
  (`$_SESSION['recently_viewed']`), авторизация админа, CSRF-токен.
- Cookies: дата рождения `visitor_birth_date`.

### 4. REST API и JSON

- Реализован в ветке `feature/api` (`app/controllers/ApiController.php`),
  маршруты `/api/...` подключены в `public/index.php`.
- Проверка доступа: заголовок `Authorization: Bearer <token>` (сравнение через
  `hash_equals()`); без токена или с неверным токеном возвращается `401`.
- Ограничение метода: API работает только с `GET`; `POST` возвращает `405` JSON.
- Неизвестный эндпоинт — `404` JSON; исключения внутри API не выводят HTML,
  а логируются и возвращают `500` JSON.
- Для передачи заголовка `Authorization` на CGI/FastCGI в `public/.htaccess`
  добавлена строка `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1`.

Примеры запросов:

```bash
TOKEN="kinoafisha-api-token-2026"

# Список фильмов
curl -H "Authorization: Bearer $TOKEN" https://domain/api/films

# Фильм по ID и его сеансы
curl -H "Authorization: Bearer $TOKEN" https://domain/api/films/1
curl -H "Authorization: Bearer $TOKEN" https://domain/api/films/1/sessions

# Сеансы на дату с фильтром по возрасту зрителя (16 лет)
curl -H "Authorization: Bearer $TOKEN" \
  "https://domain/api/sessions?date=2026-12-26&age=16&sort=price_asc"

# Сводка по фильмам (сложный SQL-запрос)
curl -H "Authorization: Bearer $TOKEN" https://domain/api/stats
```

Ответ имеет вид `{"success": true, "count": N, "data": [...]}`;
при ошибке — `{"success": false, "error": "...", "message": "..."}`.

### 5. Фронтенд и шаблонизация

- Шаблоны: `views/layouts/main.php`, partials (`header`, `flash`, `age_form`, `footer`),
  страницы `home/index`, `films/list`, `films/form`, `films/show`,
  `sessions/list`, `sessions/form`, `auth/login`, `errors/404`.
- Данные выводятся через `View::render()` и `View::partial()`, весь вывод
  экранируется функцией `e()`.
- Стили: `public/assets/css/style.css`; небольшой JS — `public/assets/js/app.js`
  (подтверждение удаления, скрытие уведомлений).

### 6. Обработка ошибок и безопасность

- `ErrorHandler` перехватывает ошибки, исключения и fatal-ошибки, пишет время,
  сообщение и stack trace в `logs/error.log`, не показывая трассировку пользователю.
- Демонстрация: откройте `/debug/error` — срабатывает `DivisionByZeroError`,
  ответ 500 содержит только общее сообщение, а в `logs/error.log` появляется
  запись с трассировкой.
- SQL-инъекции исключены prepared statements и белым списком сортировок.
- Формы защищены CSRF-токеном; админ-действия требуют сессию администратора.
- `display_errors` выключен в `public/index.php` и `public/.htaccess`.

## Git: ветвление и слияние

История репозитория демонстрирует ветку `feature/api` и её слияние в `main`.
Команды для воспроизведения:

```bash
git init
git branch -M main
git add .
git commit -m "Base: MVC, CRUD, business logic, sessions, error handler"

git checkout -b feature/api
# ... реализация REST API (задание 4) ...
git add .
git commit -m "Add REST API with token auth"

git checkout main
git merge --no-ff feature/api
git log --graph --oneline --all
```

Просмотр истории: `git log --graph --oneline --decorate --all`.

## Примечания по безопасности

- Не коммитьте `config/db.php` — он в `.gitignore`.
- В учебном проекте пароль администратора и API-токен заданы константами в
  `config/app.php`; на реальном проекте используйте хеширование пароля и
  переменные окружения.
- Каталоги `logs/` и `uploads/` должны быть доступны для записи процессу PHP.
