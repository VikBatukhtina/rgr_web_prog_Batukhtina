<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

function jsonOut(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$allowedSports = ['Футбол', 'Волейбол', 'Шахматы'];

// ---- GET: публичное чтение ----
if ($method === 'GET') {
    $stmt = $pdo->query("SELECT id, title, content, created_at, sport FROM news ORDER BY created_at DESC, id DESC");
    jsonOut(['news' => $stmt->fetchAll()], 200);
}

if ($method !== 'POST') {
    jsonOut(['error' => 'Метод не поддерживается.'], 405);
}

// ---- POST: только admin + CSRF ----
$user = auth_user();
if ($user === null) {
    jsonOut(['error' => 'Требуется вход.'], 401);
}
if ($user['role'] !== 'admin') {
    jsonOut(['error' => 'Недостаточно прав.'], 403);
}

$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($csrfHeader) || !hash_equals(auth_csrf(), $csrfHeader)) {
    jsonOut(['error' => 'Неверный CSRF-токен.'], 403);
}

$raw = file_get_contents('php://input');
try {
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    jsonOut(['error' => 'Некорректный JSON.'], 400);
}
if (!is_array($data)) {
    jsonOut(['error' => 'Тело запроса должно быть объектом JSON.'], 400);
}

$action = $data['action'] ?? '';

if ($action === 'create') {
    $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
    $content = is_string($data['content'] ?? null) ? trim($data['content']) : '';
    $sport = is_string($data['sport'] ?? null) ? $data['sport'] : '';

    $errors = [];
    if (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($title, 'UTF-8') > 120) {
        $errors[] = 'Заголовок: от 3 до 120 символов.';
    }
    if (mb_strlen($content, 'UTF-8') < 20 || mb_strlen($content, 'UTF-8') > 3000) {
        $errors[] = 'Текст: от 20 до 3000 символов.';
    }
    if (!in_array($sport, $allowedSports, true)) {
        $errors[] = 'Вид спорта: Футбол, Волейбол или Шахматы.';
    }
    if ($errors) {
        jsonOut(['error' => implode(' ', $errors)], 422);
    }

    $stmt = $pdo->prepare('INSERT INTO news (title, content, created_at, sport) VALUES (?, ?, NOW(), ?)');
    $stmt->execute([$title, $content, $sport]);
    $newId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT id, title, content, created_at, sport FROM news WHERE id = ?');
    $stmt->execute([$newId]);
    jsonOut(['item' => $stmt->fetch()], 201);
}

if ($action === 'delete') {
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false || $id === null) {
        jsonOut(['error' => 'Некорректный id.'], 422);
    }
    $stmt = $pdo->prepare('DELETE FROM news WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        jsonOut(['error' => 'Запись не найдена.'], 404);
    }
    jsonOut(['deleted' => $id], 200);
}

jsonOut(['error' => 'Неизвестное действие.'], 400);