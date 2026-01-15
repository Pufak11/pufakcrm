<?php
// Включение отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Правильный порядок подключения
require_once 'config/database.php';
require_once 'includes/auth.php';

// Выход из системы
logoutUser();

// Перенаправление на главную
header('Location: index.php?message=Вы успешно вышли из системы');
exit;
?>