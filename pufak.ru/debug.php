<?php
session_start();
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . "\n";
echo "Session Data:\n";
print_r($_SESSION);
echo "\nCookies:\n";
print_r($_COOKIE);
echo "\nServer:\n";
print_r($_SERVER);
echo "</pre>";

// Проверка подключения к БД
$conn = mysqli_connect('localhost', 'fond46_pufakcrmnew', '', 'fond46_pufakcrmnew');
if ($conn) {
    echo "MySQL: Подключение успешно\n";
    $result = mysqli_query($conn, "SELECT * FROM users");
    echo "Пользователей в базе: " . mysqli_num_rows($result);
} else {
    echo "MySQL: Ошибка подключения\n";
}
?>