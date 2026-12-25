<?php
$age = current_age();
$user = current_user();
$favoritesCount = favorites_count();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isCurrent = static fn(string $path): string => $currentPath === $path ? 'active' : '';
?>
<header class="site-header">
    <div class="header-inner">
        <a class="logo" href="<?= e(url('/')) ?>" aria-label="Киноафиша — на главную">
            <img src="<?= e(url('/assets/img/logo.svg')) ?>" alt="" class="logo-mark">
            <span>Киноафиша</span>
        </a>

        <nav class="main-nav" aria-label="Основная навигация">
            <a class="<?= $isCurrent('/') ?>" href="<?= e(url('/')) ?>">Главная</a>
            <a class="<?= $isCurrent('/films/list') ?>" href="<?= e(url('/films/list')) ?>">Фильмы</a>
            <a class="<?= $isCurrent('/sessions/list') ?>" href="<?= e(url('/sessions/list')) ?>">Сеансы</a>
            <a href="<?= e(url('/films/list?favorites=1')) ?>">Избранное</a>
        </nav>

        <div class="header-status">
            <?php if ($age !== null): ?>
                <span class="pill pill-age" title="Возрастной ценз учитывается при показе сеансов">Возраст: <?= $age ?> лет</span>
            <?php endif; ?>

            <span class="pill" title="Избранные фильмы">★ <?= (int)$favoritesCount ?></span>

            <?php if ($user !== null): ?>
                <span class="user-chip">
                    <span class="avatar"><?= e(first_letter((string)($user['name'] ?? 'Г'))) ?></span>
                    <span class="pill <?= ($user['role'] ?? '') === 'admin' ? 'pill-admin' : 'pill-user' ?>">
                        <?= e($user['name'] ?? 'Пользователь') ?>
                    </span>
                </span>
                <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline">Выйти</button>
                </form>
            <?php else: ?>
                <a class="btn btn-sm btn-outline" href="<?= e(url('/login')) ?>">Войти</a>
                <a class="btn btn-sm" href="<?= e(url('/register')) ?>">Регистрация</a>
            <?php endif; ?>
        </div>
    </div>
</header>
