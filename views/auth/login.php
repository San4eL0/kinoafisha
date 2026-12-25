<section class="auth-wrap">
    <div class="auth-card">
        <div class="auth-brand">
            <img src="<?= e(url('/assets/img/logo.svg')) ?>" alt="" class="logo-mark">
            <span><?= e(APP_NAME) ?></span>
        </div>

        <div class="auth-tabs">
            <a class="auth-tab active" href="<?= e(url('/login')) ?>">Вход</a>
            <a class="auth-tab" href="<?= e(url('/register')) ?>">Регистрация</a>
        </div>

        <h1>Рады видеть снова</h1>
        <p class="muted">Войдите в аккаунт, чтобы хранить избранное и управлять афишей.</p>

        <form method="post" action="<?= e(url('/login')) ?>">
            <?= csrf_field() ?>

            <div class="field">
                <label for="login">Логин или email</label>
                <input type="text" id="login" name="login" required autocomplete="username" placeholder="admin или you@example.com">
            </div>

            <div class="field">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Ваш пароль">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-lg btn-block">Войти</button>
            </div>
        </form>

        <div class="auth-hint">
            <b>Демо-администратор:</b> <code>admin</code> / <code>admin123</code> — может добавлять фильмы и сеансы.
        </div>

        <p class="auth-switch">Ещё нет аккаунта? <a href="<?= e(url('/register')) ?>">Зарегистрироваться</a></p>
    </div>
</section>
