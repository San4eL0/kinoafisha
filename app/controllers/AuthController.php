<?php
/**
 * Простая авторизация администратора (сессия).
 */

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if ($this->isAdmin()) {
            $this->redirect(url('/films/list'));
        }

        $this->render('auth/login', [
            'title' => 'Вход администратора — Киноафиша',
        ], 'main');
    }

    public function login(): void
    {
        $this->checkCsrf();

        $login = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (hash_equals(ADMIN_LOGIN, $login) && hash_equals(ADMIN_PASSWORD, $password)) {
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            flash('success', 'Вы вошли как администратор.');
            $this->redirect(url('/sessions/list'));
        }

        flash('error', 'Неверный логин или пароль.');
        $this->redirect(url('/admin/login'));
    }

    public function logout(): void
    {
        $this->checkCsrf();
        unset($_SESSION['admin_authenticated']);
        session_regenerate_id(true);
        flash('success', 'Вы вышли из режима администратора.');
        $this->redirect(url('/'));
    }
}
