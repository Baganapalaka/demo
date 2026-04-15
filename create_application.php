<?php
session_start();
require_once 'db.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';


$courses_sql = "SELECT id, name, type, description FROM courses ORDER BY type, name";
$courses_result = $conn->query($courses_sql);
$courses = $courses_result->fetch_all(MYSQLI_ASSOC);

// Обработка отправки заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = intval($_POST['course_id']);
    $preferred_start_date = $_POST['preferred_start_date'];
    $payment_method = $_POST['payment_method'];
    
    if (empty($course_id) || empty($preferred_start_date) || empty($payment_method)) {
        $error_message = 'Пожалуйста, заполните все поля';
    } else {
        $check_course = $conn->prepare("SELECT id FROM courses WHERE id = ?");
        $check_course->bind_param("i", $course_id);
        $check_course->execute();
        $course_result = $check_course->get_result();
        
        if ($course_result->num_rows > 0) {
            $status = 'Новая';
            $insert_sql = "INSERT INTO applications (user_id, course_id, preferred_start_date, payment_method, status) 
                           VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("iisss", $user_id, $course_id, $preferred_start_date, $payment_method, $status);
            
            if ($insert_stmt->execute()) {
                $success_message = 'Заявка успешно создана! Она отправлена на согласование администратору.';
                echo "<script>setTimeout(function() { window.location.href = 'profile.php'; }, 2000);</script>";
            } else {
                $error_message = 'Ошибка при создании заявки: ' . $conn->error;
            }
            $insert_stmt->close();
        } else {
            $error_message = 'Выбранный курс не существует';
        }
        $check_course->close();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заявки - Учусь.РФ</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .application-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .form-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-header h1 {
            margin-bottom: 10px;
        }
        
        .form-header p {
            color: #666;
        }
        
        .course-select {
            width: 100%;
            padding: 12px 15px;
            font-size: 16px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
        }
        
        .course-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 10px;
            display: none;
        }
        
        .course-info.show {
            display: block;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .radio-option input[type="radio"] {
            width: auto;
            margin: 0;
        }
        
        .radio-option label {
            margin: 0;
            cursor: pointer;
        }
        
        input[type="date"] {
            width: 100%;
            padding: 12px 15px;
            font-size: 16px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
        }
        
        input[type="date"]:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            width: auto;
            padding: 10px 20px;
            margin-top: 0;
        }
        
        .btn-back:hover {
            background: #5a6268;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            .form-card {
                padding: 20px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn-back, .btn-primary {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="application-container">
        <div class="form-card">
        <div class="logo-inline" style="display: flex; align-items: center; justify-content: center; gap: 12px;">
    <img src="img/students_corner.png" alt="Логотип" style="width: 35px; height: auto;">
    <h1>Учусь.РФ</h1>
</div>
            <div class="form-header">
                <h1>Новая заявка на обучение</h1>
                <p>Заполните форму для записи на курс</p>
            </div>
            
            <?php if ($error_message): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="applicationForm">
                <div class="form-group">
                    <label for="course_id">Выберите курс</label>
                    <select id="course_id" name="course_id" class="course-select" required>
                        <option value="">-- Выберите курс --</option>
                        <?php 
                        $current_type = '';
                        foreach ($courses as $course): 
                            if ($current_type != $course['type']):
                                if ($current_type != ''): echo '</optgroup>'; endif;
                                $current_type = $course['type'];
                                $type_label = '';
                                switch($course['type']) {
                                    case 'охрана труда':
                                        $type_label = 'Охрана труда';
                                        break;
                                    case 'повышение квалификации':
                                        $type_label = 'Повышение квалификации';
                                        break;
                                    case 'переподготовка':
                                        $type_label = 'Профессиональная переподготовка';
                                        break;
                                    default:
                                        $type_label = $course['type'];
                                }
                                echo '<optgroup label="' . htmlspecialchars($type_label) . '">';
                            endif;
                        ?>
                            <option value="<?php echo $course['id']; ?>" 
                                    data-type="<?php echo htmlspecialchars($course['type']); ?>"
                                    data-description="<?php echo htmlspecialchars($course['description']); ?>">
                                <?php echo htmlspecialchars($course['name']); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($current_type != ''): echo '</optgroup>'; endif; ?>
                    </select>
                    <div id="courseInfo" class="course-info">
                        <strong>Описание курса:</strong>
                        <p id="courseDescription"></p>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="preferred_start_date">Предпочтительная дата начала обучения</label>
                    <input type="date" id="preferred_start_date" name="preferred_start_date" 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                    <div class="helper-text">Выберите удобную для вас дату начала занятий</div>
                </div>
                
                <div class="form-group">
                    <label>Способ оплаты</label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="payment_online" name="payment_method" value="онлайн" required>
                            <label for="payment_online">Онлайн (банковской картой)</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="payment_card" name="payment_method" value="банковская карта">
                            <label for="payment_card">Банковская карта (в офисе)</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="payment_company" name="payment_method" value="счет ораганизации">
                            <label for="payment_company">Счет организации</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="payment_cash" name="payment_method" value="наличными">
                            <label for="payment_cash">Наличными (в офисе)</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="profile.php" class="btn btn-back">Вернуться в личный кабинет</a>
                    <button type="submit" class="btn btn-primary">Отправить заявку</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        const courseSelect = document.getElementById('course_id');
        const courseInfo = document.getElementById('courseInfo');
        const courseDescription = document.getElementById('courseDescription');
        
        courseSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const description = selectedOption.getAttribute('data-description');
            
            if (description && description.trim() !== '') {
                courseDescription.textContent = description;
                courseInfo.classList.add('show');
            } else {
                courseInfo.classList.remove('show');
            }
        });
        
        const dateInput = document.getElementById('preferred_start_date');
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        dateInput.min = tomorrow.toISOString().split('T')[0];
    </script>
</body>
</html>