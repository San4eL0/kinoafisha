<section class="page-head">
    <div>
        <h1>Фильмы</h1>
        <p class="muted">Список фильмов кинотеатра. Избранное сохраняется в сессии.</p>
    </div>
    <div class="head-actions">
        <a class="btn <?= $onlyFavorites ? 'btn-outline' : '' ?>" href="<?= e(url('/films/list')) ?>">Все фильмы</a>
        <a class="btn <?= $onlyFavorites ? '' : 'btn-outline' ?>" href="<?= e(url('/films/list?favorites=1')) ?>">
            Избранное (<?= (int)$favoritesCount ?>)
        </a>
        <?php if (is_admin_user()): ?>
            <a class="btn btn-success" href="<?= e(url('/films/create')) ?>">Добавить фильм</a>
        <?php endif; ?>
    </div>
</section>

<?php View::partial('age_form'); ?>

<?php if (empty($films)): ?>
    <p class="muted">Фильмов не найдено.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Название</th>
                <th>Жанр</th>
                <th>Длительность</th>
                <th>Возрастной ценз</th>
                <th>Сеансов</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($films as $film): ?>
                <tr>
                    <td>
                        <a href="<?= e(url('/films/show/' . (int)$film['id'])) ?>">
                            <strong><?= e($film['title']) ?></strong>
                        </a>
                        <?php if (in_array((int)$film['id'], $recentIds, true)): ?>
                            <span class="muted small">· вы смотрели</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($film['genre']) ?></td>
                    <td><?= (int)$film['duration_min'] ?> мин</td>
                    <td>
                        <span class="badge badge-age"><?= e($film['age_rating_label']) ?></span>
                        <?php if (!$film['is_allowed']): ?>
                            <span class="badge badge-error">недоступно по возрасту</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)$film['sessions_count'] ?></td>
                    <td class="actions">
                        <form method="post" action="<?= e(url('/films/favorite/' . (int)$film['id'])) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm <?= $film['is_favorite'] ? 'btn-success' : 'btn-outline' ?>">
                                <?= $film['is_favorite'] ? '★ В избранном' : '☆ В избранное' ?>
                            </button>
                        </form>
                        <?php if (is_admin_user()): ?>
                            <a class="btn btn-sm" href="<?= e(url('/films/edit/' . (int)$film['id'])) ?>">Изменить</a>
                            <form method="post" action="<?= e(url('/films/delete/' . (int)$film['id'])) ?>"
                                  class="inline-form" data-confirm="Удалить фильм и все его сеансы?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
