<?php
$user = current_user();
?>
<footer class="site-footer">
    &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · учебный проект ·
    <?php if ($user === null): ?>
        <a href="<?= e(url('/login')) ?>">Вход</a> ·
        <a href="<?= e(url('/register')) ?>">Регистрация</a>
    <?php else: ?>
        Вы вошли как <?= e($user['name'] ?? 'пользователь') ?>
    <?php endif; ?>
</footer>
