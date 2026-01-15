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
$type = $input['type'] ?? '';
$id = intval($input['id'] ?? 0);

if (empty($type) || $id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
    exit;
}

$user_id = $user['id'];
$table = '';
$id_field = 'id';

switch ($type) {
    case 'task': $table = 'tasks'; break;
    case 'note': $table = 'notes'; break;
    case 'payment': $table = 'regular_payments'; break;
    case 'potential_payment': $table = 'potential_payments'; break;
    case 'expense': $table = 'expenses'; break;
}

if (empty($table)) {
    echo json_encode(['success' => false, 'message' => 'Неверный тип элемента']);
    exit;
}

// Удаляем элемент с проверкой принадлежности пользователю
$result = dbQuery(
    "DELETE FROM $table WHERE $id_field = ? AND user_id = ?",
    [$id, $user_id]
);

if ($result && mysqli_affected_rows(getDBConnection()) > 0) {
    echo json_encode(['success' => true, 'message' => 'Элемент удален']);
} else {
    echo json_encode(['success' => false, 'message' => 'Элемент не найден или нет прав для удаления']);
}
?>