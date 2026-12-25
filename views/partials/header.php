<?php
$age = current_age();
$favoritesCount = isset($_SESSION['favorites']) && is_array($_SESSION['favorites'])
    ? count($_SESSION['favorites'])
    : 0;
?>
<header class="site-header">
    <div class="header-inner">
        <a class="logo" href="<?= e(url('/')) ?>">🎬 <?= e(APP_NAME) ?></a>
        <nav class="main-nav">
            <a href="<?= e(url('/')) ?>">Главная</a>
            <a href="<?= e(url('/films/list')) ?>">Фильмы</a>
            <a href="<?= e(url('/sessions/list')) ?>">Сеансы</a>
            <a href="<?= e(url('/films/list?favorites=1')) ?>">Избранное (<?= $favoritesCount ?>)</a>
        </nav>
        <div class="header-status">
            <?php if ($age !== null): ?>
                <span class="pill" title="Возрастной ценз учитывается при показе сеансов">Возраст: <?= $age ?> лет</span>
            <?php endif; ?>
            <?php if (is_admin_user()): ?>
                <span class="pill pill-admin">Администратор</span>
                <form method="post" action="<?= e(url('/admin/logout')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline">Выйти</button>
                </form>
            <?php else: ?>
                <a class="btn btn-sm btn-outline" href="<?= e(url('/admin/login')) ?>">Вход</a>
            <?php endif; ?>
        </div>
    </div>
</header>
