<?php
session_start();
require 'config.php';

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Инициализация списка и CSRF
if (!isset($_SESSION['saved']) || !is_array($_SESSION['saved'])) {
    $_SESSION['saved'] = [];
}
if (!isset($_SESSION['saved_csrf']) || !is_string($_SESSION['saved_csrf'])) {
    $_SESSION['saved_csrf'] = bin2hex(random_bytes(32));
}

// Все существующие id — чтобы убрать отметки удалённых записей
$existing = $pdo->query('SELECT id FROM news')->fetchAll(PDO::FETCH_COLUMN);
$existingIds = array_fill_keys(array_map('intval', $existing), true);
foreach ($_SESSION['saved'] as $savedId => $flag) {
    if (!isset($existingIds[$savedId])) {
        unset($_SESSION['saved'][$savedId]);
    }
}

$error = '';

// ---- POST: добавить / убрать отметку ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $action = $_POST['action'] ?? '';
    $rawId = $_POST['id'] ?? '';
    $id = false;

    if (is_string($rawId)) {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }

    if (!is_string($token) || !hash_equals($_SESSION['saved_csrf'], $token)) {
        http_response_code(403);
        $error = 'Форма устарела. Обновите страницу.';
    } elseif (!in_array($action, ['add', 'remove'], true)) {
        http_response_code(422);
        $error = 'Неизвестная операция.';
    } elseif ($id === false || $id === null) {
        http_response_code(422);
        $error = 'Некорректный id.';
    } elseif (!isset($existingIds[$id])) {
        http_response_code(404);
        $error = 'Запись не найдена.';
    } else {
        if ($action === 'add') {
            $_SESSION['saved'][$id] = true;
            $_SESSION['saved_message'] = 'Добавлено в избранное.';
        } else {
            unset($_SESSION['saved'][$id]);
            $_SESSION['saved_message'] = 'Убрано из избранного.';
        }
        header('Location: saved.php', true, 303);
        exit;
    }
}

// ---- Чтение избранных записей ----
$savedIds = array_keys($_SESSION['saved']);
$savedNews = [];
if ($savedIds) {
    $in = implode(',', array_fill(0, count($savedIds), '?'));
    $stmt = $pdo->prepare("SELECT id, title, content, created_at, sport FROM news WHERE id IN ($in) ORDER BY created_at DESC, id DESC");
    $stmt->execute($savedIds);
    $savedNews = $stmt->fetchAll();
}

$count = count($_SESSION['saved']);
$message = $_SESSION['saved_message'] ?? '';
unset($_SESSION['saved_message']);

// Все новости — чтобы можно было добавить в избранное прямо со страницы
$allNews = $pdo->query('SELECT id, title, sport FROM news ORDER BY created_at DESC, id DESC')->fetchAll();
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Избранное</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <h1>Избранное</h1>
            <p>Отложено новостей: <strong><?= $count ?></strong></p>

            <?php if ($error !== ''): ?>
                <div class="notice" style="border-left-color:#c62828;"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <div class="notice" style="border-left-color:#2e7d32;"><?= e($message) ?></div>
            <?php endif; ?>

            <?php if (empty($savedNews)): ?>
                <p>Пока здесь нет сохранённых записей.</p>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($savedNews as $item): ?>
                        <article class="card">
                            <span class="tag"><?= e($item['sport']) ?></span>
                            <h2><a href="detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></h2>
                            <p class="meta"><?= date('d.m.Y', strtotime($item['created_at'])) ?></p>
                            <p><?= e($item['content']) ?></p>

                            <form action="saved.php" method="post">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['saved_csrf']) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button>Убрать отметку</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h2>Добавить в избранное</h2>
            <ul>
                <?php foreach ($allNews as $item): ?>
                    <?php $isSaved = isset($_SESSION['saved'][(int)$item['id']]); ?>
                    <li>
                        <?= e($item['title']) ?> (<?= e($item['sport']) ?>)
                        <?php if ($isSaved): ?>
                            <strong>— в избранном</strong>
                        <?php else: ?>
                            <form action="saved.php" method="post" style="display:inline">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['saved_csrf']) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button>Добавить</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="notice">
                ЛР 10: сессия и избранное. <a href="README.php">Инструкция</a>.
            </p>
        </main>

        <? include "includes/footer.php"; ?>
    </body>
</html>