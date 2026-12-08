<?php
require 'config.php';

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$allowedSports = ['Футбол', 'Волейбол', 'Шахматы'];

// ---- GET q (ЛР 8) ----
$q = '';
if (isset($_GET['q'])) {
    if (!is_string($_GET['q'])) {
        http_response_code(400);
        exit('Параметр q должен быть строкой.');
    }
    $q = trim($_GET['q']);
    if (mb_strlen($q, 'UTF-8') > 100) {
        http_response_code(400);
        exit('Поисковый запрос не длиннее 100 символов.');
    }
}

// ---- GET sport (ЛР 8) ----
$sport = '';
if (isset($_GET['sport']) && $_GET['sport'] !== '') {
    if (!is_string($_GET['sport'])) {
        http_response_code(400);
        exit('Параметр sport должен быть строкой.');
    }
    if (!in_array($_GET['sport'], $allowedSports, true)) {
        http_response_code(400);
        exit('Неизвестный вид спорта.');
    }
    $sport = $_GET['sport'];
}

// ---- GET sort (ЛР 8) ----
$sort = 'new';
if (isset($_GET['sort'])) {
    if (!is_string($_GET['sort'])) {
        http_response_code(400);
        exit('Параметр sort должен быть строкой.');
    }
    if (!in_array($_GET['sort'], ['new', 'old', 'title'], true)) {
        http_response_code(400);
        exit('Неизвестный порядок сортировки.');
    }
    $sort = $_GET['sort'];
}

$orders = [
    'new'   => 'created_at DESC, id DESC',
    'old'   => 'created_at ASC, id ASC',
    'title' => 'title ASC, id ASC',
];
$orderBy = $orders[$sort];

// ---- Собираем WHERE ----
$where = [];
$params = [];
if ($q !== '') {
    $where[] = 'title LIKE :q';
    $params['q'] = '%' . $q . '%';
}
if ($sport !== '') {
    $where[] = 'sport = :sport';
    $params['sport'] = $sport;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- COUNT с теми же фильтрами (ЛР 9) ----
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM news $whereSql");
$countStmt->execute($params);
$totalCount = (int)$countStmt->fetchColumn();

// ---- Пагинация (ЛР 9) ----
$perPage = 3;

// page: отсутствует → 1; не положительное целое или массив → 400
$page = 1;
if (isset($_GET['page'])) {
    if (!is_string($_GET['page']) || !ctype_digit($_GET['page'])) {
        http_response_code(400);
        exit('Параметр page должен быть положительным целым числом.');
    }
    $page = (int)$_GET['page'];
    if ($page < 1) {
        http_response_code(400);
        exit('Параметр page должен быть положительным целым числом.');
    }
}

$totalPages = max(1, (int)ceil($totalCount / $perPage));

// Завышенный page → последняя страница
if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// ---- Список записей с LIMIT/OFFSET ----
$stmt = $pdo->prepare(
    "SELECT * FROM news $whereSql ORDER BY $orderBy LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$news = $stmt->fetchAll();

// ---- Средняя длина заголовка по текущей выборке ----
$avgStmt = $pdo->prepare("SELECT AVG(CHAR_LENGTH(title)) FROM news $whereSql");
$avgStmt->execute($params);
$avg = $avgStmt->fetchColumn();
$avgTitleLength = $avg !== null ? round((float)$avg, 1) : 0;

// ---- Сводка по видам (по всей базе) ----
$allSports = ['Футбол', 'Волейбол', 'Шахматы'];
$countsStmt = $pdo->query("SELECT sport, COUNT(*) AS cnt FROM news GROUP BY sport");
$dbCounts = $countsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$sportCounts = [];
foreach ($allSports as $s) {
    $sportCounts[$s] = $dbCounts[$s] ?? 0;
}

// ---- Хелпер для ссылок пагинации (ЛР 9) ----
function pageUrl(int $page, string $q, string $sport, string $sort): string {
    $query = ['page' => $page];
    if ($q !== '')     $query['q'] = $q;
    if ($sport !== '') $query['sport'] = $sport;
    if ($sort !== 'new') $query['sort'] = $sort;
    return 'catalog.php?' . http_build_query($query);
}
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Новости</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php"; ?>

        <main class="guide" id="main">
            <h1>Новости</h1>

            <section class="notice" aria-label="Статистика">
                <h2>Статистика</h2>
                <p>Всего найдено: <strong><?= $totalCount ?></strong></p>
                <p>Средняя длина заголовка: <strong><?= $avgTitleLength ?></strong> символов</p>

                <h3>Новостей по видам спорта (по всей базе)</h3>
                <ul>
                    <?php foreach ($sportCounts as $s => $count): ?>
                        <li><?= e($s) ?>: <strong><?= (int)$count ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <form class="filters" action="catalog.php" method="get">
                <label>Поиск
                    <input type="search" name="q" maxlength="100" placeholder="Поиск по заголовку" value="<?= e($q) ?>" />
                </label>
                <label>Вид спорта
                    <select name="sport">
                        <option value="">Все</option>
                        <?php foreach ($allowedSports as $s): ?>
                            <option value="<?= e($s) ?>" <?= $sport === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Порядок
                    <select name="sort">
                        <option value="new"   <?= $sort === 'new'   ? 'selected' : '' ?>>Сначала новые</option>
                        <option value="old"   <?= $sort === 'old'   ? 'selected' : '' ?>>Сначала старые</option>
                        <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>По названию</option>
                    </select>
                </label>
                <button type="submit">Найти</button>
                <a href="catalog.php">Сбросить</a>
            </form>

            <p class="meta">
                Страница <strong><?= $page ?></strong> из <strong><?= $totalPages ?></strong>.
                Видимых карточек: <span id="visible-counter">0</span>
            </p>

            <div class="grid">
                <?php if (empty($news)): ?>
                    <p>По вашему запросу ничего не найдено.</p>
                <?php endif; ?>

                <?php foreach ($news as $item): ?>
                    <article class="card">
                        <span class="tag"><?= e($item['sport']) ?></span>
                        <h2><a href="detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></h2>
                        <p class="meta"><time datetime="<?= e($item['created_at']) ?>"><?= date('d.m.Y', strtotime($item['created_at'])) ?></time></p>

                        <p class="desc"><?= e($item['content']) ?></p>

                        <button type="button" class="toggle-desc">Скрыть описание</button>
                        <a href="detail.php?id=<?= (int)$item['id'] ?>">Подробнее</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Пагинация">
                    <?php if ($page > 1): ?>
                        <a href="<?= e(pageUrl($page - 1, $q, $sport, $sort)) ?>">← Назад</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span aria-current="page"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= e(pageUrl($i, $q, $sport, $sort)) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(pageUrl($page + 1, $q, $sport, $sort)) ?>">Вперёд →</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

            <p class="notice">
                ЛР 9: пагинация по 4 записи. <a href="README.php">Инструкция</a>.
            </p>
        </main>

        <? include "includes/footer.php"; ?>
        <script src="catalog.js"></script>
    </body>
</html>