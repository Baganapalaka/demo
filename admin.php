<?php
session_start();
require_once 'db.php';

// Проверка прав администратора
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

if (!$is_admin) {
    // Если пользователь залогинен но не админ
    if (isset($_SESSION['user_id'])) {
        header("Location: profile.php");
        exit();
    }
    
    // Форма входа для администратора
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE login = 'Admin26'");
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        
        if ($admin && password_verify($_POST['password'], $admin['password'])) {
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['user_login'] = 'Admin26';
            $_SESSION['user_fio'] = 'Системный Администратор';
            $_SESSION['is_admin'] = true;
            header("Location: admin.php");
            exit();
        }
        $error = 'Неверный логин или пароль';
    }
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Вход для администратора - Учусь.РФ</title>
        <link rel="stylesheet" href="css/style.css">
        <style>
            .admin-login-container { max-width: 450px; margin: 100px auto; padding: 0 20px; }
            .admin-badge { background: #dc3545; color: white; padding: 5px 12px; border-radius: 20px; font-size: 12px; display: inline-block; margin-bottom: 15px; }
        </style>
    </head>
    <body>
        <div class="admin-login-container">
            <div class="auth-container">
                <div style="text-align: center;">
                    <span class="admin-badge">Администратор</span>
                    <h1>Учусь.РФ</h1>
                    <h2>Вход в панель управления</h2>
                </div>
                <?php if (isset($error)): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label>Логин</label>
                        <input type="text" name="login" value="Admin26" readonly style="background:#f5f5f5;">
                    </div>
                    <div class="form-group">
                        <label>Пароль</label>
                        <input type="password" name="password" required placeholder="Введите пароль Demo20">
                    </div>
                    <button type="submit" name="admin_login" class="btn btn-primary">Войти</button>
                </form>
                <div class="auth-footer"><a href="login.php">Вернуться на страницу пользователя</a></div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Обработка изменения статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $statuses = ['Новая', 'Идет обучение', 'Обучение завершено'];
    if (in_array($_POST['new_status'], $statuses)) {
        $stmt = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $_POST['new_status'], $_POST['application_id']);
        $stmt->execute();
        $message = $stmt->affected_rows > 0 ? 'Статус обновлен' : 'Ошибка';
    }
}

// Получение данных
$stats = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(status = 'Новая') as new_count,
    SUM(status = 'Идет обучение') as learning_count,
    SUM(status = 'Обучение завершено') as completed_count
FROM applications")->fetch_assoc();

