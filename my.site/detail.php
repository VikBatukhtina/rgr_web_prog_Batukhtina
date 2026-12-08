<?php
require 'config.php';
session_start();

if (!isset($_SESSION['saved_csrf'])) {
    $_SESSION['saved_csrf'] = bin2hex(random_bytes(32));
}

// 1. Получаем id из GET
$id = $_GET['id'] ?? null;

// 2. Проверка: id должен быть целым числом (id=abc, id[]=1 -> 400)
if (!is_string($id) || !ctype_digit($id)) {
    http_response_code(400);
    die('Некорректный id');
}
$id = (int)$id;

// 3. Параметризованный запрос
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = :id");
$stmt->execute(['id' => $id]);
$newsItem = $stmt->fetch();

// 4. Несуществующий id -> 404
if (!$newsItem) {
    http_response_code(404);
    die('Запись не найдена');
}
?>

<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= htmlspecialchars($newsItem['title']) ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <p><a href="catalog.php">Вернуться к новостям</a></p>

            <article class="prose">
                <h1><?= htmlspecialchars($newsItem['title']) ?></h1>
                <p class="meta">
                    <time datetime="<?= htmlspecialchars($newsItem['created_at']) ?>">
                        <?= date('d.m.Y', strtotime($newsItem['created_at'])) ?>
                    </time>
                </p>
                <p><?= nl2br(htmlspecialchars($newsItem['content'])) ?></p>
                <p><strong>Вид спорта:</strong> <?= htmlspecialchars($newsItem['sport']) ?></p>
            </article>

            <form action="saved.php" method="post">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['saved_csrf'], ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="id" value="<?= (int)$newsItem['id'] ?>" />
              <input type="hidden" name="action" value="add" />
              <button>Добавить в избранное</button>
            </form>

            <p class="notice">
                Учебный проект. Избранное, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>

        <? include "includes/footer.php"; ?>
    </body>
</html>