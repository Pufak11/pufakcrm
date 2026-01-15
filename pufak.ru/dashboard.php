<?php
// Включение отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Правильный порядок подключения файлов
require_once 'config/database.php';
require_once 'includes/auth.php';

// Проверка авторизации
$user = checkAuth();
if (!$user) {
    header('Location: index.php?error=Требуется авторизация');
    exit;
}

// Получаем подключение к БД
$conn = getDBConnection();
$user_id = $user['id'];

// Получаем данные для dashboard
$tasks_count = 0;
$payments_count = 0;
$potential_payments_count = 0;
$expenses_count = 0;
$notes_count = 0;

// Количество активных задач
$result = dbQuery("SELECT COUNT(*) as total FROM tasks WHERE user_id = ? AND status != 'done' AND status != 'cancelled'", [$user_id]);
if ($result) {
    $tasks_count = mysqli_fetch_assoc($result)['total'];
}

// Количество регулярных платежей
$result = dbQuery("SELECT COUNT(*) as total FROM regular_payments WHERE user_id = ? AND is_active = 1", [$user_id]);
if ($result) {
    $payments_count = mysqli_fetch_assoc($result)['total'];
}

// Количество возможных выплат
$result = dbQuery("SELECT COUNT(*) as total FROM potential_payments WHERE user_id = ? AND status IN ('pending', 'in_process')", [$user_id]);
if ($result) {
    $potential_payments_count = mysqli_fetch_assoc($result)['total'];
}

// Количество расходов
$result = dbQuery("SELECT COUNT(*) as total FROM expenses WHERE user_id = ?", [$user_id]);
if ($result) {
    $expenses_count = mysqli_fetch_assoc($result)['total'];
}

// Количество заметок
$result = dbQuery("SELECT COUNT(*) as total FROM notes WHERE user_id = ?", [$user_id]);
if ($result) {
    $notes_count = mysqli_fetch_assoc($result)['total'];
}

// Получаем реальные данные (если таблицы существуют)
$tasks = [];
$payments = [];
$potential_payments = [];
$expenses = [];
$notes = [];

