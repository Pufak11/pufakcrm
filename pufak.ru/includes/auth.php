<?php
// ======================
// НАСТРОЙКА СЕССИИ
// ======================
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    @session_start();
}

// ======================
// ФУНКЦИИ АУТЕНТИФИКАЦИИ
// ======================

/**
 * Авторизация пользователя
 * @param string $username Имя пользователя или email
 * @param string $password Пароль
 * @param bool $remember Запомнить пользователя
 * @return array Результат авторизации
 */
function loginUser($username, $password, $remember = false) {
    // Очистка и проверка входных данных
    $username = trim($username);
    
    if (empty($username) || empty($password)) {
        return ['success' => false, 'message' => 'Заполните все поля'];
    }
    
    // Получаем подключение к БД
    $conn = getDBConnection();
    if (!$conn) {
        return ['success' => false, 'message' => 'Ошибка подключения к базе данных'];
    }
    
    // Поиск пользователя
    $sql = "SELECT id, username, email, password_hash, full_name 
            FROM users 
            WHERE (username = ? OR email = ?) AND is_active = 1 
            LIMIT 1";
    
    $result = dbQuery($sql, [$username, $username]);
    
    if (!$result) {
        return ['success' => false, 'message' => 'Ошибка запроса к базе данных: ' . mysqli_error($conn)];
    }
    
    if (mysqli_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Неверный логин или пароль'];
    }
    
    $user = mysqli_fetch_assoc($result);
    
    // Проверка пароля
    if (password_verify($password, $user['password_hash'])) {
        // Устанавливаем сессию
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_login'] = $user['username'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['full_name'];
        
        // Если выбрано "Запомнить меня"
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expires = time() + 86400 * 30; // 30 дней
            
            setcookie('crm_auth_token', $token, $expires, '/', '', true, true);
            setcookie('crm_auth_user', $user['id'], $expires, '/', '', true, true);
            
            // Сохраняем токен в БД
            $update_sql = "UPDATE users SET remember_token = ?, token_expires = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id = ?";
            dbQuery($update_sql, [$token, $user['id']]);
        }
        
        // Обновляем время последнего входа
        $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        dbQuery($update_sql, [$user['id']]);
        
        return [
            'success' => true, 
            'message' => 'Авторизация успешна',
            'user' => $user
        ];
    }
    
    return ['success' => false, 'message' => 'Неверный пароль'];
}

/**
 * Проверка авторизации пользователя
 * @return array|false Данные пользователя или false если не авторизован
 */
function checkAuth() {
    // Проверяем сессию
    if (isset($_SESSION['user_id']) && isset($_SESSION['user_login'])) {
        $user_id = (int)$_SESSION['user_id'];
        
        $sql = "SELECT id, username, email, full_name FROM users WHERE id = ? AND is_active = 1 LIMIT 1";
        $result = dbQuery($sql, [$user_id]);
        
        if ($result && mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
    }
    
    // Проверяем куки "запомнить меня"
    if (isset($_COOKIE['crm_auth_token']) && isset($_COOKIE['crm_auth_user'])) {
        $token = $_COOKIE['crm_auth_token'];
        $user_id = (int)$_COOKIE['crm_auth_user'];
        
        $sql = "SELECT id, username, email, full_name FROM users 
                WHERE id = ? AND remember_token = ? AND token_expires > NOW() 
                AND is_active = 1 LIMIT 1";
        
        $result = dbQuery($sql, [$user_id, $token]);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            // Восстанавливаем сессию
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_login'] = $user['username'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['full_name'];
            
            return $user;
        }
    }
    
    return false;
}

/**
 * Выход пользователя из системы
 */
function logoutUser() {
    // Удаляем токен из БД
    if (isset($_SESSION['user_id'])) {
        $sql = "UPDATE users SET remember_token = NULL, token_expires = NULL WHERE id = ?";
        dbQuery($sql, [$_SESSION['user_id']]);
    }
    
    // Удаляем куки
    setcookie('crm_auth_token', '', time() - 3600, '/', '', true, true);
    setcookie('crm_auth_user', '', time() - 3600, '/', '', true, true);
    
    // Очищаем сессию
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}
?>