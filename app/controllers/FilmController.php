<?php
/**
 * Контроллер фильмов: список, просмотр, создание, редактирование, избранное.
 */

class FilmController extends Controller
{
    private Film $model;

    public function __construct()
    {
        $this->model = new Film();
    }

    /**
     * Список фильмов с избранным и отметкой возрастного ценза.
     */
    public function index(): void
    {
        $viewerAge = current_age();
        $favorites = $_SESSION['favorites'] ?? [];
        if (!is_array($favorites)) {
            $favorites = [];
        }
        $favorites = array_map('intval', $favorites);

        $films = $this->model->getAll();

        // Функция высшего порядка: добавляем вычисляемые признаки к данным из БД
        $films = mapCollection($films, static function (array $film) use ($viewerAge, $favorites): array {
            $rating = (int)$film['age_rating'];
            $film['age_rating_label'] = age_rating_label($rating);
            $film['is_favorite'] = in_array((int)$film['id'], $favorites, true);
            $film['is_allowed'] = $viewerAge === null ? true : can_watch($viewerAge, $rating);
            return $film;
        });

        $onlyFavorites = isset($_GET['favorites']) && $_GET['favorites'] === '1';
        if ($onlyFavorites) {
            $films = filterCollection(
                $films,
                static fn(array $film): bool => (bool)$film['is_favorite']
            );
        }

        $recentIds = $_SESSION['recently_viewed'] ?? [];
        $recentIds = is_array($recentIds) ? array_map('intval', $recentIds) : [];

        $this->render('films/list', [
            'title' => 'Фильмы — Киноафиша',
            'films' => $films,
            'onlyFavorites' => $onlyFavorites,
            'favoritesCount' => count($favorites),
            'viewerAge' => $viewerAge,
            'recentIds' => $recentIds,
        ]);
    }

