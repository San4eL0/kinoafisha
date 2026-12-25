<section class="auth-wrap">
    <div class="auth-card">
        <div class="auth-brand">
            <img src="<?= e(url('/assets/img/logo.svg')) ?>" alt="" class="logo-mark">
            <span><?= e(APP_NAME) ?></span>
        </div>

        <div class="auth-tabs">
            <a class="auth-tab" href="<?= e(url('/login')) ?>">Вход</a>
            <a class="auth-tab active" href="<?= e(url('/register')) ?>">Регистрация</a>
        </div>

        <h1>Создать аккаунт</h1>
        <p class="muted">Регистрация сохраняет пользователя в базе данных MySQL.</p>

        <form method="post" action="<?= e(url('/register')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="name">Имя *</label>
                <input type="text" id="name" name="name" maxlength="60" required value="<?= e(old('name')) ?>" placeholder="Например, Анна">
            </div>

            <div class="field">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" maxlength="120" required value="<?= e(old('email')) ?>" placeholder="you@example.com">
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="login">Логин *</label>
                    <input type="text" id="login" name="login" maxlength="20" required value="<?= e(old('login')) ?>" placeholder="anna">
                </div>
                <div class="field">
                    <label for="phone">Телефон</label>
                    <input type="tel" id="phone" name="phone" maxlength="30" value="<?= e(old('phone')) ?>" placeholder="+7 900 000-00-00">
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="password">Пароль *</label>
                    <input type="password" id="password" name="password" minlength="6" required placeholder="Минимум 6 символов">
                </div>
                <div class="field">
                    <label for="password_confirm">Повторите пароль *</label>
                    <input type="password" id="password_confirm" name="password_confirm" minlength="6" required placeholder="Ещё раз">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-lg btn-block">Зарегистрироваться</button>
            </div>
        </form>

        <p class="auth-switch">Уже есть аккаунт? <a href="<?= e(url('/login')) ?>">Войти</a></p>
    </div>
</section>
