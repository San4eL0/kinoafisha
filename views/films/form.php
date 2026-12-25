<?php
$action = $isEdit
    ? url('/films/update/' . (int)$film['id'])
    : url('/films/store');
?>
<section class="page-head">
    <div>
        <h1><?= $isEdit ? 'Редактирование фильма' : 'Добавление фильма' ?></h1>
        <p class="muted">Поля, отмеченные *, обязательны.</p>
    </div>
</section>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">Проверьте правильность заполнения формы.</div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="form-card" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="title">Название *</label>
        <input type="text" id="title" name="title" maxlength="255" required
               value="<?= e($film['title'] ?? '') ?>">
        <?php if (!empty($errors['title'])): ?>
            <div class="field-error"><?= e($errors['title']) ?></div>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="genre">Жанр *</label>
        <input type="text" id="genre" name="genre" maxlength="100" required
               value="<?= e($film['genre'] ?? '') ?>">
        <?php if (!empty($errors['genre'])): ?>
            <div class="field-error"><?= e($errors['genre']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-row">
        <div class="field">
            <label for="duration_min">Длительность, мин *</label>
            <input type="number" id="duration_min" name="duration_min" min="1" max="600" required
                   value="<?= e((string)($film['duration_min'] ?? 90)) ?>">
            <?php if (!empty($errors['duration_min'])): ?>
                <div class="field-error"><?= e($errors['duration_min']) ?></div>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="age_rating">Возрастной рейтинг *</label>
            <select id="age_rating" name="age_rating" required>
                <?php foreach (Film::AGE_RATINGS as $rating): ?>
                    <option value="<?= $rating ?>" <?= (int)($film['age_rating'] ?? 0) === $rating ? 'selected' : '' ?>>
                        <?= age_rating_label($rating) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['age_rating'])): ?>
                <div class="field-error"><?= e($errors['age_rating']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="field">
        <label for="description">Описание</label>
        <textarea id="description" name="description" rows="5" maxlength="5000"><?= e($film['description'] ?? '') ?></textarea>
        <?php if (!empty($errors['description'])): ?>
            <div class="field-error"><?= e($errors['description']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-success"><?= $isEdit ? 'Сохранить изменения' : 'Добавить фильм' ?></button>
        <a class="btn btn-outline" href="<?= e(url('/films/list')) ?>">Отмена</a>
    </div>
</form>
