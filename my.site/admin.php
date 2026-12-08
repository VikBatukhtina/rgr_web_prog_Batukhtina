<?php
require_once __DIR__ . '/auth.php';
$currentUser = auth_require_admin(); // гость → 303 на login, user → 403

$errors = [];
$title = '';
$content = '';
$sport = '';
$allowedSports = ['Футбол', 'Волейбол', 'Шахматы'];
$success = '';

// ---- Обработка POST: create / update / delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    auth_check_post(); // CSRF + метод POST (ЛР 13)

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    // ---------- DELETE ----------
    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            http_response_code(400);
            $errors['general'] = 'Некорректный id для удаления.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM news WHERE id = ?');
            $stmt->execute([$id]);
            header('Location: admin.php?done=delete', true, 303);
            exit;
        }
    }

    // ---------- CREATE / UPDATE ----------
    if ($action === 'create' || $action === 'update') {
        $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
        $content = is_string($_POST['content'] ?? null) ? trim($_POST['content']) : '';
        $sport = is_string($_POST['sport'] ?? null) ? $_POST['sport'] : '';

        $id = null;
        if ($action === 'update') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || $id === null) {
                http_response_code(400);
                $errors['general'] = 'Некорректный id для редактирования.';
            }
        }

        // Валидация title
        if ($title === '') {
            $errors['title'] = 'Введите заголовок.';
        } elseif (mb_strlen($title, 'UTF-8') < 3) {
            $errors['title'] = 'Заголовок: минимум 3 символа.';
        } elseif (mb_strlen($title, 'UTF-8') > 120) {
            $errors['title'] = 'Заголовок: максимум 120 символов.';
        }

        // Валидация content
        if ($content === '') {
            $errors['content'] = 'Введите текст новости.';
        } elseif (mb_strlen($content, 'UTF-8') < 20) {
            $errors['content'] = 'Текст: минимум 20 символов.';
        } elseif (mb_strlen($content, 'UTF-8') > 3000) {
            $errors['content'] = 'Текст: максимум 3000 символов.';
        }

        // Валидация sport
        if (!in_array($sport, $allowedSports, true)) {
            $errors['sport'] = 'Выберите вид спорта: Футбол, Волейбол или Шахматы.';
        }

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO news (title, content, created_at, sport) VALUES (?, ?, NOW(), ?)'
                );
                $stmt->execute([$title, $content, $sport]);
                header('Location: admin.php?done=create', true, 303);
                exit;
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE news SET title = ?, content = ?, sport = ? WHERE id = ?'
                );
                $stmt->execute([$title, $content, $sport, $id]);
                header('Location: admin.php?done=update', true, 303);
                exit;
            }
        }
    }
}

// ---- Сообщение после 303 ----
if (isset($_GET['done'])) {
    $map = [
        'create' => 'Запись создана.',
        'update' => 'Запись обновлена.',
        'delete' => 'Запись удалена.',
    ];
    $success = $map[$_GET['done']] ?? '';
}

// ---- Режим редактирования: ?edit=id ----
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($editId === false || $editId === null) {
        http_response_code(400);
        $errors['general'] = 'Некорректный id для редактирования.';
    } else {
        $stmt = $pdo->prepare('SELECT id, title, content, sport FROM news WHERE id = ?');
        $stmt->execute([$editId]);
        $editItem = $stmt->fetch();
        if (!$editItem) {
            http_response_code(404);
            $errors['general'] = 'Запись для редактирования не найдена.';
        } else {
            $title = $editItem['title'];
            $content = $editItem['content'];
            $sport = $editItem['sport'];
        }
    }
}

// ---- Список всех записей ----
$newsList = $pdo->query('SELECT id, title, sport, created_at FROM news ORDER BY id DESC')->fetchAll();
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Управление новостями</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <h1>Управление новостями</h1>

            <p class="meta">Вы вошли как <strong><?= auth_e($currentUser['name']) ?></strong> (<?= auth_e($currentUser['role']) ?>)</p>

            <?php if ($success !== ''): ?>
                <div class="notice" style="border-left-color:#2e7d32;"><?= auth_e($success) ?></div>
            <?php endif; ?>

            <?php if (!empty($errors['general'])): ?>
                <div class="notice" style="border-left-color:#c62828;"><?= auth_e($errors['general']) ?></div>
            <?php endif; ?>

            <h2><?= $editItem ? 'Редактировать запись №' . (int)$editItem['id'] : 'Создать запись' ?></h2>

            <form class="form" action="admin.php" method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
                <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
                <?php if ($editItem): ?>
                    <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
                <?php endif; ?>

                <label>
                    Заголовок
                    <input name="title" value="<?= auth_e($title) ?>" />
                    <?php if (isset($errors['title'])): ?>
                        <small style="color:#c62828;"><?= auth_e($errors['title']) ?></small>
                    <?php endif; ?>
                </label>

                <label>
                    Текст новости
                    <textarea name="content"><?= auth_e($content) ?></textarea>
                    <?php if (isset($errors['content'])): ?>
                        <small style="color:#c62828;"><?= auth_e($errors['content']) ?></small>
                    <?php endif; ?>
                </label>

                <label>
                    Вид спорта
                    <select name="sport">
                        <option value="">— выберите —</option>
                        <?php foreach ($allowedSports as $s): ?>
                            <option value="<?= auth_e($s) ?>" <?= $sport === $s ? 'selected' : '' ?>>
                                <?= auth_e($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['sport'])): ?>
                        <small style="color:#c62828;"><?= auth_e($errors['sport']) ?></small>
                    <?php endif; ?>
                </label>

                <div>
                    <button><?= $editItem ? 'Сохранить изменения' : 'Создать запись' ?></button>
                    <?php if ($editItem): ?>
                        <a href="admin.php">Отменить редактирование</a>
                    <?php endif; ?>
                </div>
            </form>

            <h2>Все новости</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Заголовок</th>
                            <th>Вид спорта</th>
                            <th>Дата</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($newsList)): ?>
                            <tr><td colspan="5">Записей пока нет.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($newsList as $row): ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td><?= auth_e($row['title']) ?></td>
                                <td><?= auth_e($row['sport']) ?></td>
                                <td><?= auth_e(date('d.m.Y', strtotime($row['created_at']))) ?></td>
                                <td>
                                    <a href="admin.php?edit=<?= (int)$row['id'] ?>">Редактировать</a>
                                    <form action="admin.php" method="post" style="display:inline"
                                          onsubmit="return confirm('Удалить запись №<?= (int)$row['id'] ?>?');">
                                        <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button>Удалить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="notice">
                ЛР 6 и ЛР 13: CRUD через PDO, проверка роли admin и CSRF.
                <a href="README.php">Инструкция</a>.
            </p>
        </main>

        <? include "includes/footer.php"; ?>
    </body>
</html>