<?php
session_start();
require_once 'db.php';

// Если пользователь уже авторизован
if (isset($_SESSION['user_id'])) {
    // Проверяем, является ли пользователь администратором
    if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
        header("Location: admin.php");
    } else {
        header("Location: profile.php");
    }
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($login) || empty($password)) {
        $error = 'Пожалуйста, заполните все поля';
    } else {
        // Поиск пользователя по логину
        $sql = "SELECT id, login, password, fio FROM users WHERE login = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Проверка пароля
            if (password_verify($password, $user['password'])) {
                // Проверяем, является ли пользователь администратором
                $is_admin = ($user['login'] === 'Admin26');
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_login'] = $user['login'];
                $_SESSION['user_fio'] = $user['fio'];
                $_SESSION['is_admin'] = $is_admin;
                
                if ($is_admin) {
                    $success = 'Вход выполнен успешно! Перенаправление в панель администратора...';
                    header("refresh:2; url=admin.php");
                } else {
                    $success = 'Вход выполнен успешно! Перенаправление...';
                    header("refresh:2; url=profile.php");
                }
            } else {
                $error = 'Неверный логин или пароль';
                error_log("Пароль не совпадает для пользователя: $login");
            }
        } else {
            $error = 'Неверный логин или пароль';
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Учусь.РФ</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            font-size: 12px;
            display: none;
        }
        .debug-info.show {
            display: block;
        }
        .debug-toggle {
            text-align: center;
            margin-top: 15px;
        }
        .debug-toggle button {
            background: none;
            border: none;
            color: #007bff;
            cursor: pointer;
            font-size: 12px;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <h1>Учусь.РФ</h1>
        <h2>Вход в личный кабинет</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="login">Логин</label>
                <input type="text" id="login" name="login" required 
                       value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>"
                       placeholder="Введите ваш логин">
            </div>
            
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Введите ваш пароль">
            </div>
            
            <button type="submit" class="btn btn-primary">Войти</button>
        </form>
        
        <div class="auth-footer">
            <a href="register.php">Еще не зарегистрированы? Регистрация</a>
        </div>
        
        <div class="debug-toggle">
            <button type="button" onclick="toggleDebug()">Показать отладочную информацию</button>
        </div>
        
        <div class="debug-info" id="debugInfo">
            <strong>Отладка:</strong><br>
            <?php
            // Проверяем существование администратора
            $check_admin = $conn->query("SELECT id, login FROM users WHERE login = 'Admin26'");
            if ($check_admin && $check_admin->num_rows > 0) {
                $admin_data = $check_admin->fetch_assoc();
                echo "✓ Администратор найден в базе (ID: {$admin_data['id']})<br>";
            } else {
                echo "✗ Администратор НЕ найден в базе!<br>";
            }
            
            // Показываем всех пользователей
            $all_users = $conn->query("SELECT id, login FROM users LIMIT 5");
            echo "Пользователи в базе: ";
            while ($u = $all_users->fetch_assoc()) {
                echo "{$u['login']} ";
            }
            ?>
        </div>
    </div>
    
    <script>
        function toggleDebug() {
            var debugDiv = document.getElementById('debugInfo');
            debugDiv.classList.toggle('show');
        }
    </script>
</body>
</html>