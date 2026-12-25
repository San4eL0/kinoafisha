<?php if (!empty($film['description'])): ?>
    <p class="description"><?= nl2br(e($film['description'])) ?></p>
<?php endif; ?>

<section class="page-head">
    <div>
        <h1><?= e($film['title']) ?></h1>
        <p class="muted">
            <?= e($film['genre']) ?> · <?= (int)$film['duration_min'] ?> мин ·
            <span class="badge badge-age"><?= e($film['age_rating_label']) ?></span>
            <?php if (!$film['is_allowed']): ?>
                <span class="badge badge-error">недоступен по возрасту</span>
            <?php endif; ?>
        </p>
    </div>
    <div class="head-actions">
        <form method="post" action="<?= e(url('/films/favorite/' . (int)$film['id'])) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn <?= $film['is_favorite'] ? 'btn-success' : 'btn-outline' ?>">
                <?= $film['is_favorite'] ? '★ В избранном' : '☆ В избранное' ?>
            </button>
        </form>
        <?php if (is_admin_user()): ?>
            <a class="btn" href="<?= e(url('/films/edit/' . (int)$film['id'])) ?>">Изменить</a>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?= e(url('/films/list')) ?>">К списку фильмов</a>
    </div>
</section>

<h2>Сеансы фильма</h2>
<?php if (empty($sessions)): ?>
    <p class="muted">Сеансов пока нет.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Дата и время</th>
                <th>Зал</th>
                <th>Цена</th>
                <th>Возрастной ценз</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($sessions as $session): ?>
                <tr>
                    <td><?= e($session['starts_formatted']) ?></td>
                    <td><?= e($session['hall']) ?></td>
                    <td><?= e($session['price_formatted']) ?></td>
                    <td>
                        <span class="badge badge-age"><?= e($session['age_rating_label']) ?></span>
                        <?php if (!$session['is_allowed']): ?>
                            <span class="badge badge-error">недоступен по возрасту</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
