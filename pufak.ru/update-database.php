<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Обновление структуры базы данных</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; margin: 10px 0; }
        .error { color: red; background: #ffe8e8; padding: 10px; margin: 10px 0; }
        .info { background: #e8f0f8; padding: 10px; margin: 10px 0; }
        button { padding: 10px 20px; background: #6f5ebc; color: white; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
<h1>Обновление структуры базы данных</h1>";

// Подключаем конфигурацию
require_once 'config/database.php';

// Подключаемся к БД
$conn = getDBConnection();
if (!$conn) {
    echo "<div class='error'>❌ Не удалось подключиться к БД</div>";
    exit;
}

echo "<div class='info'>
    <h3>Текущая база: " . DB_NAME . "</h3>
    <p>Хост: " . DB_HOST . "</p>
    <p>Пользователь: " . DB_USER . "</p>
</div>";

// Показываем текущую структуру таблицы users
echo "<h2>Текущая структура таблицы users</h2>";
$result = mysqli_query($conn, "DESCRIBE users");
echo "<table border='1' cellpadding='5'>
    <tr>
        <th>Поле</th>
        <th>Тип</th>
        <th>Null</th>
        <th>Ключ</th>
        <th>По умолчанию</th>
    </tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>
        <td>{$row['Field']}</td>
        <td>{$row['Type']}</td>
        <td>{$row['Null']}</td>
        <td>{$row['Key']}</td>
        <td>{$row['Default']}</td>
    </tr>";
}
echo "</table>";

// Проверяем недостающие поля
$missing_fields = [];
$required_fields = [
    'remember_token' => "VARCHAR(100) NULL",
    'token_expires' => "DATETIME NULL",
    'is_active' => "TINYINT(1) DEFAULT 1"
];

foreach ($required_fields as $field => $type) {
    $check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$field'");
    if (mysqli_num_rows($check) === 0) {
        $missing_fields[$field] = $type;
    }
}

if (!empty($missing_fields)) {
    echo "<div class='error'>
        <h3>❌ Отсутствующие поля в таблице users:</h3>
        <ul>";
    foreach ($missing_fields as $field => $type) {
        echo "<li><strong>$field</strong> ($type)</li>";
    }
    echo "</ul></div>";
    
    // Форма для добавления полей
    echo "<form method='POST'>
        <h3>Добавить недостающие поля</h3>";
    
    foreach ($missing_fields as $field => $type) {
        echo "<label>
            <input type='checkbox' name='add_fields[]' value='$field' checked>
            Добавить поле: $field ($type)
        </label><br>";
    }
    
    echo "<br>
        <button type='submit' name='update_structure'>Добавить выбранные поля</button>
    </form>";
} else {
    echo "<div class='success'>
        <h3>✅ Все необходимые поля существуют</h3>
        <p>Структура таблицы users в порядке.</p>
    </div>";
}

// Обработка формы
if (isset($_POST['update_structure']) && isset($_POST['add_fields'])) {
    echo "<h2>Обновление структуры...</h2>";
    
    foreach ($_POST['add_fields'] as $field) {
        if (isset($missing_fields[$field])) {
            $type = $missing_fields[$field];
            $sql = "ALTER TABLE users ADD COLUMN $field $type";
            
            echo "<p>Добавление поля <strong>$field</strong> ($type)...</p>";
            
            if (mysqli_query($conn, $sql)) {
                echo "<div class='success'>✅ Поле $field успешно добавлено</div>";
            } else {
                echo "<div class='error'>❌ Ошибка добавления поля $field: " . mysqli_error($conn) . "</div>";
            }
        }
    }
    
    // Обновляем список недостающих полей
    $missing_fields = [];
    foreach ($required_fields as $field => $type) {
        $check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$field'");
        if (mysqli_num_rows($check) === 0) {
            $missing_fields[$field] = $type;
        }
    }
    
    if (empty($missing_fields)) {
        echo "<div class='success'>
            <h3>🎉 Структура таблицы полностью обновлена!</h3>
            <p><a href='index.php'>Перейти к входу в систему</a></p>
        </div>";
    }
}

// Упрощенная версия auth.php без remember_token
if (!empty($missing_fields)) {
    echo "<div class='info'>
        <h3>Временное решение</h3>
        <p>Пока вы не добавите недостающие поля, можно использовать упрощенную версию auth.php</p>
        <p><a href='create-simple-auth.php'>Создать упрощенную версию auth.php</a></p>
    </div>";
}

mysqli_close($conn);

echo "<hr>
<h2>Инструкция по обновлению</h2>
<ol>
    <li>Отметьте недостающие поля галочками</li>
    <li>Нажмите 'Добавить выбранные поля'</li>
    <li>После успешного добавления всех полей, система будет работать корректно</li>
    <li>Если не хотите добавлять поля, используйте упрощенную версию auth.php</li>
</ol>";

echo "</body></html>";
?>