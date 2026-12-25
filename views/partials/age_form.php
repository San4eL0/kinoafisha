<?php
$age = current_age();
$birthDate = isset($_SESSION['birth_date']) && is_string($_SESSION['birth_date'])
    ? $_SESSION['birth_date']
    : '';
?>
<div class="age-panel">
    <form method="post" action="<?= e(url('/age')) ?>" class="age-form">
        <?= csrf_field() ?>
        <label for="birth_date">Дата рождения (расчёт возрастного ценза):</label>
        <input type="date" id="birth_date" name="birth_date" value="<?= e($birthDate) ?>"
               max="<?= date('Y-m-d') ?>" required>
        <button type="submit" class="btn btn-sm">Рассчитать возраст</button>
    </form>
    <?php if ($age !== null): ?>
        <div class="age-info">
            Ваш возраст: <strong><?= $age ?></strong> лет. Показываются сеансы с рейтингом,
            допустимым для вашего возраста.
            <form method="post" action="<?= e(url('/age/reset')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-link">Сбросить</button>
            </form>
        </div>
    <?php else: ?>
        <div class="age-info muted">Возраст не указан — показываются все сеансы.</div>
    <?php endif; ?>
</div>