// Получаем задачи
$result = dbQuery("SELECT * FROM tasks WHERE user_id = ? AND status != 'done' AND status != 'cancelled' ORDER BY due_date ASC LIMIT 10", [$user_id]);
if ($result) {
    $tasks = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Получаем регулярные платежи
$result = dbQuery("SELECT * FROM regular_payments WHERE user_id = ? AND is_active = 1 ORDER BY next_payment_date ASC LIMIT 10", [$user_id]);
if ($result) {
    $payments = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Получаем возможные выплаты
$result = dbQuery("SELECT * FROM potential_payments WHERE user_id = ? AND status IN ('pending', 'in_process') ORDER BY expected_date ASC LIMIT 10", [$user_id]);
if ($result) {
    $potential_payments = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Получаем расходы
$result = dbQuery("SELECT * FROM expenses WHERE user_id = ? ORDER BY due_date ASC LIMIT 10", [$user_id]);
if ($result) {
    $expenses = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Получаем заметки
$result = dbQuery("SELECT * FROM notes WHERE user_id = ? ORDER BY created_at DESC LIMIT 5", [$user_id]);
if ($result) {
    $notes = mysqli_fetch_all($result, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS CRM | Панель управления</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #6f5ebc;
            --primary-dark: #5a4aa8;
            --accent-color: #00c8ff;
            --success-color: #00ff88;
            --warning-color: #ffcc00;
            --danger-color: #ff6666;
        }
        
        .dashboard-body {
            background: linear-gradient(135deg, #0a0a14 0%, #151528 100%);
            min-height: 100vh;
            color: #e0e0ff;
        }
        
        /* Навигация */
        .navbar {
            background: rgba(16, 16, 32, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(111, 94, 188, 0.3);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .nav-brand .logo {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        
        .btn-logout {
            background: rgba(255, 50, 50, 0.2);
            color: #ff6666;
            border: 1px solid rgba(255, 50, 50, 0.3);
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-logout:hover {
            background: rgba(255, 50, 50, 0.3);
            transform: translateY(-2px);
        }
        
        /* Основной контент - ДВЕ КОЛОНКИ */
        .dashboard-content {
            padding: 30px;
            max-width: 1600px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        @media (max-width: 1200px) {
            .dashboard-content {
                grid-template-columns: 1fr;
            }
        }
        
        /* Левая колонка - Задачи и заметки */
        .left-column {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        /* Правая колонка - Финансы */
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        /* Общие стили для карточек */
        .dashboard-card {
            background: rgba(16, 16, 32, 0.7);
            border: 1px solid rgba(111, 94, 188, 0.2);
            border-radius: 20px;
            padding: 25px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 10px 30px rgba(111, 94, 188, 0.2);
            transform: translateY(-3px);
        }
        
        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(111, 94, 188, 0.2);
        }
        
        .card-title {
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #8a8aff;
        }
        
        .card-title i {
            color: var(--primary-color);
        }
        
        .card-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-icon {
            background: rgba(111, 94, 188, 0.1);
            border: 1px solid rgba(111, 94, 188, 0.3);
            color: #8a8aff;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-icon:hover {
            background: rgba(111, 94, 188, 0.2);
            color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        /* Стили для задач */
        .task-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .task-item {
            background: rgba(10, 10, 20, 0.5);
            border: 1px solid rgba(111, 94, 188, 0.1);
            border-radius: 12px;
            padding: 18px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
            transition: all 0.3s;
            position: relative;
        }
        
        .task-item:hover {
            background: rgba(111, 94, 188, 0.1);
            border-color: var(--primary-color);
        }
        
        .task-checkbox {
            margin-top: 3px;
        }
        
        .task-content {
            flex: 1;
        }
        
        .task-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: #e0e0ff;
        }
        
        .task-description {
            font-size: 0.9rem;
            color: #8a8aff;
            margin-bottom: 10px;
            opacity: 0.8;
        }
        
        .task-meta {
            display: flex;
            gap: 15px;
            font-size: 0.85rem;
            color: #8a8aff;
        }
        
        .task-priority {
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .priority-high {
            background: rgba(255, 102, 102, 0.2);
            color: #ff6666;
            border: 1px solid rgba(255, 102, 102, 0.3);
        }
        
        .priority-medium {
            background: rgba(255, 204, 0, 0.2);
            color: #ffcc00;
            border: 1px solid rgba(255, 204, 0, 0.3);
        }
        
        .priority-low {
            background: rgba(0, 200, 255, 0.2);
            color: #00c8ff;
            border: 1px solid rgba(0, 200, 255, 0.3);
        }
        
        /* Стили для платежей */
        .payment-item {
            background: rgba(10, 10, 20, 0.5);
            border: 1px solid rgba(0, 255, 136, 0.1);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        
        .payment-info h4 {
            margin-bottom: 5px;
            color: #e0e0ff;
        }
        
        .payment-amount {
            font-size: 1.2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #00ff88, #00cc66);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .payment-date {
            font-size: 0.9rem;
            color: #8a8aff;
        }
        
        .payment-status {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-paid {
            background: rgba(0, 255, 136, 0.2);
            color: #00ff88;
            border: 1px solid rgba(0, 255, 136, 0.3);
        }
        
        .status-pending {
            background: rgba(255, 204, 0, 0.2);
            color: #ffcc00;
            border: 1px solid rgba(255, 204, 0, 0.3);
        }
        
        /* Стили для расходов */
        .expense-item {
            background: rgba(10, 10, 20, 0.5);
            border: 1px solid rgba(255, 102, 102, 0.1);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        
        .expense-amount {
            font-size: 1.2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6666, #cc3333);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .expense-category {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            background: rgba(111, 94, 188, 0.2);
            color: #8a8aff;
            border: 1px solid rgba(111, 94, 188, 0.3);
        }
        
        /* Стили для заметок */
        .note-item {
            background: rgba(10, 10, 20, 0.5);
            border: 1px solid rgba(0, 200, 255, 0.1);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 15px;
            position: relative;
        }
        
        .note-title {
            font-weight: 600;
            margin-bottom: 10px;
            color: #e0e0ff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .note-content {
            color: #8a8aff;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .note-date {
            font-size: 0.8rem;
            color: #8a8aff;
            opacity: 0.7;
            margin-top: 10px;
        }
        
        /* Кнопки добавления */
        .btn-add {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 15px;
            width: 100%;
            justify-content: center;
        }
        
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(111, 94, 188, 0.3);
        }
        
        /* Кнопки удаления */
        .btn-delete {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 50, 50, 0.1);
            border: 1px solid rgba(255, 50, 50, 0.3);
            color: #ff6666;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: all 0.3s;
        }
        
        .task-item:hover .btn-delete,
        .payment-item:hover .btn-delete,
        .expense-item:hover .btn-delete,
        .note-item:hover .btn-delete {
            opacity: 1;
        }
        
        .btn-delete:hover {
            background: rgba(255, 50, 50, 0.2);
            transform: scale(1.1);
        }
        
        /* Статистика сверху */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
            padding: 0 30px;
        }
        
        .stat-item {
            background: rgba(16, 16, 32, 0.7);
            border: 1px solid rgba(111, 94, 188, 0.2);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            backdrop-filter: blur(10px);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #8a8aff;
            font-size: 0.9rem;
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .dashboard-content {
                padding: 20px;
            }
            
            .navbar {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }
            
            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
                padding: 0 20px;
            }
            
            .user-info {
                width: 100%;
                justify-content: space-between;
            }
        }
        
        @media (max-width: 480px) {
            .stats-bar {
                grid-template-columns: 1fr;
            }
        }
        
        /* Пустые состояния */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #8a8aff;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .empty-state p {
            margin-bottom: 20px;
        }
        
        /* Лоадер */
        .loader {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        .loader-spinner {
            border: 3px solid rgba(111, 94, 188, 0.3);
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="dashboard-body">
    <!-- Навигация -->
    <nav class="navbar">
        <div class="nav-brand">
            <div class="logo">NEXUS CRM</div>
            <div class="nav-status">
                <div class="status-led active"></div>
                <span class="status-text">ONLINE</span>
            </div>
        </div>
        
        <div class="user-info">
            <div class="user-greeting">
                Привет, <strong><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></strong>
            </div>
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
            </div>
            <a href="logout.php" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i>
                Выход
            </a>
        </div>
    </nav>

    <!-- Статистика -->
    <div class="stats-bar">
        <div class="stat-item">
            <div class="stat-number"><?php echo $tasks_count; ?></div>
            <div class="stat-label">Активные задачи</div>
        </div>
        <div class="stat-item">
            <div class="stat-number"><?php echo $payments_count; ?></div>
            <div class="stat-label">Регулярные платежи</div>
        </div>
        <div class="stat-item">
            <div class="stat-number"><?php echo $potential_payments_count; ?></div>
            <div class="stat-label">Возможные выплаты</div>
        </div>
        <div class="stat-item">
            <div class="stat-number"><?php echo $expenses_count; ?></div>
            <div class="stat-label">Постоянные расходы</div>
        </div>
    </div>

    <!-- Основной контент (две колонки) -->
    <main class="dashboard-content">
        <!-- ЛЕВАЯ КОЛОНКА: Задачи и заметки -->
        <div class="left-column">
            <!-- Карточка с задачами -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-tasks"></i>
                        Активные задачи
                    </h2>
                    <div class="card-actions">
                        <button class="btn-icon" title="Фильтр" onclick="filterTasks()">
                            <i class="fas fa-filter"></i>
                        </button>
                        <button class="btn-icon" title="Сортировка" onclick="sortTasks()">
                            <i class="fas fa-sort"></i>
                        </button>
                    </div>
                </div>
                
                <div class="task-list" id="tasksList">
                    <?php if (empty($tasks)): ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <p>Нет активных задач</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                        <div class="task-item" data-id="<?php echo $task['id']; ?>">
                            <button class="btn-delete" onclick="deleteItem('task', <?php echo $task['id']; ?>, this)">
                                <i class="fas fa-times"></i>
                            </button>
                            <div class="task-checkbox">
                                <input type="checkbox" id="task<?php echo $task['id']; ?>" onchange="completeTask(<?php echo $task['id']; ?>, this)">
                            </div>
                            <div class="task-content">
                                <div class="task-title"><?php echo htmlspecialchars($task['title']); ?></div>
                                <?php if (!empty($task['description'])): ?>
                                <div class="task-description"><?php echo htmlspecialchars($task['description']); ?></div>
                                <?php endif; ?>
                                <div class="task-meta">
                                    <?php if (!empty($task['due_date'])): ?>
                                    <span><i class="far fa-calendar"></i> <?php echo date('d.m.Y', strtotime($task['due_date'])); ?></span>
                                    <?php endif; ?>
                                    <span class="task-priority priority-<?php echo $task['priority'] ?? 'medium'; ?>">
                                        <?php 
                                        $priority_text = [
                                            'high' => 'Высокий',
                                            'medium' => 'Средний', 
                                            'low' => 'Низкий'
                                        ];
                                        echo $priority_text[$task['priority']] ?? 'Средний';
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button class="btn-add" onclick="showAddTaskModal()">
                    <i class="fas fa-plus"></i> Добавить новую задачу
                </button>
                <div class="loader" id="tasksLoader">
                    <div class="loader-spinner"></div>
                    <p>Загрузка...</p>
                </div>
            </div>
            
            <!-- Карточка с заметками -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-sticky-note"></i>
                        Мои заметки
                    </h2>
                </div>
                
                <div class="notes-list" id="notesList">
                    <?php if (empty($notes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-edit"></i>
                        <p>Заметок пока нет</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($notes as $note): ?>
                        <div class="note-item" data-id="<?php echo $note['id']; ?>">
                            <button class="btn-delete" onclick="deleteItem('note', <?php echo $note['id']; ?>, this)">
                                <i class="fas fa-times"></i>
                            </button>
                            <div class="note-title">
                                <span><?php echo htmlspecialchars($note['title']); ?></span>
                                <span class="note-date"><?php echo date('d.m.Y H:i', strtotime($note['created_at'])); ?></span>
                            </div>
                            <div class="note-content"><?php echo nl2br(htmlspecialchars($note['content'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button class="btn-add" onclick="showAddNoteModal()">
                    <i class="fas fa-plus"></i> Добавить заметку
                </button>
                <div class="loader" id="notesLoader">
                    <div class="loader-spinner"></div>
                    <p>Загрузка...</p>
                </div>
            </div>
        </div>
        
        <!-- ПРАВАЯ КОЛОНКА: Финансы -->
        <div class="right-column">
            <!-- Карточка с регулярными платежами -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-money-check-alt"></i>
                        Регулярные поступления
                    </h2>
                    <div class="card-actions">
                        <button class="btn-icon" title="Статистика" onclick="showPaymentsStats()">
                            <i class="fas fa-chart-line"></i>
                        </button>
                    </div>
                </div>
                
                <div class="payment-list" id="paymentsList">
                    <?php if (empty($payments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-wallet"></i>
                        <p>Нет запланированных поступлений</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                        <div class="payment-item" data-id="<?php echo $payment['id']; ?>">
                            <button class="btn-delete" onclick="deleteItem('payment', <?php echo $payment['id']; ?>, this)">
                                <i class="fas fa-times"></i>
                            </button>
                            <div class="payment-info">
                                <h4><?php echo htmlspecialchars($payment['source_name']); ?></h4>
                                <div class="payment-amount">+<?php echo number_format($payment['amount'], 0, ',', ' '); ?> ₽</div>
                                <div class="payment-date">
                                    <?php 
                                    $frequency_text = [
                                        'daily' => 'Ежедневно',
                                        'weekly' => 'Еженедельно',
                                        'biweekly' => 'Раз в две недели',
                                        'monthly' => 'Ежемесячно',
                                        'quarterly' => 'Ежеквартально',
                                        'yearly' => 'Ежегодно'
                                    ];
                                    echo ($frequency_text[$payment['frequency']] ?? 'Ежемесячно') . ', ' . date('d.m.Y', strtotime($payment['next_payment_date']));
                                    ?>
                                </div>
                            </div>
                            <div class="payment-status status-paid">Активно</div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button class="btn-add" onclick="showAddPaymentModal()">
                    <i class="fas fa-plus"></i> Добавить регулярный платеж
                </button>
                <div class="loader" id="paymentsLoader">
                    <div class="loader-spinner"></div>
                    <p>Загрузка...</p>
                </div>
            </div>
            
            <!-- Карточка с возможными выплатами -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-hand-holding-usd"></i>
                        Возможные выплаты
                    </h2>
                </div>
                
                <div class="payment-list" id="potentialPaymentsList">
                    <?php if (empty($potential_payments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-hand-holding-usd"></i>
                        <p>Нет возможных выплат</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($potential_payments as $payment): ?>
                        <div class="payment-item" data-id="<?php echo $payment['id']; ?>">
                            <button class="btn-delete" onclick="deleteItem('potential_payment', <?php echo $payment['id']; ?>, this)">
                                <i class="fas fa-times"></i>
                            </button>
                            <div class="payment-info">
                                <h4><?php echo htmlspecialchars($payment['title']); ?></h4>
                                <div class="payment-amount">+<?php echo number_format($payment['amount'], 0, ',', ' '); ?> ₽</div>
                                <div class="payment-date">
                                    Вероятность: <?php echo $payment['probability']; ?>%<br>
                                    Ожидается: <?php echo date('d.m.Y', strtotime($payment['expected_date'])); ?>
                                </div>
                            </div>
                            <div class="payment-status status-pending">В процессе</div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button class="btn-add" onclick="showAddPotentialPaymentModal()">
                    <i class="fas fa-plus"></i> Добавить возможную выплату
                </button>
                <div class="loader" id="potentialPaymentsLoader">
                    <div class="loader-spinner"></div>
                    <p>Загрузка...</p>
                </div>
            </div>
            
            <!-- Карточка с постоянными расходами и покупками -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-cart-shopping"></i>
                        Расходы и покупки
                    </h2>
                </div>
                
                <div class="expense-list" id="expensesList">
                    <?php if (empty($expenses)): ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Нет расходов</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($expenses as $expense): ?>
                        <div class="expense-item" data-id="<?php echo $expense['id']; ?>">
                            <button class="btn-delete" onclick="deleteItem('expense', <?php echo $expense['id']; ?>, this)">
                                <i class="fas fa-times"></i>
                            </button>
                            <div class="expense-info">
                                <h4><?php echo htmlspecialchars($expense['title']); ?></h4>
                                <div class="expense-amount">-<?php echo number_format($expense['amount'], 0, ',', ' '); ?> ₽</div>
                                <div class="payment-date">
                                    <?php 
                                    $category_text = [
                                        'office' => 'Офис',
                                        'technology' => 'Технологии',
                                        'marketing' => 'Маркетинг',
                                        'salary' => 'Зарплаты',
                                        'purchases' => 'Покупки',
                                        'other' => 'Другое'
                                    ];
                                    echo $category_text[$expense['category']] ?? 'Другое';
                                    ?> • 
                                    <?php 
                                    $type_text = [
                                        'regular' => 'Регулярный',
                                        'one_time' => 'Одноразовый',
                                        'planned' => 'Запланированный'
                                    ];
                                    echo $type_text[$expense['expense_type']] ?? 'Одноразовый';
                                    ?>
                                    <?php if (!empty($expense['due_date'])): ?>
                                    <br>До: <?php echo date('d.m.Y', strtotime($expense['due_date'])); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="expense-category">
                                <?php 
                                $category_text = [
                                    'office' => 'Офис',
                                    'technology' => 'Технологии',
                                    'marketing' => 'Маркетинг',
                                    'salary' => 'Зарплаты',
                                    'purchases' => 'Покупки',
                                    'other' => 'Другое'
                                ];
                                echo $category_text[$expense['category']] ?? 'Другое';
                                ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button class="btn-add" onclick="showAddExpenseModal()">
                    <i class="fas fa-plus"></i> Добавить расход/покупку
                </button>
                <div class="loader" id="expensesLoader">
                    <div class="loader-spinner"></div>
                    <p>Загрузка...</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Модальные окна -->
    <div id="modalsContainer"></div>

    <script>
    // ======================
    // ИНИЦИАЛИЗАЦИЯ
    // ======================
    document.addEventListener('DOMContentLoaded', function() {
        // Анимация появления карточек
        const cards = document.querySelectorAll('.dashboard-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
        
        // Обновление времени
        updateTime();
        setInterval(updateTime, 1000);
    });
    
    // ======================
    // ОСНОВНЫЕ ФУНКЦИИ
    // ======================
    
    function updateTime() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('ru-RU', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        // Можно добавить отображение времени где-нибудь в интерфейсе
    }
    
    // ======================
    // УДАЛЕНИЕ ЭЛЕМЕНТОВ
    // ======================
    
    function deleteItem(type, id, button) {
        if (!confirm('Вы уверены, что хотите удалить этот элемент?')) {
            return;
        }
        
        const item = button.closest('[data-id]');
        const loader = document.getElementById(type + 'sLoader');
        
        if (loader) loader.style.display = 'block';
        
        // AJAX запрос на удаление
        fetch('api/delete-item.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                type: type,
                id: id
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Анимация удаления
                item.style.opacity = '0';
                item.style.transform = 'translateX(100px)';
                item.style.transition = 'all 0.3s ease';
                
                setTimeout(() => {
                    item.remove();
                    updateStats();
                    
                    // Проверяем, не пустой ли список
                    const list = item.parentElement;
                    if (list.children.length === 0 || (list.children.length === 1 && list.children[0].classList.contains('empty-state'))) {
                        const emptyState = document.createElement('div');
                        emptyState.className = 'empty-state';
                        emptyState.innerHTML = `
                            <i class="fas fa-${getIconForType(type)}"></i>
                            <p>${getEmptyMessageForType(type)}</p>
                        `;
                        list.appendChild(emptyState);
                    }
                }, 300);
                
                showNotification('Элемент удален успешно', 'success');
            } else {
                showNotification('Ошибка при удалении: ' + data.message, 'error');
            }
        })
        .catch(error => {
            showNotification('Ошибка соединения с сервером', 'error');
            console.error('Error:', error);
        })
        .finally(() => {
            if (loader) loader.style.display = 'none';
        });
    }
    
    function getIconForType(type) {
        const icons = {
            'task': 'clipboard-list',
            'note': 'edit',
            'payment': 'wallet',
            'potential_payment': 'hand-holding-usd',
            'expense': 'shopping-cart'
        };
        return icons[type] || 'trash';
    }
    
    function getEmptyMessageForType(type) {
        const messages = {
            'task': 'Нет активных задач',
            'note': 'Заметок пока нет',
            'payment': 'Нет запланированных поступлений',
            'potential_payment': 'Нет возможных выплат',
            'expense': 'Нет расходов'
        };
        return messages[type] || 'Список пуст';
    }
    
    function updateStats() {
        // Обновляем счетчики на статистике
        const stats = document.querySelectorAll('.stat-number');
        
        // Обновляем каждый счетчик на основе видимых элементов
        const taskCount = document.querySelectorAll('.task-item:not([style*="display: none"])').length;
        const paymentCount = document.querySelectorAll('.payment-item:not([style*="display: none"])').length;
        const potentialPaymentCount = document.querySelectorAll('#potentialPaymentsList .payment-item:not([style*="display: none"])').length;
        const expenseCount = document.querySelectorAll('.expense-item:not([style*="display: none"])').length;
        
        if (stats[0]) stats[0].textContent = taskCount;
        if (stats[1]) stats[1].textContent = paymentCount;
        if (stats[2]) stats[2].textContent = potentialPaymentCount;
        if (stats[3]) stats[3].textContent = expenseCount;
    }
    
    function completeTask(taskId, checkbox) {
        const taskItem = checkbox.closest('.task-item');
        
        // AJAX запрос на завершение задачи
        fetch('api/complete-task.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: taskId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Анимация завершения
                taskItem.style.opacity = '0.6';
                taskItem.style.textDecoration = 'line-through';
                
                setTimeout(() => {
                    taskItem.remove();
                    updateStats();
                }, 500);
                
                showNotification('Задача выполнена!', 'success');
            }
        })
        .catch(error => {
            checkbox.checked = false;
            showNotification('Ошибка при обновлении задачи', 'error');
        });
    }
    
    // ======================
    // МОДАЛЬНЫЕ ОКНА ДОБАВЛЕНИЯ
    // ======================
    
    function showAddTaskModal() {
        const modal = createModal('Добавить новую задачу', `
            <form id="addTaskForm">
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Название задачи *</label>
                    <input type="text" id="taskTitle" placeholder="Что нужно сделать?" required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                </div>
                
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Описание</label>
                    <textarea id="taskDescription" placeholder="Детали задачи..." rows="3" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;"></textarea>
                </div>
                
                <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div class="input-group">
                        <label>Приоритет</label>
                        <select id="taskPriority" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                            <option value="low">Низкий</option>
                            <option value="medium" selected>Средний</option>
                            <option value="high">Высокий</option>
                        </select>
                    </div>
                    
                    <div class="input-group">
                        <label>Срок выполнения</label>
                        <input type="date" id="taskDueDate" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                    </div>
                </div>
            </form>
        `);
        
        modal.querySelector('.modal-actions').innerHTML = `
            <button onclick="closeModal()" class="btn-secondary">Отмена</button>
            <button onclick="addNewItem('task')" class="btn-primary">Добавить задачу</button>
        `;
        
        // Устанавливаем минимальную дату - сегодня
        const today = new Date().toISOString().split('T')[0];
        modal.querySelector('#taskDueDate').min = today;
    }
    
    function showAddNoteModal() {
        const modal = createModal('Добавить заметку', `
            <form id="addNoteForm">
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Заголовок *</label>
                    <input type="text" id="noteTitle" placeholder="О чем заметка?" required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                </div>
                
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Содержание *</label>
                    <textarea id="noteContent" placeholder="Текст заметки..." rows="5" required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;"></textarea>
                </div>
            </form>
        `);
        
        modal.querySelector('.modal-actions').innerHTML = `
            <button onclick="closeModal()" class="btn-secondary">Отмена</button>
            <button onclick="addNewItem('note')" class="btn-primary">Добавить заметку</button>
        `;
    }
    
    function showAddPaymentModal() {
        const modal = createModal('Добавить регулярное поступление', `
            <form id="addPaymentForm">
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Источник платежа *</label>
                    <input type="text" id="paymentSource" placeholder="Например: Аренда, Фриланс, Инвестиции..." required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                </div>
                
                <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div class="input-group">
                        <label>Сумма *</label>
                        <input type="number" id="paymentAmount" placeholder="0" required min="1" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                    </div>
                    
                    <div class="input-group">
                        <label>Валюта</label>
                        <select id="paymentCurrency" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                            <option value="RUB" selected>Рубль (₽)</option>
                            <option value="USD">Доллар ($)</option>
                            <option value="EUR">Евро (€)</option>
                        </select>
                    </div>
                </div>
                
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Периодичность</label>
                    <select id="paymentFrequency" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                        <option value="daily">Ежедневно</option>
                        <option value="weekly">Еженедельно</option>
                        <option value="biweekly">Раз в две недели</option>
                        <option value="monthly" selected>Ежемесячно</option>
                        <option value="quarterly">Ежеквартально</option>
                        <option value="yearly">Ежегодно</option>
                    </select>
                </div>
                
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Дата следующего платежа *</label>
                    <input type="date" id="paymentNextDate" required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                </div>
            </form>
        `);
        
        modal.querySelector('.modal-actions').innerHTML = `
            <button onclick="closeModal()" class="btn-secondary">Отмена</button>
            <button onclick="addNewItem('payment')" class="btn-primary">Добавить</button>
        `;
        
        // Устанавливаем дату по умолчанию - сегодня + 1 месяц
        const nextMonth = new Date();
        nextMonth.setMonth(nextMonth.getMonth() + 1);
        const nextMonthStr = nextMonth.toISOString().split('T')[0];
        modal.querySelector('#paymentNextDate').value = nextMonthStr;
        modal.querySelector('#paymentNextDate').min = new Date().toISOString().split('T')[0];
    }
    
    function showAddPotentialPaymentModal() {
        const modal = createModal('Добавить возможную выплату', `
            <form id="addPotentialPaymentForm">
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Название *</label>
                    <input type="text" id="potentialTitle" placeholder="Например: Бонус, Возврат налогов..." required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                </div>
                
                <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div class="input-group">
                        <label>Сумма *</label>
                        <input type="number" id="potentialAmount" placeholder="0" required min="1" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                    </div>
                    
                    <div class="input-group">
                        <label>Вероятность (%)</label>
                        <input type="number" id="potentialProbability" min="1" max="100" value="50" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                    </div>
                </div>
                
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Ожидаемая дата *</label>
                    <input type="date" id="potentialDate" required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                </div>
            </form>
        `);
        
        modal.querySelector('.modal-actions').innerHTML = `
            <button onclick="closeModal()" class="btn-secondary">Отмена</button>
            <button onclick="addNewItem('potential_payment')" class="btn-primary">Добавить</button>
        `;
        
        // Устанавливаем дату по умолчанию - сегодня + 30 дней
        const futureDate = new Date();
        futureDate.setDate(futureDate.getDate() + 30);
        const futureDateStr = futureDate.toISOString().split('T')[0];
        modal.querySelector('#potentialDate').value = futureDateStr;
        modal.querySelector('#potentialDate').min = new Date().toISOString().split('T')[0];
    }
    
    function showAddExpenseModal() {
        const modal = createModal('Добавить расход/покупку', `
            <form id="addExpenseForm">
                <div class="input-group" style="margin-bottom: 15px;">
                    <label>Наименование *</label>
                    <input type="text" id="expenseName" placeholder="На что тратим?" required style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                </div>
                
                <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div class="input-group">
                        <label>Сумма *</label>
                        <input type="number" id="expenseAmount" placeholder="0" required min="1" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                    </div>
                    
                    <div class="input-group">
                        <label>Категория</label>
                        <select id="expenseCategory" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                            <option value="office">Офис</option>
                            <option value="technology">Технологии</option>
                            <option value="marketing">Маркетинг</option>
                            <option value="salary">Зарплаты</option>
                            <option value="purchases" selected>Покупки</option>
                            <option value="other">Другое</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div class="input-group">
                        <label>Тип расхода</label>
                        <select id="expenseType" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                            <option value="regular">Регулярный</option>
                            <option value="one_time" selected>Одноразовый</option>
                            <option value="planned">Запланированный</option>
                        </select>
                    </div>
                    
                    <div class="input-group">
                        <label>Срок (если есть)</label>
                        <input type="date" id="expenseDate" style="width: 100%; padding: 10px; border-radius: 8px; background: rgba(10,10,20,0.7); border: 1px solid rgba(111,94,188,0.3); color: white;">
                    </div>
                </div>
            </form>
        `);
        
        modal.querySelector('.modal-actions').innerHTML = `
            <button onclick="closeModal()" class="btn-secondary">Отмена</button>
            <button onclick="addNewItem('expense')" class="btn-primary">Добавить</button>
        `;
    }
    
    // ======================
    // ДОБАВЛЕНИЕ НОВЫХ ЭЛЕМЕНТОВ
    // ======================
    
    function addNewItem(type) {
        let formData = {};
        let requiredFields = [];
        
        switch(type) {
            case 'task':
                formData = {
                    title: document.getElementById('taskTitle').value,
                    description: document.getElementById('taskDescription').value,
                    priority: document.getElementById('taskPriority').value,
                    due_date: document.getElementById('taskDueDate').value || null
                };
                requiredFields = ['title'];
                break;
                
            case 'note':
                formData = {
                    title: document.getElementById('noteTitle').value,
                    content: document.getElementById('noteContent').value
                };
                requiredFields = ['title', 'content'];
                break;
                
            case 'payment':
                formData = {
                    source_name: document.getElementById('paymentSource').value,
                    amount: document.getElementById('paymentAmount').value,
                    currency: document.getElementById('paymentCurrency').value,
                    frequency: document.getElementById('paymentFrequency').value,
                    next_payment_date: document.getElementById('paymentNextDate').value
                };
                requiredFields = ['source_name', 'amount', 'next_payment_date'];
                break;
                
            case 'potential_payment':
                formData = {
                    title: document.getElementById('potentialTitle').value,
                    amount: document.getElementById('potentialAmount').value,
                    probability: document.getElementById('potentialProbability').value,
                    expected_date: document.getElementById('potentialDate').value
                };
                requiredFields = ['title', 'amount', 'expected_date'];
                break;
                
            case 'expense':
                formData = {
                    title: document.getElementById('expenseName').value,
                    amount: document.getElementById('expenseAmount').value,
                    category: document.getElementById('expenseCategory').value,
                    expense_type: document.getElementById('expenseType').value,
                    due_date: document.getElementById('expenseDate').value || null
                };
                requiredFields = ['title', 'amount'];
                break;
        }
        
        // Проверка обязательных полей
        for (const field of requiredFields) {
            if (!formData[field]) {
                alert(`Поле "${field}" обязательно для заполнения`);
                return;
            }
        }
        
        // AJAX запрос на добавление
        fetch('api/add-item.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                type: type,
                data: formData
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Закрываем модальное окно
                closeModal();
                
                // Добавляем элемент на страницу
                addItemToPage(type, data.item);
                
                // Обновляем статистику
                updateStats();
                
                showNotification('Элемент добавлен успешно!', 'success');
            } else {
                showNotification('Ошибка при добавлении: ' + data.message, 'error');
            }
        })
        .catch(error => {
            showNotification('Ошибка соединения с сервером', 'error');
            console.error('Error:', error);
        });
    }
    
    function addItemToPage(type, item) {
        const listId = type + 'sList';
        const list = document.getElementById(listId);
        
        // Удаляем empty-state если есть
        const emptyState = list.querySelector('.empty-state');
        if (emptyState) {
            emptyState.remove();
        }
        
        // Создаем новый элемент
        let newItem = '';
        
        switch(type) {
            case 'task':
                newItem = `
                    <div class="task-item" data-id="${item.id}">
                        <button class="btn-delete" onclick="deleteItem('task', ${item.id}, this)">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="task-checkbox">
                            <input type="checkbox" id="task${item.id}" onchange="completeTask(${item.id}, this)">
                        </div>
                        <div class="task-content">
                            <div class="task-title">${escapeHtml(item.title)}</div>
                            ${item.description ? `<div class="task-description">${escapeHtml(item.description)}</div>` : ''}
                            <div class="task-meta">
                                ${item.due_date ? `<span><i class="far fa-calendar"></i> ${formatDate(item.due_date)}</span>` : ''}
                                <span class="task-priority priority-${item.priority || 'medium'}">
                                    ${getPriorityText(item.priority)}
                                </span>
                            </div>
                        </div>
                    </div>
                `;
                break;
                
            case 'note':
                newItem = `
                    <div class="note-item" data-id="${item.id}">
                        <button class="btn-delete" onclick="deleteItem('note', ${item.id}, this)">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="note-title">
                            <span>${escapeHtml(item.title)}</span>
                            <span class="note-date">${formatDateTime(item.created_at)}</span>
                        </div>
                        <div class="note-content">${escapeHtml(item.content).replace(/\n/g, '<br>')}</div>
                    </div>
                `;
                break;
                
            case 'payment':
                newItem = `
                    <div class="payment-item" data-id="${item.id}">
                        <button class="btn-delete" onclick="deleteItem('payment', ${item.id}, this)">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="payment-info">
                            <h4>${escapeHtml(item.source_name)}</h4>
                            <div class="payment-amount">+${formatNumber(item.amount)} ₽</div>
                            <div class="payment-date">
                                ${getFrequencyText(item.frequency)}, ${formatDate(item.next_payment_date)}
                            </div>
                        </div>
                        <div class="payment-status status-paid">Активно</div>
                    </div>
                `;
                break;
                
            case 'potential_payment':
                newItem = `
                    <div class="payment-item" data-id="${item.id}">
                        <button class="btn-delete" onclick="deleteItem('potential_payment', ${item.id}, this)">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="payment-info">
                            <h4>${escapeHtml(item.title)}</h4>
                            <div class="payment-amount">+${formatNumber(item.amount)} ₽</div>
                            <div class="payment-date">
                                Вероятность: ${item.probability}%<br>
                                Ожидается: ${formatDate(item.expected_date)}
                            </div>
                        </div>
                        <div class="payment-status status-pending">В процессе</div>
                    </div>
                `;
                break;
                
            case 'expense':
                newItem = `
                    <div class="expense-item" data-id="${item.id}">
                        <button class="btn-delete" onclick="deleteItem('expense', ${item.id}, this)">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="expense-info">
                            <h4>${escapeHtml(item.title)}</h4>
                            <div class="expense-amount">-${formatNumber(item.amount)} ₽</div>
                            <div class="payment-date">
                                ${getCategoryText(item.category)} • ${getExpenseTypeText(item.expense_type)}
                                ${item.due_date ? `<br>До: ${formatDate(item.due_date)}` : ''}
                            </div>
                        </div>
                        <div class="expense-category">
                            ${getCategoryText(item.category)}
                        </div>
                    </div>
                `;
                break;
        }
        
        // Добавляем в начало списка
        list.insertAdjacentHTML('afterbegin', newItem);
    }
    
    // ======================
    // ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
    // ======================
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatDate(dateStr) {
        if (!dateStr) return '';
        const date = new Date(dateStr);
        return date.toLocaleDateString('ru-RU');
    }
    
    function formatDateTime(dateStr) {
        if (!dateStr) return '';
        const date = new Date(dateStr);
        return date.toLocaleDateString('ru-RU') + ' ' + date.toLocaleTimeString('ru-RU', {hour: '2-digit', minute: '2-digit'});
    }
    
    function formatNumber(num) {
        return Number(num).toLocaleString('ru-RU');
    }
    
    function getPriorityText(priority) {
        const texts = {
            'high': 'Высокий',
            'medium': 'Средний',
            'low': 'Низкий'
        };
        return texts[priority] || 'Средний';
    }
    
    function getFrequencyText(frequency) {
        const texts = {
            'daily': 'Ежедневно',
            'weekly': 'Еженедельно',
            'biweekly': 'Раз в две недели',
            'monthly': 'Ежемесячно',
            'quarterly': 'Ежеквартально',
            'yearly': 'Ежегодно'
        };
        return texts[frequency] || 'Ежемесячно';
    }
    
    function getCategoryText(category) {
        const texts = {
            'office': 'Офис',
            'technology': 'Технологии',
            'marketing': 'Маркетинг',
            'salary': 'Зарплаты',
            'purchases': 'Покупки',
            'other': 'Другое'
        };
        return texts[category] || 'Другое';
    }
    
    function getExpenseTypeText(type) {
        const texts = {
            'regular': 'Регулярный',
            'one_time': 'Одноразовый',
            'planned': 'Запланированный'
        };
        return texts[type] || 'Одноразовый';
    }
    
    function createModal(title, content) {
        // Удаляем предыдущее модальное окно
        const existingModal = document.getElementById('modalsContainer');
        existingModal.innerHTML = '';
        
        // Создаем новое модальное окно
        const modal = document.createElement('div');
        modal.className = 'cyber-modal';
        modal.style.display = 'flex';
        modal.innerHTML = `
            <div class="modal-overlay" onclick="closeModal()"></div>
            <div class="modal-content" style="max-width: 500px;">
                <div class="modal-header">
                    <h3><i class="fas fa-plus-circle"></i> ${title}</h3>
                    <button class="modal-close" onclick="closeModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                ${content}
                <div class="modal-actions"></div>
            </div>
        `;
        
        existingModal.appendChild(modal);
        document.body.style.overflow = 'hidden';
        
        return modal;
    }
    
    function closeModal() {
        const modal = document.querySelector('.cyber-modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }
    
    function showNotification(message, type = 'info') {
        // Создаем уведомление
        const notification = document.createElement('div');
        notification.className = 'cyber-alert';
        notification.style.cssText = `
            position: fixed;
            top: 100px;
            right: 30px;
            z-index: 10000;
            animation: slideIn 0.3s ease-out;
        `;
        
        const colors = {
            'success': { bg: 'rgba(0, 255, 136, 0.1)', border: 'rgba(0, 255, 136, 0.3)', color: '#00ff88', icon: 'fa-check-circle' },
            'error': { bg: 'rgba(255, 50, 50, 0.1)', border: 'rgba(255, 50, 50, 0.3)', color: '#ff6666', icon: 'fa-exclamation-triangle' },
            'info': { bg: 'rgba(0, 200, 255, 0.1)', border: 'rgba(0, 200, 255, 0.3)', color: '#00c8ff', icon: 'fa-info-circle' }
        };
        
        const style = colors[type] || colors.info;
        notification.style.background = style.bg;
        notification.style.border = `1px solid ${style.border}`;
        notification.style.color = style.color;
        
        notification.innerHTML = `
            <i class="fas ${style.icon}"></i>
            <span>${message}</span>
            <button class="alert-close" onclick="this.parentElement.remove()">×</button>
        `;
        
        document.body.appendChild(notification);
        
        // Удаляем через 5 секунд
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
    
    // Добавляем стили для анимаций и кнопок
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #6f5ebc, #5a4aa8);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(111, 94, 188, 0.3);
        }
        
        .btn-secondary {
            background: rgba(111, 94, 188, 0.1);
            color: #8a8aff;
            border: 1px solid rgba(111, 94, 188, 0.3);
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-secondary:hover {
            background: rgba(111, 94, 188, 0.2);
            transform: translateY(-2px);
        }
        
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid rgba(111, 94, 188, 0.2);
        }
    `;
    document.head.appendChild(style);
    
    // Функции фильтрации и сортировки
    function filterTasks() {
        // Реализация фильтрации задач
        showNotification('Фильтрация задач', 'info');
    }
    
    function sortTasks() {
        // Реализация сортировки задач
        showNotification('Сортировка задач', 'info');
    }
    
    function showPaymentsStats() {
        // Показать статистику платежей
        showNotification('Статистика платежей', 'info');
    }
    </script>
</body>
</html>