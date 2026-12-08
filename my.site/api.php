<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');
$stmt = $pdo->query("SELECT * FROM news ORDER BY created_at DESC, id DESC");
echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);