<?php
/**
 * Контроллер сеансов: список с фильтром по дате и возрастным цензом,
 * CRUD для администратора.
 */

class SessionController extends Controller
{
    private Session $model;
    private Film $filmModel;

    public function __construct()
    {
        $this->model = new Session();
        $this->filmModel = new Film();
    }

    /**
     * Список сеансов: фильтр по дате/жанру, сортировка, учёт возраста зрителя.
     */
    public function index(): void
    {
        $viewerAge = current_age();

        $date = trim((string)($_GET['date'] ?? ''));
        if ($date !== '' && !is_valid_date($date)) {
            flash('error', 'Некорректная дата в фильтре. Показаны все сеансы.');
            $date = '';
        }

        $genre = trim((string)($_GET['genre'] ?? ''));
        $sort = (string)($_GET['sort'] ?? 'time_asc');
        if (!in_array($sort, ['time_asc', 'time_desc', 'price_asc', 'price_desc'], true)) {
            $sort = 'time_asc';
        }

        $sessions = $this->model->getFiltered([
            'date' => $date !== '' ? $date : null,
            'genre' => $genre,
            'sort' => $sort,
        ]);
        $totalBeforeAge = count($sessions);

        // Функция высшего порядка: вычисляем поля для отображения
        $sessions = mapCollection($sessions, static function (array $s) use ($viewerAge): array {
            $rating = (int)$s['age_rating'];
            $s['age_rating_label'] = age_rating_label($rating);
            $s['is_allowed'] = $viewerAge === null ? true : can_watch($viewerAge, $rating);
            $s['starts_formatted'] = format_datetime((string)$s['starts_at']);
            $s['price_formatted'] = format_price((string)$s['price']);
            $s['date_key'] = date('Y-m-d', strtotime((string)$s['starts_at']));
            return $s;
        });

        $hiddenByAge = 0;
        if ($viewerAge !== null) {
            // Функция высшего порядка: фильтруем сеансы по возрастному цензу
            $sessions = filterCollection(
                $sessions,
                static fn(array $s): bool => (bool)$s['is_allowed']
            );
            $hiddenByAge = $totalBeforeAge - count($sessions);
        }

        $this->render('sessions/list', [
            'title' => 'Сеансы — Киноафиша',
            'sessions' => $sessions,
            'dates' => $this->model->getDates(),
            'genres' => $this->model->getGenres(),
            'filters' => ['date' => $date, 'genre' => $genre, 'sort' => $sort],
            'viewerAge' => $viewerAge,
            'hiddenByAge' => $hiddenByAge,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();

        $this->render('sessions/form', [
            'title' => 'Добавление сеанса',
            'session' => [
                'id' => null,
                'film_id' => '',
                'hall' => 'Зал 1',
                'starts_at' => '',
                'price' => '',
            ],
            'films' => $this->filmModel->getAllBasic(),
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
            $this->render('sessions/form', [
                'title' => 'Добавление сеанса',
                'session' => array_merge(['id' => null], $data),
                'films' => $this->filmModel->getAllBasic(),
                'errors' => $errors,
                'isEdit' => false,
            ]);
            return;
        }

        $id = $this->model->create($data);
        flash('success', "Сеанс добавлен (ID: {$id}).");
        $this->redirect(url('/sessions/list'));
    }

    public function edit(int $id): void
    {
        $this->requireAdmin();

        $session = $this->model->getById($id);
        if ($session === null) {
            $this->notFound();
        }

        $this->render('sessions/form', [
            'title' => 'Редактирование сеанса',
            'session' => $session,
            'films' => $this->filmModel->getAllBasic(),
            'errors' => [],
            'isEdit' => true,
        ]);
    }

    public function update(int $id): void
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $session = $this->model->getById($id);
        if ($session === null) {
            $this->notFound();
        }

        [$data, $errors] = $this->validate($_POST);

        if ($errors !== []) {
            $this->render('sessions/form', [
                'title' => 'Редактирование сеанса',
                'session' => array_merge(['id' => $id], $data),
                'films' => $this->filmModel->getAllBasic(),
                'errors' => $errors,
                'isEdit' => true,
            ]);
            return;
        }

        $this->model->update($id, $data);
        flash('success', 'Изменения сеанса сохранены.');
        $this->redirect(url('/sessions/list'));
    }

    public function delete(int $id): void
    {
        $this->requireAdmin();
        $this->checkCsrf();

        if ($this->model->getById($id) === null) {
            $this->notFound();
        }

        $this->model->delete($id);
        flash('success', 'Сеанс удалён.');
        $this->redirect(url('/sessions/list'));
    }

    /**
     * Валидация данных формы сеанса.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function validate(array $input): array
    {
        $rawStartsAt = trim((string)($input['starts_at'] ?? ''));

        $data = [
            'film_id' => (int)($input['film_id'] ?? 0),
            'hall' => trim((string)($input['hall'] ?? '')),
            'starts_at' => $rawStartsAt,
            'price' => trim((string)($input['price'] ?? '')),
        ];

        $errors = [];

        if ($this->filmModel->getById($data['film_id']) === null) {
            $errors['film_id'] = 'Выберите существующий фильм.';
        }

        if ($data['hall'] === '') {
            $errors['hall'] = 'Укажите зал.';
        } elseif (str_length($data['hall']) > 64) {
            $errors['hall'] = 'Название зала не должно превышать 64 символа.';
        }

        $dt = null;
        foreach (['Y-m-d\TH:i', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat($format, $rawStartsAt);
            if ($parsed !== false && $parsed->format($format) === $rawStartsAt) {
                $dt = $parsed;
                break;
            }
        }
        if ($dt === null) {
            $errors['starts_at'] = 'Укажите дату и время сеанса в формате ДД.ММ.ГГГГ ЧЧ:ММ.';
        } else {
            $data['starts_at'] = $dt->format('Y-m-d H:i:s');
        }

        $rawPrice = str_replace(',', '.', $data['price']);
        if ($rawPrice === '' || !is_numeric($rawPrice) || (float)$rawPrice < 0 || (float)$rawPrice > 100000) {
            $errors['price'] = 'Укажите корректную цену (от 0 до 100000).';
        } else {
            $data['price'] = number_format((float)$rawPrice, 2, '.', '');
        }

        return [$data, $errors];
    }
}
