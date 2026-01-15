<?php
// Конфигурация базы данных
define('DB_HOST', 'localhost');
define('DB_USER', 'fond46_pufakcrmnew');
define('DB_PASS', 'pufak1989');
define('DB_NAME', 'fond46_pufakcrmnew');
define('DB_CHARSET', 'utf8mb4');

// Включение отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Создание подключения к базе данных
 * Только если функция еще не определена
 */
if (!function_exists('getDBConnection')) {
    function getDBConnection() {
        static $connection = null;
        
        if ($connection === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            
            try {
                $connection = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                mysqli_set_charset($connection, DB_CHARSET);
            } catch (Exception $e) {
                error_log("Ошибка подключения к БД: " . $e->getMessage());
                return false;
            }
        }
        
        return $connection;
    }
}

/**
 * Безопасный запрос к БД
 * Только если функция еще не определена
 */
if (!function_exists('dbQuery')) {
    function dbQuery($sql, $params = []) {
        $conn = getDBConnection();
        if (!$conn) return false;
        
        if (empty($params)) {
            return mysqli_query($conn, $sql);
        }
        
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return false;
        
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        
        $result = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);
        
        return $result;
    }
}
?>