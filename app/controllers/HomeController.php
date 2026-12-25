<?php
/**
 * Главная страница: ближайшие сеансы, возрастной ценз, недавно просмотренные.
 */

class HomeController extends Controller
{
    public function index(): void
    {
        $sessionModel = new Session();
        $filmModel = new Film();

        $viewerAge = current_age();
        $sessions = $sessionModel->getUpcoming(10);

        // Функция высшего порядка: добавляем вычисляемые поля к данным из БД
        $sessions = mapCollection($sessions, static function (array $s) use ($viewerAge): array {
            $rating = (int)$s['age_rating'];
            $s['age_rating_label'] = age_rating_label($rating);
            $s['is_allowed'] = $viewerAge === null ? true : can_watch($viewerAge, $rating);
            $s['starts_formatted'] = format_datetime((string)$s['starts_at']);
            $s['price_formatted'] = format_price((string)$s['price']);
            return $s;
        });

        $hiddenByAge = 0;
        if ($viewerAge !== null) {
            $before = count($sessions);
            // Функция высшего порядка: оставляем сеансы, разрешённые по возрасту
            $sessions = filterCollection(
                $sessions,
                static fn(array $s): bool => (bool)$s['is_allowed']
            );
            $hiddenByAge = $before - count($sessions);
        }

        // Недавно просмотренные фильмы (сессия)
        $recentFilms = [];
        $recentIds = $_SESSION['recently_viewed'] ?? [];
        if (is_array($recentIds)) {
            foreach ($recentIds as $filmId) {
                $film = $filmModel->getById((int)$filmId);
                if ($film !== null) {
                    $recentFilms[] = $film;
                }
            }
        }

        $this->render('home/index', [
            'title' => 'Киноафиша — главная',
            'sessions' => $sessions,
            'hiddenByAge' => $hiddenByAge,
            'viewerAge' => $viewerAge,
            'recentFilms' => $recentFilms,
        ]);
    }

    /**
     * Сохранение даты рождения зрителя в сессии и cookie, расчёт возраста.
     */
    public function setAge(): void
    {
        $this->checkCsrf();

        $birthDate = trim((string)($_POST['birth_date'] ?? ''));
        $age = calculate_age($birthDate);

        if ($age === null) {
            flash('error', 'Укажите корректную дату рождения (не в будущем).');
            $this->back(url('/sessions/list'));
        }

        $_SESSION['birth_date'] = $birthDate;
        setcookie('visitor_birth_date', $birthDate, [
            'expires' => time() + 86400 * 30,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        flash(
            'success',
            "Ваш возраст: {$age} лет. Показаны сеансы, разрешённые по возрастному цензу."
        );
        $this->back(url('/sessions/list'));
    }

    /**
     * Сброс возраста (удаление из сессии и cookie).
     */
    public function resetAge(): void
    {
        $this->checkCsrf();
        unset($_SESSION['birth_date']);
        setcookie('visitor_birth_date', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        flash('success', 'Возраст сброшен — показываются все сеансы.');
        $this->back(url('/sessions/list'));
    }

    /**
     * Намеренная ошибка для демонстрации кастомного обработчика (задание 6.4).
     * Вызывается по адресу /debug/error.
     */
    public function debugError(): void
    {
        // Намеренное деление на ноль: DivisionByZeroError перехватит ErrorHandler
        // и запишет stack trace в logs/error.log, не показывая его пользователю.
        $divider = 0;
        $result = 100 / $divider;
        echo $result;
    }
}
