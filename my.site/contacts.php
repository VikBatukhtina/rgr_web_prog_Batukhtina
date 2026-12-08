<?php
require "config.php";
$stmt = $pdo->query("SELECT * FROM contacts");
$contacts = $stmt->fetchAll();
?>

<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Контакты</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <h1>Контакты</h1>

            <div class="grid">
                <?php foreach ($contacts as $contact): ?>
                    <section>
                        <h2><?= htmlspecialchars($contact['name']) ?></h2>
                        <p><a href="mailto:<?= htmlspecialchars($contact['email']) ?>"><?= htmlspecialchars($contact['email']) ?></a></p>
                        <p><?= htmlspecialchars($contact['message']) ?></p>
                    </section>
                <?php endforeach; ?>
            </div>

            <p class="notice">
                Учебный проект. Поиск, сохранение, вход и изменение записей появятся после
                интеграции PHP. <a href="README.php">Инструкция</a>.
            </p>
        </main>
        <? include "includes/footer.php"; ?>
    </body>
</html>