<?php
/**
 * Авторизация и регистрация пользователей (сессия + MySQL).
 */

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (current_user() !== null) {
            $this->redirect(url('/'));
        }

        $this->render('auth/login', [
            'title' => 'Вход — Киноафиша',
        ], 'main');
    }

    public function registerForm(): void
    {
        if (current_user() !== null) {
            $this->redirect(url('/'));
        }

        $this->render('auth/register', [
            'title' => 'Регистрация — Киноафиша',
        ], 'main');
    }

    public function login(): void
    {
        $this->checkCsrf();

        $login = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $user = null;

        try {
            $userModel = new User();
            $found = $userModel->findByLogin($login);
            if ($found !== null && password_verify($password, (string)$found['password_hash'])) {
                $user = $found;
            }
        } catch (Throwable $e) {
            ErrorHandler::log('Login DB error: ' . $e->getMessage());
        }

        // Резервный вход администратора из конфигурации, если таблица users ещё не заполнена.
        if ($user === null && hash_equals(ADMIN_LOGIN, $login) && hash_equals(ADMIN_PASSWORD, $password)) {
            $user = [
                'id' => 0,
                'name' => 'Администратор',
                'email' => '',
                'login' => ADMIN_LOGIN,
                'role' => 'admin',
            ];
        }

        if ($user === null) {
            flash('error', 'Неверный логин или пароль.');
            $this->redirect(url('/login'));
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => (string)$user['name'],
            'login' => (string)$user['login'],
            'email' => (string)$user['email'],
            'role' => (string)$user['role'],
        ];
        if ($user['role'] === 'admin') {
            $_SESSION['admin_authenticated'] = true;
        } else {
            unset($_SESSION['admin_authenticated']);
        }

        flash('success', 'С возвращением, ' . $user['name'] . '!');
        $this->redirect(url('/'));
    }

    public function register(): void
    {
        $this->checkCsrf();

        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $login = strtolower(trim((string)($_POST['login'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');

        $errors = [];
        if (str_length($name) < 2) {
            $errors[] = 'Укажите имя (минимум 2 символа).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Укажите корректный email.';
        }
        if (!preg_match('/^[a-z0-9_]{3,20}$/', $login)) {
            $errors[] = 'Логин: 3–20 символов, латиница, цифры и _.';
        }
        if (str_length($password) < 6) {
            $errors[] = 'Пароль должен содержать минимум 6 символов.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Пароли не совпадают.';
        }

        try {
            $userModel = new User();
            if ($login !== '' && $userModel->loginExists($login)) {
                $errors[] = 'Такой логин уже занят.';
            }
            if ($email !== '' && $userModel->emailExists($email)) {
                $errors[] = 'Этот email уже зарегистрирован.';
            }
        } catch (Throwable $e) {
            ErrorHandler::log('Registration DB error: ' . $e->getMessage());
            $errors[] = 'Не удалось проверить данные в базе. Попробуйте позже.';
        }

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            $this->redirect(url('/register'));
        }

        try {
            $userId = $userModel->create([
                'name' => $name,
                'email' => $email,
                'login' => $login,
                'phone' => $phone,
                'password' => $password,
                'role' => 'user',
            ]);
        } catch (Throwable $e) {
            ErrorHandler::log('Registration error: ' . $e->getMessage());
            flash('error', 'Не удалось создать аккаунт. Попробуйте позже.');
            $this->redirect(url('/register'));
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $userId,
            'name' => $name,
            'login' => $login,
            'email' => $email,
            'role' => 'user',
        ];
        unset($_SESSION['admin_authenticated']);

        flash('success', 'Аккаунт создан. Добро пожаловать, ' . $name . '!');
        $this->redirect(url('/'));
    }

    public function logout(): void
    {
        $this->checkCsrf();
        unset($_SESSION['user'], $_SESSION['admin_authenticated']);
        session_regenerate_id(true);
        flash('success', 'Вы вышли из аккаунта.');
        $this->redirect(url('/'));
    }
}
