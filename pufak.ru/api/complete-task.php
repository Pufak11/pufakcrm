<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';
require_once '../includes/auth.php';

// Проверка авторизации
$user = checkAuth();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

// Получаем данные
$input = json_decode(file_get_contents('php://input'), true);
$id = intval($input['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
    exit;
}

$user_id = $user['id'];

// Помечаем задачу как выполненную
$result = dbQuery(
    "UPDATE tasks SET status = 'done', completed_at = NOW() WHERE id = ? AND user_id = ?",
    [$id, $user_id]
);

if ($result && mysqli_affected_rows(getDBConnection()) > 0) {
    echo json_encode(['success' => true, 'message' => 'Задача выполнена']);
} else {
    echo json_encode(['success' => false, 'message' => 'Задача не найдена или нет прав для изменения']);
}
?>