    /**
     * Страница фильма + запоминание «недавно просмотренных».
     */
    public function show(int $id): void
    {
        $film = $this->model->getById($id);
        if ($film === null) {
            $this->notFound();
        }

        // Недавно просмотренные (сессия), не более 5
        $recent = $_SESSION['recently_viewed'] ?? [];
        $recent = is_array($recent) ? array_map('intval', $recent) : [];
        $recent = array_values(array_filter($recent, static fn(int $filmId): bool => $filmId !== $id));
        array_unshift($recent, $id);
        $_SESSION['recently_viewed'] = array_slice($recent, 0, 5);

        $viewerAge = current_age();
        $rating = (int)$film['age_rating'];
        $film['age_rating_label'] = age_rating_label($rating);
        $film['is_allowed'] = $viewerAge === null ? true : can_watch($viewerAge, $rating);

        $favorites = $_SESSION['favorites'] ?? [];
        $film['is_favorite'] = in_array($id, array_map('intval', is_array($favorites) ? $favorites : []), true);

        $sessionModel = new Session();
        $sessions = $sessionModel->getByFilmId($id);
        $sessions = mapCollection($sessions, static function (array $s) use ($viewerAge): array {
            $sessionRating = (int)$s['age_rating'];
            $s['age_rating_label'] = age_rating_label($sessionRating);
            $s['is_allowed'] = $viewerAge === null ? true : can_watch($viewerAge, $sessionRating);
            $s['starts_formatted'] = format_datetime((string)$s['starts_at']);
            $s['price_formatted'] = format_price((string)$s['price']);
            return $s;
        });

        $this->render('films/show', [
            'title' => $film['title'] . ' — Киноафиша',
            'film' => $film,
            'sessions' => $sessions,
            'viewerAge' => $viewerAge,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();

        $this->render('films/form', [
            'title' => 'Добавление фильма',
            'film' => [
                'id' => null,
                'title' => '',
                'genre' => '',
                'duration_min' => 90,
                'age_rating' => 0,
                'description' => '',
            ],
            'errors' => [],
            'isEdit' => false,
        ]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $this->checkCsrf();

        [$data, $errors] = $this->validate($_POST);

        if ($errors !== []) {
            $this->render('films/form', [
                'title' => 'Добавление фильма',
                'film' => array_merge(['id' => null], $data),
                'errors' => $errors,
                'isEdit' => false,
            ]);
            return;
        }

        $id = $this->model->create($data);
        flash('success', "Фильм добавлен (ID: {$id}).");
        $this->redirect(url('/films/list'));
    }

    public function edit(int $id): void
    {
        $this->requireAdmin();

        $film = $this->model->getById($id);
        if ($film === null) {
            $this->notFound();
        }

        $this->render('films/form', [
            'title' => 'Редактирование фильма',
            'film' => $film,
            'errors' => [],
            'isEdit' => true,
        ]);
    }

    public function update(int $id): void
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $film = $this->model->getById($id);
        if ($film === null) {
            $this->notFound();
        }

        [$data, $errors] = $this->validate($_POST);

        if ($errors !== []) {
            $this->render('films/form', [
                'title' => 'Редактирование фильма',
                'film' => array_merge(['id' => $id], $data),
                'errors' => $errors,
                'isEdit' => true,
            ]);
            return;
        }

        $this->model->update($id, $data);
        flash('success', 'Изменения фильма сохранены.');
        $this->redirect(url('/films/list'));
    }

    public function delete(int $id): void
    {
        $this->requireAdmin();
        $this->checkCsrf();

        if ($this->model->getById($id) === null) {
            $this->notFound();
        }

        $this->model->delete($id);

        // Удаляем фильм из избранного в сессии
        if (!empty($_SESSION['favorites']) && is_array($_SESSION['favorites'])) {
            $_SESSION['favorites'] = array_values(array_filter(
                array_map('intval', $_SESSION['favorites']),
                static fn(int $filmId): bool => $filmId !== $id
            ));
        }

        flash('success', 'Фильм удалён (вместе с его сеансами).');
        $this->redirect(url('/films/list'));
    }

    /**
     * Добавление/удаление фильма из избранного (сессия).
     */
    public function favorite(int $id): void
    {
        $this->checkCsrf();

        if ($this->model->getById($id) === null) {
            $this->notFound();
        }

        $favorites = $_SESSION['favorites'] ?? [];
        $favorites = is_array($favorites) ? array_map('intval', $favorites) : [];

        if (in_array($id, $favorites, true)) {
            $favorites = array_values(array_filter($favorites, static fn(int $filmId): bool => $filmId !== $id));
            flash('success', 'Фильм удалён из избранного.');
        } else {
            $favorites[] = $id;
            flash('success', 'Фильм добавлен в избранное.');
        }

        $_SESSION['favorites'] = array_values(array_unique($favorites));
        $this->back(url('/films/list'));
    }

    /**
     * Валидация данных формы фильма.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function validate(array $input): array
    {
        $data = [
            'title' => trim((string)($input['title'] ?? '')),
            'genre' => trim((string)($input['genre'] ?? '')),
            'duration_min' => (int)($input['duration_min'] ?? 0),
            'age_rating' => (int)($input['age_rating'] ?? 0),
            'description' => trim((string)($input['description'] ?? '')),
        ];

        $errors = [];

        if ($data['title'] === '') {
            $errors['title'] = 'Укажите название фильма.';
        } elseif (str_length($data['title']) > 255) {
            $errors['title'] = 'Название не должно превышать 255 символов.';
        }

        if ($data['genre'] === '') {
            $errors['genre'] = 'Укажите жанр.';
        } elseif (str_length($data['genre']) > 100) {
            $errors['genre'] = 'Жанр не должен превышать 100 символов.';
        }

        if ($data['duration_min'] < 1 || $data['duration_min'] > 600) {
            $errors['duration_min'] = 'Длительность должна быть от 1 до 600 минут.';
        }

        if (!in_array($data['age_rating'], Film::AGE_RATINGS, true)) {
            $errors['age_rating'] = 'Выберите допустимый возрастной рейтинг.';
        }

        if (str_length($data['description']) > 5000) {
            $errors['description'] = 'Описание не должно превышать 5000 символов.';
        }

        return [$data, $errors];
    }
}
