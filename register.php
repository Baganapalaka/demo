<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $fio = trim($_POST['fio'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Валидация
    if (empty($login) || empty($password) || empty($fio) || empty($phone) || empty($email)) {
        $error = 'Пожалуйста, заполните все поля';
    } elseif (!preg_match('/^[a-zA-Z0-9]{6,}$/', $login)) {
        $error = 'Логин должен содержать только латинские буквы и цифры, минимум 6 символов';
    } elseif (strlen($password) < 8) {
        $error = 'Пароль должен содержать минимум 8 символов';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email адрес';
    } elseif (!preg_match('/^[\+\d\s\-\(\)]{10,}$/', $phone)) {
        $error = 'Введите корректный номер телефона';
    } else {
        $check_sql = "SELECT id FROM users WHERE login = ? OR email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $login, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'Пользователь с таким логином или email уже существует';
        } else {
            // Хэширование пароля
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $insert_sql = "INSERT INTO users (login, password, fio, phone, email) VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("sssss", $login, $hashed_password, $fio, $phone, $email);
            
            if ($insert_stmt->execute()) {
                $success = 'Регистрация успешно завершена! Перенаправление на страницу входа...';
                header("refresh:2; url=login.php");
            } else {
                $error = 'Ошибка при регистрации: ' . $conn->error;
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Учусь.РФ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
    <div class="logo-inline">
        <img src="img/students_corner.png" alt="Логотип">
        <h1>Учусь.РФ</h1>
    </div>
        <h2>Регистрация нового пользователя</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="login">Логин *</label>
                <input type="text" id="login" name="login" required 
                       value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>"
                       placeholder="Только латиница и цифры, мин. 6 символов">
                <div class="helper-text">Логин должен содержать только латинские буквы и цифры, минимум 6 символов</div>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль *</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Минимум 8 символов">
                <div class="helper-text">Пароль должен содержать минимум 8 символов</div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Подтверждение пароля *</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <div class="form-group">
                <label for="fio">ФИО *</label>
                <input type="text" id="fio" name="fio" required 
                       value="<?php echo htmlspecialchars($_POST['fio'] ?? ''); ?>"
                       placeholder="Иванов Иван Иванович">
            </div>
            
            <div class="form-group">
                <label for="phone">Контактный телефон *</label>
                <input type="tel" id="phone" name="phone" required 
                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                       placeholder="+7 (999) 123-45-67">
            </div>
            
            <div class="form-group">
                <label for="email">E-mail *</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                       placeholder="example@mail.ru">
            </div>
            
            <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
        </form>
        
        <div class="auth-footer">
            <a href="login.php">Уже есть аккаунт? Войти</a>
        </div>
    </div>
</body>
</html>