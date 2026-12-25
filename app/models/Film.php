<?php
/**
 * Модель «Фильм».
 */

class Film extends Model
{
    protected string $table = 'films';

    public const AGE_RATINGS = [0, 6, 12, 16, 18];

    /**
     * Все фильмы с количеством сеансов (JOIN + GROUP BY).
     */
    public function getAll(): array
    {
        $sql = "SELECT f.*, COUNT(s.id) AS sessions_count
                FROM films f
                LEFT JOIN sessions s ON s.film_id = f.id
                GROUP BY f.id
                ORDER BY f.title ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Краткий список фильмов для выпадающего списка сеансов.
     */
    public function getAllBasic(): array
    {
        return $this->db->query(
            "SELECT id, title, age_rating FROM films ORDER BY title ASC"
        )->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $sql = "SELECT f.*, COUNT(s.id) AS sessions_count
                FROM films f
                LEFT JOIN sessions s ON s.film_id = f.id
                WHERE f.id = :id
                GROUP BY f.id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO films (title, genre, duration_min, age_rating, description)
             VALUES (:title, :genre, :duration_min, :age_rating, :description)"
        );
        $stmt->execute([
            'title' => $data['title'],
            'genre' => $data['genre'],
            'duration_min' => (int)$data['duration_min'],
            'age_rating' => (int)$data['age_rating'],
            'description' => $data['description'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE films
             SET title = :title,
                 genre = :genre,
                 duration_min = :duration_min,
                 age_rating = :age_rating,
                 description = :description
             WHERE id = :id"
        );
        return $stmt->execute([
            'id' => $id,
            'title' => $data['title'],
            'genre' => $data['genre'],
            'duration_min' => (int)$data['duration_min'],
            'age_rating' => (int)$data['age_rating'],
            'description' => $data['description'] ?? null,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM films WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
