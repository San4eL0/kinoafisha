<?php
/**
 * Модель «Сеанс».
 */

class Session extends Model
{
    protected string $table = 'sessions';

    /**
     * Все сеансы с данными фильма (JOIN).
     */
    public function getAll(): array
    {
        $sql = "SELECT s.*, f.title, f.genre, f.duration_min, f.age_rating
                FROM sessions s
                INNER JOIN films f ON f.id = s.film_id
                ORDER BY s.starts_at ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $sql = "SELECT s.*, f.title, f.genre, f.duration_min, f.age_rating
                FROM sessions s
                INNER JOIN films f ON f.id = s.film_id
                WHERE s.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Сеансы одного фильма.
     */
    public function getByFilmId(int $filmId): array
    {
        $sql = "SELECT s.*, f.title, f.genre, f.duration_min, f.age_rating
                FROM sessions s
                INNER JOIN films f ON f.id = s.film_id
                WHERE s.film_id = :film_id
                ORDER BY s.starts_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['film_id' => $filmId]);
        return $stmt->fetchAll();
    }

    /**
     * Бизнес-логика: фильтрация сеансов по дате и жанру, сортировка.
     * Все значения передаются через подготовленные выражения (prepared statements).
     *
     * @param array{date?: ?string, genre?: string, sort?: string} $filters
     */
    public function getFiltered(array $filters = []): array
    {
        $where = [];
        $params = [];

        $date = $filters['date'] ?? null;
        if (is_string($date) && $date !== '' && is_valid_date($date)) {
            $where[] = 'DATE(s.starts_at) = :date';
            $params['date'] = $date;
        }

        $genre = trim((string)($filters['genre'] ?? ''));
        if ($genre !== '') {
            $where[] = 'f.genre = :genre';
            $params['genre'] = $genre;
        }

        // Белый список сортировок — защита от SQL-инъекции через ORDER BY.
        $sortMap = [
            'time_asc' => 's.starts_at ASC',
            'time_desc' => 's.starts_at DESC',
            'price_asc' => 's.price ASC',
            'price_desc' => 's.price DESC',
        ];
        $sortKey = (string)($filters['sort'] ?? 'time_asc');
        $orderBy = $sortMap[$sortKey] ?? $sortMap['time_asc'];

        $sql = "SELECT s.*, f.title, f.genre, f.duration_min, f.age_rating
                FROM sessions s
                INNER JOIN films f ON f.id = s.film_id";
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getByDate(string $date): array
    {
        return $this->getFiltered(['date' => $date]);
    }

    /**
     * Ближайшие сеансы (для главной страницы).
     */
    public function getUpcoming(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        $sql = "SELECT s.*, f.title, f.genre, f.duration_min, f.age_rating
                FROM sessions s
                INNER JOIN films f ON f.id = s.film_id
                WHERE s.starts_at >= NOW()
                ORDER BY s.starts_at ASC
                LIMIT $limit";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Уникальные даты сеансов для фильтра-выпадающего списка.
     */
    public function getDates(): array
    {
        return $this->db->query(
            "SELECT DISTINCT DATE(starts_at) AS session_date
             FROM sessions
             ORDER BY session_date ASC"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Уникальные жанры фильмов для фильтра.
     */
    public function getGenres(): array
    {
        return $this->db->query(
            "SELECT DISTINCT genre FROM films ORDER BY genre ASC"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO sessions (film_id, hall, starts_at, price)
             VALUES (:film_id, :hall, :starts_at, :price)"
        );
        $stmt->execute([
            'film_id' => (int)$data['film_id'],
            'hall' => $data['hall'],
            'starts_at' => $data['starts_at'],
            'price' => $data['price'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE sessions
             SET film_id = :film_id,
                 hall = :hall,
                 starts_at = :starts_at,
                 price = :price
             WHERE id = :id"
        );
        return $stmt->execute([
            'id' => $id,
            'film_id' => (int)$data['film_id'],
            'hall' => $data['hall'],
            'starts_at' => $data['starts_at'],
            'price' => $data['price'],
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM sessions WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Сложный аналитический запрос: JOIN + GROUP BY + HAVING + агрегатные функции.
     * Используется в REST API (/api/stats).
     */
    public function getStatsByFilm(): array
    {
        $sql = "SELECT
                    f.id,
                    f.title,
                    f.genre,
                    f.age_rating,
                    COUNT(s.id) AS sessions_count,
                    ROUND(AVG(s.price), 2) AS avg_price,
                    SUM(s.price) AS total_price_sum,
                    MIN(s.starts_at) AS first_session,
                    MAX(s.starts_at) AS last_session
                FROM films f
                INNER JOIN sessions s ON s.film_id = f.id
                GROUP BY f.id, f.title, f.genre, f.age_rating
                HAVING COUNT(s.id) >= 2 AND AVG(s.price) >= 300
                ORDER BY sessions_count DESC, avg_price DESC";
        return $this->db->query($sql)->fetchAll();
    }
}
