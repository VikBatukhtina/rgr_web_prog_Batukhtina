<?php
require_once __DIR__ . '/auth.php';
$user = auth_require_user();
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Мой профиль</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <h1>Здравствуйте, <?= auth_e($user['name']) ?>!</h1>

            <dl>
                <dt>Имя</dt>
                <dd><?= auth_e($user['name']) ?></dd>
                <dt>Email</dt>
                <dd><?= auth_e($user['email']) ?></dd>
                <dt>Роль</dt>
                <dd><?= auth_e($user['role']) ?></dd>
            </dl>

            <p><a href="saved.php">Избранное</a></p>

            <form method="post" action="logout.php">
                <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
                <button type="submit">Выйти</button>
            </form>

            <p class="notice">
                ЛР 12: профиль. <a href="README.php">Инструкция</a>.
            </p>
        </main>

        <? include "includes/footer.php"; ?>
    </body>
</html>