<?php foreach (get_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>">
        <?= e($flash['message'] ?? '') ?>
    </div>
<?php endforeach; ?>
