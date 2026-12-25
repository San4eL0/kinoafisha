<?php
/** @var string $content */
/** @var string|null $title */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>
    <?php View::partial('header'); ?>

    <main class="container">
        <?php View::partial('flash'); ?>
        <?= $content ?>
    </main>

    <?php View::partial('footer'); ?>

    <script src="<?= e(url('/assets/js/app.js')) ?>"></script>
</body>
</html>
