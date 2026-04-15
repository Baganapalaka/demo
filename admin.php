<?php
session_start();
require_once 'db.php';

// Проверка авторизации администратора через таблицу users
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
        $login = $_POST['login'];
        $password = $_POST['password'];
        
        // Проверяем в базе данных пользователя с логином Admin26
        $sql = "SELECT id, login, password FROM users WHERE login = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Проверяем пароль
            if (password_verify($password, $user['password'])) {
                // Дополнительная проверка: является ли пользователь администратором
                // Можно добавить поле is_admin в таблицу users, но для простоты проверяем логин
                if ($user['login'] === 'Admin26') {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_login'] = $user['login'];
                    header("Location: admin.php");
                    exit();
                } else {
                    $error = 'У вас нет прав администратора';
                }
            } else {
                $error = 'Неверный логин или пароль';
            }
        } else {
            $error = 'Неверный логин или пароль';
        }
        $stmt->close();
    }
    
    // Показываем форму входа
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Вход в панель администратора - Учусь.РФ</title>
        <link rel="stylesheet" href="css/style.css">
        <style>
            .admin-login-container {
                max-width: 450px;
                margin: 100px auto;
                padding: 0 20px;
            }
            .admin-badge {
                background: #dc3545;
                color: white;
                padding: 5px 12px;
                border-radius: 20px;
                font-size: 12px;
                display: inline-block;
                margin-bottom: 15px;
            }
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
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="login">Логин администратора</label>
                        <input type="text" id="login" name="login" required placeholder="Введите логин">
                        <div class="helper-text">Используйте логин: Admin26</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Пароль</label>
                        <input type="password" id="password" name="password" required placeholder="Введите пароль">
                        <div class="helper-text">Пароль: Demo20</div>
                    </div>
                    
                    <button type="submit" name="admin_login" class="btn btn-primary">Войти в панель</button>
                </form>
                
                <div class="auth-footer">
                    <a href="login.php">Вернуться на страницу пользователя</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Если дошли сюда, значит админ авторизован
// Получение статистики
$stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Новая' THEN 1 ELSE 0 END) as new_count,
                SUM(CASE WHEN status = 'Идет обучение' THEN 1 ELSE 0 END) as learning_count,
                SUM(CASE WHEN status = 'Обучение завершено' THEN 1 ELSE 0 END) as completed_count
              FROM applications";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Обработка изменения статуса заявки
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $application_id = intval($_POST['application_id']);
    $new_status = $_POST['new_status'];
    
    $allowed_statuses = ['Новая', 'Идет обучение', 'Обучение завершено'];
    
    if (in_array($new_status, $allowed_statuses)) {
        $update_sql = "UPDATE applications SET status = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_status, $application_id);
        
        if ($update_stmt->execute()) {
            $success_message = 'Статус заявки успешно обновлен';
            // Обновляем статистику после изменения
            $stats_result = $conn->query($stats_sql);
            $stats = $stats_result->fetch_assoc();
        } else {
            $error_message = 'Ошибка при обновлении статуса';
        }
        $update_stmt->close();
    } else {
        $error_message = 'Недопустимый статус';
    }
}

// Получение всех заявок
$sql = "SELECT a.*, 
               u.login, u.fio, u.phone, u.email,
               c.name as course_name, c.type as course_type
        FROM applications a
        JOIN users u ON a.user_id = u.id
        JOIN courses c ON a.course_id = c.id
        ORDER BY 
            CASE a.status 
                WHEN 'Новая' THEN 1
                WHEN 'Идет обучение' THEN 2
                WHEN 'Обучение завершено' THEN 3
            END,
            a.created_at DESC";

