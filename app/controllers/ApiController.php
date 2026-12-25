<?php
/**
 * REST API (JSON) с проверкой токена Authorization: Bearer <token>
 * и ограничением метода запроса (только GET).
 *
 * Маршруты:
 *   GET /api/films
 *   GET /api/films/{id}
 *   GET /api/films/{id}/sessions
 *   GET /api/sessions?date=YYYY-MM-DD&genre=...&sort=...&age=16
 *   GET /api/sessions/{id}
 *   GET /api/stats
 */

class ApiController extends Controller
{
    public function handle(string $path = ''): void
    {
        try {
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            if ($method !== 'GET') {
                $this->json([
                    'success' => false,
                    'error' => 'Method Not Allowed',
                    'message' => 'API поддерживает только метод GET.',
                ], 405);
            }

            if (!$this->hasValidToken()) {
                header('WWW-Authenticate: Bearer');
                $this->json([
                    'success' => false,
                    'error' => 'Unauthorized',
                    'message' => 'Укажите корректный токен в заголовке Authorization: Bearer <token>.',
                ], 401);
            }

            $path = trim($path, '/');
            $filmModel = new Film();
            $sessionModel = new Session();

            // GET /api/films
            if ($path === 'films') {
                $films = $filmModel->getAll();
                $this->json([
                    'success' => true,
                    'count' => count($films),
                    'data' => $films,
                ]);
            }

            // GET /api/films/{id}
            if (preg_match('#^films/(\d+)$#', $path, $m)) {
                $film = $filmModel->getById((int)$m[1]);
                if ($film === null) {
                    $this->json(['success' => false, 'error' => 'Not Found'], 404);
                }
                $this->json(['success' => true, 'data' => $film]);
            }

            // GET /api/films/{id}/sessions
            if (preg_match('#^films/(\d+)/sessions$#', $path, $m)) {
                $film = $filmModel->getById((int)$m[1]);
                if ($film === null) {
                    $this->json(['success' => false, 'error' => 'Not Found'], 404);
                }
                $sessions = $sessionModel->getByFilmId((int)$m[1]);
                $this->json([
                    'success' => true,
                    'film' => ['id' => $film['id'], 'title' => $film['title']],
                    'count' => count($sessions),
                    'data' => $sessions,
                ]);
            }

            // GET /api/sessions?date=...&genre=...&sort=...&age=...
            if ($path === 'sessions') {
                $date = isset($_GET['date']) ? trim((string)$_GET['date']) : null;
                if ($date !== null && $date !== '' && !is_valid_date($date)) {
                    $this->json([
                        'success' => false,
                        'error' => 'Bad Request',
                        'message' => 'Параметр date должен быть в формате YYYY-MM-DD.',
                    ], 400);
                }

                $filters = [
                    'date' => $date !== '' ? $date : null,
                    'genre' => isset($_GET['genre']) ? trim((string)$_GET['genre']) : '',
                    'sort' => isset($_GET['sort']) ? (string)$_GET['sort'] : 'time_asc',
                ];

                $sessions = $sessionModel->getFiltered($filters);

                if (isset($_GET['age']) && $_GET['age'] !== '') {
                    $age = (int)$_GET['age'];
                    if ($age < 0 || $age > 130) {
                        $this->json([
                            'success' => false,
                            'error' => 'Bad Request',
                            'message' => 'Параметр age должен быть числом от 0 до 130.',
                        ], 400);
                    }
                    // Функция высшего порядка: фильтр сеансов по возрастному цензу
                    $sessions = array_values(filterCollection(
                        $sessions,
                        static fn(array $s): bool => can_watch($age, (int)$s['age_rating'])
                    ));
                    $filters['age'] = $age;
                }

                $this->json([
                    'success' => true,
                    'count' => count($sessions),
                    'filters' => $filters,
                    'data' => $sessions,
                ]);
            }

            // GET /api/sessions/{id}
            if (preg_match('#^sessions/(\d+)$#', $path, $m)) {
                $session = $sessionModel->getById((int)$m[1]);
                if ($session === null) {
                    $this->json(['success' => false, 'error' => 'Not Found'], 404);
                }
                $this->json(['success' => true, 'data' => $session]);
            }

            // GET /api/stats — сводка JOIN + GROUP BY + HAVING
            if ($path === 'stats') {
                $stats = $sessionModel->getStatsByFilm();
                $this->json([
                    'success' => true,
                    'count' => count($stats),
                    'data' => $stats,
                ]);
            }

            $this->json([
                'success' => false,
                'error' => 'Not Found',
                'message' => 'Неизвестный эндпоинт API.',
            ], 404);
        } catch (Throwable $e) {
            ErrorHandler::log('API error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $this->json([
                'success' => false,
                'error' => 'Internal Server Error',
            ], 500);
        }
    }

    /**
     * Проверка токена в заголовке Authorization.
     */
    private function hasValidToken(): bool
    {
        $header = '';

        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = (string)$_SERVER['HTTP_AUTHORIZATION'];
        } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $header = (string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strtolower((string)$name) === 'authorization') {
                        $header = (string)$value;
                        break;
                    }
                }
            }
        }

        $token = trim($header);
        if (preg_match('/^Bearer\s+(.+)$/i', $token, $m)) {
            $token = trim($m[1]);
        }

        if ($token === '' && !empty($_SERVER['HTTP_X_API_TOKEN'])) {
            $token = trim((string)$_SERVER['HTTP_X_API_TOKEN']);
        }

        return $token !== '' && hash_equals(API_TOKEN, $token);
    }
}
