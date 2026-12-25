<section class="auth-wrap">
    <div class="form-card auth-card">
        <h1>Вход администратора</h1>
        <p class="muted">Доступ к созданию и редактированию фильмов и сеансов.</p>

        <form method="post" action="<?= e(url('/admin/login')) ?>">
            <?= csrf_field() ?>

            <div class="field">
                <label for="login">Логин</label>
                <input type="text" id="login" name="login" required autocomplete="username">
            </div>

            <div class="field">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Войти</button>
                <a class="btn btn-outline" href="<?= e(url('/')) ?>">На главную</a>
            </div>
        </form>
    </div>
</section>
