<?php
/**
 * Модель «Пользователь».
 */

class User extends Model
{
    protected string $table = 'users';

    public function findByLogin(string $login): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE login = :login OR email = :login LIMIT 1"
        );
        $stmt->execute(['login' => $login]);
        return $stmt->fetch() ?: null;
    }

    public function loginExists(string $login): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE login = :login");
        $stmt->execute(['login' => $login]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, login, phone, password_hash, role)
             VALUES (:name, :email, :login, :phone, :password_hash, :role)"
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'login' => $data['login'],
            'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'password_hash' => password_hash((string)$data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'] ?? 'user',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE users SET name = :name, email = :email, login = :login, phone = :phone, role = :role";
        $params = [
            'id' => $id,
            'name' => $data['name'],
            'email' => $data['email'],
            'login' => $data['login'],
            'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'role' => $data['role'] ?? 'user',
        ];
        if (!empty($data['password'])) {
            $sql .= ", password_hash = :password_hash";
            $params['password_hash'] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        }
        $sql .= " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}
