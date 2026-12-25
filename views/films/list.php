<section class="page-head">
    <div>
        <h1>Фильмы</h1>
        <p class="muted">Афиша кинотеатра. Избранное сохраняется в вашем профиле.</p>
    </div>
    <div class="head-actions">
        <a class="btn <?= $onlyFavorites ? 'btn-outline' : '' ?>" href="<?= e(url('/films/list')) ?>">Все фильмы</a>
        <a class="btn <?= $onlyFavorites ? '' : 'btn-outline' ?>" href="<?= e(url('/films/list?favorites=1')) ?>">
            Избранное (<?= (int)$favoritesCount ?>)
        </a>
        <?php if (is_admin_user()): ?>
            <a class="btn btn-success" href="<?= e(url('/films/create')) ?>">+ Добавить фильм</a>
        <?php endif; ?>
    </div>
</section>

<?php View::partial('age_form'); ?>

<?php if (empty($films)): ?>
    <div class="empty"><?= $onlyFavorites ? 'В избранном пока нет фильмов.' : 'Фильмов пока нет.' ?></div>
<?php else: ?>
    <div class="film-grid">
        <?php foreach ($films as $film): ?>
            <article class="film-card">
                <a class="film-poster-link" href="<?= e(url('/films/show/' . (int)$film['id'])) ?>">
                    <img class="film-poster" src="<?= e(poster_for_film((int)$film['id'])) ?>" alt="<?= e($film['title']) ?>" loading="lazy">
                    <span class="badge badge-age"><?= e($film['age_rating_label']) ?></span>
                </a>
                <div class="film-body">
                    <a class="film-title" href="<?= e(url('/films/show/' . (int)$film['id'])) ?>"><?= e($film['title']) ?></a>
                    <div class="film-meta">
                        <?= e($film['genre']) ?> · <?= (int)$film['duration_min'] ?> мин · <?= (int)$film['sessions_count'] ?> сеансов
                    </div>
                    <div class="film-tags">
                        <?php if (!$film['is_allowed']): ?>
                            <span class="badge badge-error">недоступен по возрасту</span>
                        <?php endif; ?>
                        <?php if (in_array((int)$film['id'], $recentIds, true)): ?>
                            <span class="badge">вы смотрели</span>
                        <?php endif; ?>
                    </div>
                    <div class="film-actions">
                        <form method="post" action="<?= e(url('/films/favorite/' . (int)$film['id'])) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm <?= $film['is_favorite'] ? 'btn-success' : 'btn-outline' ?>">
                                <?= $film['is_favorite'] ? '★ В избранном' : '☆ В избранное' ?>
                            </button>
                        </form>
                        <?php if (is_admin_user()): ?>
                            <a class="btn btn-sm btn-outline" href="<?= e(url('/films/edit/' . (int)$film['id'])) ?>">Изменить</a>
                            <form method="post" action="<?= e(url('/films/delete/' . (int)$film['id'])) ?>"
                                  class="inline-form" data-confirm="Удалить фильм и все его сеансы?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
