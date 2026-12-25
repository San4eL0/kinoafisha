<section class="hero">
    <div class="hero-copy">
        <span class="hero-eyebrow">Онлайн-афиша кинотеатра</span>
        <h1>Кино, которое хочется смотреть</h1>
        <p>Актуальные сеансы, удобный выбор фильмов и автоматический учёт возрастного ценза по дате рождения.</p>
        <div class="hero-actions">
            <a class="btn btn-lg" href="<?= e(url('/sessions/list')) ?>">Все сеансы</a>
            <a class="btn btn-lg btn-outline" href="<?= e(url('/films/list')) ?>">Афиша фильмов</a>
        </div>
    </div>
    <div class="hero-posters" aria-hidden="true">
        <img src="<?= e(poster_for_film(1)) ?>" alt="">
        <img src="<?= e(poster_for_film(2)) ?>" alt="">
        <img src="<?= e(poster_for_film(5)) ?>" alt="">
    </div>
</section>

<?php View::partial('age_form'); ?>

<?php if ($hiddenByAge > 0): ?>
    <div class="notice">Скрыто сеансов по возрастному цензу: <strong><?= (int)$hiddenByAge ?></strong>.</div>
<?php endif; ?>

<div class="page-head" style="margin-top: 6px;">
    <div>
        <h2 style="margin-top: 0; margin-bottom: 2px;">Ближайшие сеансы</h2>
        <p class="muted small">Выберите фильм и удобное время — всё уже с учётом вашего возраста.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-sm btn-outline" href="<?= e(url('/sessions/list')) ?>">Все сеансы</a>
    </div>
</div>

<?php if (empty($sessions)): ?>
    <div class="empty">Ближайших сеансов нет<?= $viewerAge !== null ? ' с учётом вашего возраста' : '' ?>.</div>
<?php else: ?>
    <div class="session-list">
        <?php foreach ($sessions as $session): ?>
            <article class="session-card">
                <img class="session-poster" src="<?= e(poster_for_film((int)$session['film_id'])) ?>" alt="">
                <div class="session-main">
                    <a class="session-title" href="<?= e(url('/films/show/' . (int)$session['film_id'])) ?>"><?= e($session['title']) ?></a>
                    <div class="session-meta"><?= e($session['genre']) ?> · <?= (int)$session['duration_min'] ?> мин</div>
                    <div class="session-facts">
                        <span class="session-fact"><?= e($session['starts_formatted']) ?></span>
                        <span class="session-fact"><?= e($session['hall']) ?></span>
                        <span class="session-fact"><?= e($session['price_formatted']) ?></span>
                        <span class="badge badge-age"><?= e($session['age_rating_label']) ?></span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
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
