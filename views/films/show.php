<section class="film-show">
    <img class="film-show-poster" src="<?= e(poster_for_film((int)$film['id'])) ?>" alt="<?= e($film['title']) ?>">

    <div class="film-show-info">
        <h1><?= e($film['title']) ?></h1>
        <div class="film-show-meta">
            <span><?= e($film['genre']) ?></span>
            <span>·</span>
            <span><?= (int)$film['duration_min'] ?> мин</span>
            <span>·</span>
            <span class="badge badge-age"><?= e($film['age_rating_label']) ?></span>
            <?php if (!$film['is_allowed']): ?>
                <span class="badge badge-error">недоступен по возрасту</span>
            <?php endif; ?>
        </div>

        <?php if (!empty($film['description'])): ?>
            <p class="description"><?= nl2br(e($film['description'])) ?></p>
        <?php endif; ?>

        <div class="film-show-actions">
            <form method="post" action="<?= e(url('/films/favorite/' . (int)$film['id'])) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn <?= $film['is_favorite'] ? 'btn-success' : '' ?>">
                    <?= $film['is_favorite'] ? '★ В избранном' : '☆ В избранное' ?>
                </button>
            </form>
            <?php if (is_admin_user()): ?>
                <a class="btn btn-outline" href="<?= e(url('/films/edit/' . (int)$film['id'])) ?>">Изменить</a>
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= e(url('/films/list')) ?>">К списку фильмов</a>
        </div>
    </div>
</section>

<h2>Сеансы фильма</h2>
<?php if (empty($sessions)): ?>
    <div class="empty">Сеансов пока нет.</div>
<?php else: ?>
    <div class="session-list">
        <?php foreach ($sessions as $session): ?>
            <article class="session-card">
                <div class="session-main">
                    <div class="session-facts">
                        <span class="session-fact"><?= e($session['starts_formatted']) ?></span>
                        <span class="session-fact"><?= e($session['hall']) ?></span>
                        <span class="session-fact"><?= e($session['price_formatted']) ?></span>
                        <span class="badge badge-age"><?= e($session['age_rating_label']) ?></span>
                        <?php if (!$session['is_allowed']): ?>
                            <span class="badge badge-error">недоступен по возрасту</span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
