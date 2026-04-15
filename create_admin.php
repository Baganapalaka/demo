<?php
require_once 'db.php';

// Параметры администратора
$login = 'Admin26';
$password = 'Demo20';
$fio = 'Системный Администратор';
$phone = '+7 (999) 000-00-00';
$email = 'admin@uchus.ru';

// Хэшируем пароль
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Проверяем, существует ли уже администратор
$check_sql = "SELECT id FROM users WHERE login = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $login);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    // Обновляем пароль существующего администратора
    $update_sql = "UPDATE users SET password = ? WHERE login = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ss", $hashed_password, $login);
    
    if ($update_stmt->execute()) {
        echo "<span style='color: green;'>✓ Пароль для администратора $login обновлен!</span><br>";
    } else {
        echo "<span style='color: red;'>✗ Ошибка обновления: " . $conn->error . "</span><br>";
    }
    $update_stmt->close();
} else {
    // Добавляем нового администратора
    $insert_sql = "INSERT INTO users (login, password, fio, phone, email) VALUES (?, ?, ?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("sssss", $login, $hashed_password, $fio, $phone, $email);
    
    if ($insert_stmt->execute()) {
        echo "<span style='color: green;'>✓ Администратор $login успешно добавлен!</span><br>";
    } else {
        echo "<span style='color: red;'>✗ Ошибка добавления: " . $conn->error . "</span><br>";
    }
    $insert_stmt->close();
}

echo "<br><strong>Данные для входа:</strong><br>";
echo "Логин: Admin26<br>";
echo "Пароль: Demo20<br>";
echo "Хэш пароля: " . $hashed_password . "<br>";

// Проверяем, правильно ли работает проверка пароля
$test_verify = password_verify('Demo20', $hashed_password);
echo "<br>Проверка пароля: " . ($test_verify ? "<span style='color: green;'>✓ ВЕРНО</span>" : "<span style='color: red;'>✗ НЕВЕРНО</span>") . "<br>";

$check_stmt->close();
$conn->close();
?>

<br><br>
<a href="login.php" style="color: #007bff;">Перейти на страницу входа</a>