$applications = $conn->query("
    SELECT a.*, u.login, u.fio, u.phone, u.email, c.name as course_name, c.type as course_type
    FROM applications a
    JOIN users u ON a.user_id = u.id
    JOIN courses c ON a.course_id = c.id
    ORDER BY FIELD(a.status, 'Новая', 'Идет обучение', 'Обучение завершено'), a.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель администратора - Учусь.РФ</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .admin-container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .admin-header { background: white; border-radius: 20px; padding: 25px 30px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .admin-badge-header { background: #dc3545; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-number { font-size: 36px; font-weight: 700; }
        .stat-card.total { border-top: 4px solid #007bff; }
        .stat-card.new { border-top: 4px solid #ffc107; }
        .stat-card.learning { border-top: 4px solid #17a2b8; }
        .stat-card.completed { border-top: 4px solid #28a745; }
        .applications-table { background: white; border-radius: 20px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow-x: auto; }
        .filter-buttons { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-btn { padding: 8px 16px; border: 2px solid #dee2e6; background: white; border-radius: 8px; cursor: pointer; }
        .filter-btn.active { background: #007bff; color: white; border-color: #007bff; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; background: #f8f9fa; font-weight: 600; border-bottom: 2px solid #dee2e6; }
        td { padding: 12px; border-bottom: 1px solid #dee2e6; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; }
        .status-badge.new { background: #ffc107; }
        .status-badge.learning { background: #17a2b8; color: white; }
        .status-badge.completed { background: #28a745; color: white; }
        .status-select { padding: 6px 10px; border: 2px solid #dee2e6; border-radius: 8px; }
        .btn-update { background: #007bff; color: white; border: none; padding: 6px 15px; border-radius: 8px; cursor: pointer; }
        .btn-update:hover { background: #0d47a1; }
        .btn-logout { background: #dc3545; color: white; padding: 10px 20px; border-radius: 10px; text-decoration: none; }
        .btn-logout:hover { background: #c82333; }
        .user-name { font-weight: 600; }
        .user-contact { color: #666; font-size: 12px; }
        .course-name { font-weight: 500; color: #007bff; }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: 1fr 1fr; } .admin-header { flex-direction: column; text-align: center; } }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <div>
                <h1 style="margin-bottom: 5px;">Панель управления</h1>
                <p style="color: #666;">Управление заявками на обучение</p>
            </div>
            <div style="display: flex; gap: 15px; align-items: center;">
                <span class="admin-badge-header">Администратор: <?php echo htmlspecialchars($_SESSION['user_login']); ?></span>
                <a href="admin_logout.php" class="btn-logout">Выйти</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card total"><div class="stat-number"><?php echo $stats['total']; ?></div><div>Всего заявок</div></div>
            <div class="stat-card new"><div class="stat-number"><?php echo $stats['new_count']; ?></div><div>Новые</div></div>
            <div class="stat-card learning"><div class="stat-number"><?php echo $stats['learning_count']; ?></div><div>В процессе</div></div>
            <div class="stat-card completed"><div class="stat-number"><?php echo $stats['completed_count']; ?></div><div>Завершено</div></div>
        </div>
        
        <?php if (isset($message)): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="applications-table">
            <div class="filter-buttons">
                <button class="filter-btn active" data-filter="all">Все</button>
                <button class="filter-btn" data-filter="Новая">Новые</button>
                <button class="filter-btn" data-filter="Идет обучение">В процессе</button>
                <button class="filter-btn" data-filter="Обучение завершено">Завершенные</button>
            </div>
            
            <table id="applicationsTable">
                <thead>
                    <tr><th>ID</th><th>Пользователь</th><th>Курс</th><th>Дата начала</th><th>Оплата</th><th>Дата подачи</th><th>Статус</th><th>Действие</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                    <tr data-status="<?php echo $app['status']; ?>">
                        <td><?php echo $app['id']; ?></td>
                        <td>
                            <div class="user-name"><?php echo htmlspecialchars($app['fio']); ?></div>
                            <div class="user-contact"><?php echo htmlspecialchars($app['login']); ?></div>
                            <div class="user-contact"><?php echo htmlspecialchars($app['phone']); ?></div>
                        </td>
                        <td>
                            <div class="course-name"><?php echo htmlspecialchars($app['course_name']); ?></div>
                            <div class="user-contact"><?php echo htmlspecialchars($app['course_type']); ?></div>
                        </td>
                        <td><?php echo date('d.m.Y', strtotime($app['preferred_start_date'])); ?></td>
                        <td><?php echo htmlspecialchars($app['payment_method']); ?></td>
                        <td><?php echo date('d.m.Y H:i', strtotime($app['created_at'])); ?></td>
                        <td><span class="status-badge <?php echo $app['status'] == 'Новая' ? 'new' : ($app['status'] == 'Идет обучение' ? 'learning' : 'completed'); ?>"><?php echo $app['status']; ?></span></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <select name="new_status" class="status-select">
                                    <option value="Новая" <?php echo $app['status'] == 'Новая' ? 'selected' : ''; ?>>Новая</option>
                                    <option value="Идет обучение" <?php echo $app['status'] == 'Идет обучение' ? 'selected' : ''; ?>>Идет обучение</option>
                                    <option value="Обучение завершено" <?php echo $app['status'] == 'Обучение завершено' ? 'selected' : ''; ?>>Обучение завершено</option>
                                </select>
                                <button type="submit" name="update_status" class="btn-update">Изменить</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                let filter = this.dataset.filter;
                document.querySelectorAll('#applicationsTable tbody tr').forEach(row => {
                    row.style.display = filter === 'all' || row.dataset.status === filter ? '' : 'none';
                });
            });
        });
    </script>
</body>
</html>