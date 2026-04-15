<?php
require_once 'db.php';

// Хэшируем пароль Demo20 заново
$password = 'Demo20';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "=== ТЕСТ ПАРОЛЕЙ ===<br><br>";
echo "Оригинальный пароль: Demo20<br>";
echo "Новый хэш пароля: " . $hashed_password . "<br><br>";

// Проверяем существующего администратора
$sql = "SELECT id, login, password FROM users WHERE login = 'Admin26'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    echo "=== Администратор найден в базе ===<br>";
    echo "ID: " . $admin['id'] . "<br>";
    echo "Логин: " . $admin['login'] . "<br>";
    echo "Хэш в базе: " . $admin['password'] . "<br>";
    
    // Проверяем пароль
    if (password_verify('Demo20', $admin['password'])) {
        echo "<span style='color: green; font-weight: bold;'>✓ Пароль Demo20 верный!</span><br>";
    } else {
        echo "<span style='color: red; font-weight: bold;'>✗ Пароль Demo20 НЕВЕРНЫЙ!</span><br>";
    }
} else {
    echo "<span style='color: red;'>Администратор с логином Admin26 НЕ НАЙДЕН в базе данных!</span><br><br>";
    
    // Добавляем администратора с правильным паролем
    $insert_sql = "INSERT INTO users (login, password, fio, phone, email) VALUES (?, ?, ?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $fio = 'Системный Администратор';
    $phone = '+7 (999) 000-00-00';
    $email = 'admin@uchus.ru';
    $insert_stmt->bind_param("sssss", 'Admin26', $hashed_password, $fio, $phone, $email);
    
    if ($insert_stmt->execute()) {
        echo "<span style='color: green; font-weight: bold;'>✓ Администратор успешно добавлен!</span><br>";
        echo "Логин: Admin26<br>";
        echo "Пароль: Demo20<br>";
    } else {
        echo "Ошибка при добавлении: " . $conn->error . "<br>";
    }
    $insert_stmt->close();
}

echo "<br>=== Проверка всех пользователей ===<br>";
$all_users = $conn->query("SELECT id, login, password FROM users");
while ($user = $all_users->fetch_assoc()) {
    echo "ID: {$user['id']}, Логин: {$user['login']}<br>";
}

$conn->close();
?>

<br><br>
<a href="login.php" style="color: #007bff;">Перейти на страницу входа</a>