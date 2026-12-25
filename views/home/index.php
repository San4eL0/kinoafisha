<section class="page-head">
    <div>
        <h1>Киноафиша</h1>
        <p class="muted">Фильмы и сеансы кинотеатра. Возрастной ценз рассчитывается по дате рождения.</p>
    </div>
    <div class="head-actions">
        <a class="btn" href="<?= e(url('/sessions/list')) ?>">Все сеансы</a>
        <a class="btn btn-outline" href="<?= e(url('/films/list')) ?>">Все фильмы</a>
    </div>
</section>

<?php View::partial('age_form'); ?>

<?php if ($hiddenByAge > 0): ?>
    <div class="notice">Скрыто сеансов по возрастному цензу: <strong><?= (int)$hiddenByAge ?></strong>.</div>
<?php endif; ?>

<h2>Ближайшие сеансы</h2>
<?php if (empty($sessions)): ?>
    <p class="muted">Ближайших сеансов нет<?= $viewerAge !== null ? ' с учётом вашего возраста' : '' ?>.</p>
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
            </tr>
            </thead>
            <tbody>
            <?php foreach ($sessions as $session): ?>
                <tr>
                    <td>
                        <a href="<?= e(url('/films/show/' . (int)$session['film_id'])) ?>">
                            <?= e($session['title']) ?>
                        </a>
                        <div class="muted small"><?= e($session['genre']) ?>, <?= (int)$session['duration_min'] ?> мин</div>
                    </td>
                    <td><?= e($session['starts_formatted']) ?></td>
                    <td><?= e($session['hall']) ?></td>
                    <td><?= e($session['price_formatted']) ?></td>
                    <td><span class="badge badge-age"><?= e($session['age_rating_label']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if (!empty($recentFilms)): ?>
    <h2>Недавно просмотренные</h2>
    <div class="card-grid">
        <?php foreach ($recentFilms as $film): ?>
            <a class="card" href="<?= e(url('/films/show/' . (int)$film['id'])) ?>">
                <strong><?= e($film['title']) ?></strong>
                <span class="muted small"><?= e($film['genre']) ?> · <?= e(age_rating_label((int)$film['age_rating'])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
