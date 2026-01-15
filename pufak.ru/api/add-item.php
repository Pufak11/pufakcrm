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
$data = $input['data'] ?? [];

if (empty($type) || empty($data)) {
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
    exit;
}

$user_id = $user['id'];
$result = false;
$item_id = 0;

try {
    switch ($type) {
        case 'task':
            $result = dbQuery(
                "INSERT INTO tasks (user_id, title, description, priority, due_date) VALUES (?, ?, ?, ?, ?)",
                [$user_id, $data['title'], $data['description'], $data['priority'], $data['due_date']]
            );
            break;
            
        case 'note':
            $result = dbQuery(
                "INSERT INTO notes (user_id, title, content) VALUES (?, ?, ?)",
                [$user_id, $data['title'], $data['content']]
            );
            break;
            
        case 'payment':
            $result = dbQuery(
                "INSERT INTO regular_payments (user_id, source_name, amount, currency, frequency, next_payment_date) VALUES (?, ?, ?, ?, ?, ?)",
                [$user_id, $data['source_name'], $data['amount'], $data['currency'], $data['frequency'], $data['next_payment_date']]
            );
            break;
            
        case 'potential_payment':
            $result = dbQuery(
                "INSERT INTO potential_payments (user_id, title, amount, probability, expected_date) VALUES (?, ?, ?, ?, ?)",
                [$user_id, $data['title'], $data['amount'], $data['probability'], $data['expected_date']]
            );
            break;
            
        case 'expense':
            $result = dbQuery(
                "INSERT INTO expenses (user_id, title, amount, category, expense_type, due_date) VALUES (?, ?, ?, ?, ?, ?)",
                [$user_id, $data['title'], $data['amount'], $data['category'], $data['expense_type'], $data['due_date']]
            );
            break;
    }
    
    if ($result) {
        $item_id = mysqli_insert_id(getDBConnection());
        echo json_encode([
            'success' => true,
            'message' => 'Элемент добавлен',
            'item' => array_merge(['id' => $item_id], $data)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>