$result = $conn->query($sql);
$applications = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора - Учусь.РФ</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .admin-header {
            background: white;
            border-radius: 20px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .admin-title h1 {
            font-size: 28px;
            margin-bottom: 5px;
            text-align: left;
        }
        
        .admin-title p {
            color: #666;
            font-size: 14px;
        }
        
        .admin-badge-header {
            background: #dc3545;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card-admin {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card-admin:hover {
            transform: translateY(-3px);
        }
        
        .stat-card-admin.total {
            border-top: 4px solid #007bff;
        }
        
        .stat-card-admin.new {
            border-top: 4px solid #ffc107;
        }
        
        .stat-card-admin.learning {
            border-top: 4px solid #17a2b8;
        }
        
        .stat-card-admin.completed {
            border-top: 4px solid #28a745;
        }
        
        .stat-number-admin {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label-admin {
            font-size: 14px;
            color: #666;
        }
        
        .applications-table-container {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .section-header h3 {
            font-size: 20px;
            margin: 0;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #dee2e6;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .filter-btn.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .filter-btn:hover {
            border-color: #007bff;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 15px 12px;
            background: #f8f9fa;
            font-weight: 600;
            font-size: 14px;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        td {
            padding: 15px 12px;
            border-bottom: 1px solid #dee2e6;
            font-size: 14px;
            vertical-align: top;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-badge.new {
            background: #ffc107;
            color: #333;
        }
        
        .status-badge.learning {
            background: #17a2b8;
            color: white;
        }
        
        .status-badge.completed {
            background: #28a745;
            color: white;
        }
        
        .status-select {
            padding: 6px 10px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            background: white;
            cursor: pointer;
        }
        
        .status-select:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .btn-update {
            background: #007bff;
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 500;
            transition: background 0.3s ease;
        }
        
        .btn-update:hover {
            background: #0d47a1;
        }
        
        .user-info {
            font-size: 13px;
        }
        
        .user-name {
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .user-contact {
            color: #666;
            font-size: 12px;
        }
        
        .course-info {
            font-weight: 500;
            color: #007bff;
            margin-bottom: 4px;
        }
        
        .course-type {
            font-size: 12px;
            color: #666;
        }
        
        .date-info {
            font-size: 12px;
            color: #666;
        }
        
        .btn-logout-admin {
            background: #dc3545;
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s ease;
            display: inline-block;
        }
        
        .btn-logout-admin:hover {
            background: #c82333;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .admin-container {
                padding: 15px;
            }
            
            .admin-header {
                flex-direction: column;
                text-align: center;
            }
            
            .admin-title h1 {
                text-align: center;
            }
            
            th, td {
                padding: 10px 8px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 1024px) {
            .applications-table-container {
                overflow-x: scroll;
            }
            
            table {
                min-width: 900px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <div class="admin-title">
                <h1>Панель управления</h1>
                <p>Управление заявками на обучение</p>
            </div>
            <div style="display: flex; gap: 15px; align-items: center;">
                <span class="admin-badge-header">Администратор: <?php echo htmlspecialchars($_SESSION['admin_login']); ?></span>
                <a href="admin_logout.php" class="btn-logout-admin">Выйти</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card-admin total">
                <div class="stat-number-admin"><?php echo $stats['total']; ?></div>
                <div class="stat-label-admin">Всего заявок</div>
            </div>
            <div class="stat-card-admin new">
                <div class="stat-number-admin"><?php echo $stats['new_count']; ?></div>
                <div class="stat-label-admin">Новые</div>
            </div>
            <div class="stat-card-admin learning">
                <div class="stat-number-admin"><?php echo $stats['learning_count']; ?></div>
                <div class="stat-label-admin">В процессе обучения</div>
            </div>
            <div class="stat-card-admin completed">
                <div class="stat-number-admin"><?php echo $stats['completed_count']; ?></div>
                <div class="stat-label-admin">Завершено</div>
            </div>
        </div>
        
        <?php if ($success_message): ?>
            <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <div class="applications-table-container">
            <div class="section-header">
                <h3>Список всех заявок</h3>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="all">Все</button>
                    <button class="filter-btn" data-filter="Новая">Новые</button>
                    <button class="filter-btn" data-filter="Идет обучение">В процессе</button>
                    <button class="filter-btn" data-filter="Обучение завершено">Завершенные</button>
                </div>
            </div>
            
            <?php if (empty($applications)): ?>
                <div class="empty-state">
                    <p>Заявок пока нет</p>
                </div>
            <?php else: ?>
                <table id="applicationsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Пользователь</th>
                            <th>Курс</th>
                            <th>Дата начала</th>
                            <th>Способ оплаты</th>
                            <th>Дата подачи</th>
                            <th>Статус</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr data-status="<?php echo htmlspecialchars($app['status']); ?>">
                                <td><?php echo $app['id']; ?></td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($app['fio']); ?></div>
                                        <div class="user-contact"><?php echo htmlspecialchars($app['login']); ?></div>
                                        <div class="user-contact"><?php echo htmlspecialchars($app['phone']); ?></div>
                                        <div class="user-contact"><?php echo htmlspecialchars($app['email']); ?></div>
                                    </div>
                                 </td>
                                <td>
                                    <div class="course-info"><?php echo htmlspecialchars($app['course_name']); ?></div>
                                    <div class="course-type"><?php echo htmlspecialchars($app['course_type']); ?></div>
                                 </td>
                                <td>
                                    <?php echo date('d.m.Y', strtotime($app['preferred_start_date'])); ?>
                                 </td>
                                <td><?php echo htmlspecialchars($app['payment_method']); ?></td>
                                <td>
                                    <?php echo date('d.m.Y H:i', strtotime($app['created_at'])); ?>
                                 </td>
                                <td>
                                    <span class="status-badge <?php 
                                        echo $app['status'] == 'Новая' ? 'new' : ($app['status'] == 'Идет обучение' ? 'learning' : 'completed'); 
                                    ?>">
                                        <?php echo htmlspecialchars($app['status']); ?>
                                    </span>
                                 </td>
                                <td>
                                    <form method="POST" action="" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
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
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        const filterBtns = document.querySelectorAll('.filter-btn');
        const tableRows = document.querySelectorAll('#applicationsTable tbody tr');
        
        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filterValue = this.getAttribute('data-filter');
                
                tableRows.forEach(row => {
                    if (filterValue === 'all') {
                        row.style.display = '';
                    } else {
                        const rowStatus = row.getAttribute('data-status');
                        if (rowStatus === filterValue) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>