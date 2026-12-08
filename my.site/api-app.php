<?php
require_once __DIR__ . '/auth.php';
$user = auth_user(); // может быть null (гость)
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="<?= auth_e(auth_csrf()) ?>">
        <title>Новости без перезагрузки</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <h1>Новости без перезагрузки</h1>
            <p>ЛР 7 и ЛР 13: fetch, JSON, обновление DOM, защита изменений.</p>

            <?php if ($user === null): ?>
                <div class="notice">Вы гость. Чтение доступно всем, а добавление и удаление — только администратору.</div>
            <?php elseif ($user['role'] !== 'admin'): ?>
                <div class="notice">Вы вошли как <strong><?= auth_e($user['name']) ?></strong> (<?= auth_e($user['role']) ?>). Изменять записи может только администратор.</div>
            <?php else: ?>
                <div class="notice">Вы вошли как администратор <strong><?= auth_e($user['name']) ?></strong>. Доступны добавление и удаление.</div>
            <?php endif; ?>

            <p id="api-status" role="status" aria-live="polite">Готово к загрузке.</p>

            <p>
                <button type="button" id="load-btn">Загрузить новости</button>
            </p>

            <div id="api-list"></div>

            <?php if ($user !== null && $user['role'] === 'admin'): ?>
                <h2>Добавить новость</h2>
                <form class="form" id="create-form">
                    <label>Заголовок<input name="title" required minlength="3" maxlength="120" /></label>
                    <label>Текст<textarea name="content" required minlength="20" maxlength="3000"></textarea></label>
                    <label>Вид спорта
                        <select name="sport" required>
                            <option value="">— выберите —</option>
                            <option value="Футбол">Футбол</option>
                            <option value="Волейбол">Волейбол</option>
                            <option value="Шахматы">Шахматы</option>
                        </select>
                    </label>
                    <button type="submit" id="create-btn">Добавить</button>
                </form>
            <?php endif; ?>

            <p class="notice">
                ЛР 7: fetch и состояния. ЛР 13: роль admin и CSRF на изменения.
                <a href="README.php">Инструкция</a>.
            </p>
        </main>

        <? include "includes/footer.php"; ?>
        <script src="api-app.js"></script>
    </body>
</html>