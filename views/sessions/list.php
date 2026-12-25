<?php
/** @var array $filters */
/** @var array $dates */
/** @var array $genres */
?>
<section class="page-head">
    <div>
        <h1>Сеансы</h1>
        <p class="muted">Фильтр сеансов по дате, жанру и сортировка. Учитывается возрастной ценз зрителя.</p>
    </div>
    <div class="head-actions">
        <?php if (is_admin_user()): ?>
            <a class="btn btn-success" href="<?= e(url('/sessions/create')) ?>">Добавить сеанс</a>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?= e(url('/films/list')) ?>">Фильмы</a>
    </div>
</section>

<?php View::partial('age_form'); ?>

<form method="get" action="<?= e(url('/sessions/list')) ?>" class="filter-form">
    <div class="field">
        <label for="filter-date">Дата сеанса</label>
        <input type="date" id="filter-date" name="date" value="<?= e($filters['date']) ?>" list="session-dates">
        <datalist id="session-dates">
            <?php foreach ($dates as $d): ?>
                <option value="<?= e((string)$d) ?>"></option>
            <?php endforeach; ?>
        </datalist>
    </div>

    <div class="field">
        <label for="filter-genre">Жанр</label>
        <select id="filter-genre" name="genre">
            <option value="">Все жанры</option>
            <?php foreach ($genres as $g): ?>
                <option value="<?= e((string)$g) ?>" <?= $filters['genre'] === (string)$g ? 'selected' : '' ?>>
                    <?= e((string)$g) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label for="filter-sort">Сортировка</label>
        <select id="filter-sort" name="sort">
            <option value="time_asc" <?= $filters['sort'] === 'time_asc' ? 'selected' : '' ?>>Сначала ранние</option>
            <option value="time_desc" <?= $filters['sort'] === 'time_desc' ? 'selected' : '' ?>>Сначала поздние</option>
            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Цена: по возрастанию</option>
            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Цена: по убыванию</option>
        </select>
    </div>

    <div class="filter-actions">
        <button type="submit" class="btn">Применить</button>
        <a class="btn btn-outline" href="<?= e(url('/sessions/list')) ?>">Сбросить</a>
    </div>
</form>

<?php if ($hiddenByAge > 0): ?>
    <div class="notice">
        Скрыто сеансов по возрастному цензу: <strong><?= (int)$hiddenByAge ?></strong>.
    </div>
<?php endif; ?>

<?php if (empty($sessions)): ?>
    <p class="muted">Сеансов по заданным условиям не найдено.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Фильм</th>
                <th>Дата и время</th>
                <th>Зал</th>
                <th>Цена</th>
                <th>Ценз</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($sessions as $session): ?>
                <tr>
                    <td>
                        <a href="<?= e(url('/films/show/' . (int)$session['film_id'])) ?>">
                            <strong><?= e($session['title']) ?></strong>
                        </a>
                        <div class="muted small"><?= e($session['genre']) ?> · <?= (int)$session['duration_min'] ?> мин</div>
                    </td>
                    <td><?= e($session['starts_formatted']) ?></td>
                    <td><?= e($session['hall']) ?></td>
                    <td><?= e($session['price_formatted']) ?></td>
                    <td><span class="badge badge-age"><?= e($session['age_rating_label']) ?></span></td>
                    <td class="actions">
                        <?php if (is_admin_user()): ?>
                            <a class="btn btn-sm" href="<?= e(url('/sessions/edit/' . (int)$session['id'])) ?>">Изменить</a>
                            <form method="post" action="<?= e(url('/sessions/delete/' . (int)$session['id'])) ?>"
                                  class="inline-form" data-confirm="Удалить сеанс?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                            </form>
                        <?php else: ?>
                            <span class="muted small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
