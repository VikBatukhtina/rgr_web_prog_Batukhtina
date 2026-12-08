<?php
require 'config.php';

// Последние 3 записи: сначала новые
$stmt = $pdo->query("SELECT * FROM news ORDER BY created_at DESC, id DESC LIMIT 3");
$latest = $stmt->fetchAll();
?>

<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Спортивные новости</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <section class="hero">
                <h1>Спортивные новости</h1>
                <p>Новости футбола, волейбола и шахмат.</p>
                <a class="button" href="catalog.php">Открыть новости</a>
            </section>

            <h2>Последние обновления</h2>

            <div class="grid">
                <?php foreach ($latest as $item): ?>
                    <article class="card">
                        <span class="tag"><?= htmlspecialchars($item['sport']) ?></span>
                        <h2>
                            <a href="detail.php?id=<?= (int)$item['id'] ?>">
                                <?= htmlspecialchars($item['title']) ?>
                            </a>
                        </h2>
                        <p class="meta">
                            <time datetime="<?= htmlspecialchars($item['created_at']) ?>">
                                <?= date('d.m.Y', strtotime($item['created_at'])) ?>
                            </time>
                        </p>
                        <p><?= htmlspecialchars(mb_substr($item['content'], 0, 120)) ?>...</p>
                        <a href="detail.php?id=<?= (int)$item['id'] ?>">Подробнее</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <h2>О проекте</h2>
            <p>Спортивные новости — небольшой учебный сайт. Все имена и записи вымышлены.</p>

            <p class="notice">
                Учебный проект. Поиск, сохранение, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>

        <? include "includes/footer.php"; ?>
    </body>
</html>