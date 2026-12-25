<?php
$action = $isEdit
    ? url('/sessions/update/' . (int)$session['id'])
    : url('/sessions/store');

$startsRaw = (string)($session['starts_at'] ?? '');
$startsTs = $startsRaw !== '' ? strtotime($startsRaw) : false;
$startsValue = $startsTs !== false ? date('Y-m-d\TH:i', $startsTs) : $startsRaw;

$priceValue = str_replace(',', '.', (string)($session['price'] ?? ''));
?>
<section class="page-head">
    <div>
        <h1><?= $isEdit ? 'Редактирование сеанса' : 'Добавление сеанса' ?></h1>
        <p class="muted">Поля, отмеченные *, обязательны.</p>
    </div>
</section>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">Проверьте правильность заполнения формы.</div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="form-card" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="film_id">Фильм *</label>
        <select id="film_id" name="film_id" required>
            <option value="">— выберите фильм —</option>
            <?php foreach ($films as $film): ?>
                <option value="<?= (int)$film['id'] ?>"
                    <?= (int)$session['film_id'] === (int)$film['id'] ? 'selected' : '' ?>>
                    <?= e($film['title']) ?> (<?= e(age_rating_label((int)$film['age_rating'])) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['film_id'])): ?>
            <div class="field-error"><?= e($errors['film_id']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-row">
        <div class="field">
            <label for="hall">Зал *</label>
            <input type="text" id="hall" name="hall" maxlength="64" required
                   value="<?= e($session['hall'] ?? '') ?>">
            <?php if (!empty($errors['hall'])): ?>
                <div class="field-error"><?= e($errors['hall']) ?></div>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="price">Цена, ₽ *</label>
            <input type="number" id="price" name="price" min="0" max="100000" step="0.01" required
                   value="<?= e($priceValue) ?>">
            <?php if (!empty($errors['price'])): ?>
                <div class="field-error"><?= e($errors['price']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="field">
        <label for="starts_at">Дата и время сеанса *</label>
        <input type="datetime-local" id="starts_at" name="starts_at" required
               value="<?= e($startsValue) ?>">
        <?php if (!empty($errors['starts_at'])): ?>
            <div class="field-error"><?= e($errors['starts_at']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-success"><?= $isEdit ? 'Сохранить изменения' : 'Добавить сеанс' ?></button>
        <a class="btn btn-outline" href="<?= e(url('/sessions/list')) ?>">Отмена</a>
    </div>
</form>
