<?php
session_start();
require_once 'db.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
    header("Location: admin.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Обработка отправки отзыва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $application_id = intval($_POST['application_id']);
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    
    if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
        $check_sql = "SELECT id FROM applications WHERE id = ? AND user_id = ? AND status = 'Обучение завершено'";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $application_id, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $review_check = $conn->prepare("SELECT id FROM reviews WHERE application_id = ?");
            $review_check->bind_param("i", $application_id);
            $review_check->execute();
            $review_result = $review_check->get_result();
            
            if ($review_result->num_rows == 0) {
                $insert_sql = "INSERT INTO reviews (application_id, rating, comment) VALUES (?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("iis", $application_id, $rating, $comment);
                
                if ($insert_stmt->execute()) {
                    $success_message = 'Спасибо за ваш отзыв!';
                } else {
                    $error_message = 'Ошибка при сохранении отзыва';
                }
                $insert_stmt->close();
            } else {
                $error_message = 'Отзыв для этой заявки уже оставлен';
            }
            $review_check->close();
        } else {
            $error_message = 'Вы можете оставить отзыв только для завершенных курсов';
        }
        $check_stmt->close();
    } else {
        $error_message = 'Пожалуйста, поставьте оценку от 1 до 5 и напишите комментарий';
    }
}


$sql = "SELECT a.*, c.name as course_name, c.type as course_type,
        (SELECT COUNT(*) FROM reviews WHERE application_id = a.id) as has_review
        FROM applications a 
        JOIN courses c ON a.course_id = c.id 
        WHERE a.user_id = ? 
        ORDER BY a.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$applications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

//отзывы
$reviews_sql = "SELECT r.*, a.id as application_id, c.name as course_name 
                FROM reviews r 
                JOIN applications a ON r.application_id = a.id 
                JOIN courses c ON a.course_id = c.id 
                WHERE a.user_id = ? 
                ORDER BY r.created_at DESC";
$reviews_stmt = $conn->prepare($reviews_sql);
$reviews_stmt->bind_param("i", $user_id);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();
$reviews = $reviews_result->fetch_all(MYSQLI_ASSOC);
$reviews_stmt->close();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - Учусь.РФ</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .welcome-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .welcome-card h2 {
            text-align: left;
            margin-bottom: 10px;
        }
        
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            background: #007bff;
            color: white;
            padding: 20px;
            border-radius: 15px;
            flex: 1;
            min-width: 150px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: 700;
        }
        
        .stat-label {
            font-size: 14px;
            margin-top: 10px;
        }
        
        .applications-section, .reviews-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }
        
        .application-card {
            border: 2px solid #dee2e6;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .application-card:hover {
            border-color: #007bff;
            box-shadow: 0 2px 8px rgba(0,123,255,0.1);
        }
        
        .application-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .course-name {
            font-size: 18px;
            font-weight: 600;
            color: #007bff;
        }
        
        .status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .status-new {
            background: #ffc107;
            color: #333;
        }
        
        .status-learning {
            background: #17a2b8;
            color: white;
        }
        
        .status-completed {
            background: #28a745;
            color: white;
        }
        
        .application-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            font-size: 14px;
        }
        
        .detail-label {
            font-weight: 600;
            color: #666;
        }
        
        .review-form {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
        }
        
        .rating-stars {
            display: flex;
            gap: 10px;
            margin: 10px 0;
        }
        
        .star {
            font-size: 30px;
            cursor: pointer;
            color: #dee2e6;
            transition: color 0.3s ease;
        }
        
        .star.active, .star:hover {
            color: #ffc107;
        }
        
        textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            resize: vertical;
        }
        
        .btn-small {
            width: auto;
            padding: 10px 20px;
            margin-top: 10px;
        }
        
        .review-card {
            border-left: 4px solid #007bff;
            background: #f8f9fa;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 10px;
        }
        
        .review-rating {
            color: #ffc107;
            font-size: 18px;
            margin-bottom: 10px;
        }
        
        .review-text {
            margin: 10px 0;
            line-height: 1.5;
        }
        
        .review-date {
            font-size: 12px;
            color: #666;
        }
        
        .logout-section {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .btn-logout {
            background: #dc3545;
            color: white;
            width: 100%;
            max-width: 300px;
            margin: 0 auto;
            display: inline-block;
        }
        
        .btn-logout:hover {
            background: #c82333;
        }
        
        .btn-create {
            background: #28a745;
            color: white;
        }
        
        .btn-create:hover {
            background: #218838;
        }
        
        @media (max-width: 768px) {
            .stats {
                flex-direction: column;
            }
            
            .application-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .header-row {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="welcome-card">
        <div class="logo-inline">
            <img src="img/students_corner.png" alt="Логотип">
            <h1>Учусь.РФ</h1>
        </div>
            <div class="header-row">
                <div>
                    <h2>Добро пожаловать, <?php echo htmlspecialchars($_SESSION['user_fio']); ?>!</h2>
                    <p style="color: #666;">Личный кабинет пользователя</p>
                </div>
                <a href="create_application.php" class="btn btn-create">+ Новая заявка</a>
            </div>
            
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($applications); ?></div>
                    <div class="stat-label">Всего заявок</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $completed = array_filter($applications, function($app) {
                            return $app['status'] == 'Обучение завершено';
                        });
                        echo count($completed);
                        ?>
                    </div>
                    <div class="stat-label">Завершено курсов</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($reviews); ?></div>
                    <div class="stat-label">Оставлено отзывов</div>
                </div>
            </div>
        </div>
        
        <?php if ($success_message): ?>
            <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <div class="applications-section">
            <h3 class="section-title">История моих заявок</h3>
            <?php if (empty($applications)): ?>
                <p style="text-align: center; color: #666; padding: 40px;">
                    У вас пока нет заявок. <a href="create_application.php" style="color: #007bff;">Создать первую заявку</a>
                </p>
            <?php else: ?>
                <?php foreach ($applications as $app): ?>
                    <div class="application-card">
                        <div class="application-header">
                            <div class="course-name"><?php echo htmlspecialchars($app['course_name']); ?></div>
                            <div class="status status-<?php 
                                echo $app['status'] == 'Новая' ? 'new' : ($app['status'] == 'Идет обучение' ? 'learning' : 'completed'); 
                            ?>">
                                <?php echo htmlspecialchars($app['status']); ?>
                            </div>
                        </div>
                        
                        <div class="application-details">
                            <div class="detail-item">
                                <div class="detail-label">Тип курса:</div>
                                <div><?php echo htmlspecialchars($app['course_type']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Дата начала:</div>
                                <div><?php echo date('d.m.Y', strtotime($app['preferred_start_date'])); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Способ оплаты:</div>
                                <div><?php echo htmlspecialchars($app['payment_method']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Дата подачи:</div>
                                <div><?php echo date('d.m.Y H:i', strtotime($app['created_at'])); ?></div>
                            </div>
                        </div>
                        
                        <?php if ($app['status'] == 'Обучение завершено' && $app['has_review'] == 0): ?>
                            <div class="review-form">
                                <form method="POST" action="">
                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                    <div>
                                        <label style="font-weight: 600;">Ваша оценка:</label>
                                        <div class="rating-stars" data-application="<?php echo $app['id']; ?>">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="star" data-rating="<?php echo $i; ?>">★</span>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="rating" id="rating_<?php echo $app['id']; ?>" required>
                                    </div>
                                    <div style="margin-top: 15px;">
                                        <label style="font-weight: 600;">Ваш отзыв:</label>
                                        <textarea name="comment" rows="3" required placeholder="Поделитесь впечатлениями о курсе..."></textarea>
                                    </div>
                                    <button type="submit" name="submit_review" class="btn btn-primary btn-small">Оставить отзыв</button>
                                </form>
                            </div>
                        <?php elseif ($app['status'] == 'Обучение завершено' && $app['has_review'] > 0): ?>
                            <div class="success-message" style="margin-top: 15px; margin-bottom: 0;">
                                Вы уже оставили отзыв на этот курс
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($reviews)): ?>
            <div class="reviews-section">
                <h3 class="section-title">Мои отзывы</h3>
                <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                            <?php endfor; ?>
                        </div>
                        <div style="font-weight: 600; margin-bottom: 5px;">
                            <?php echo htmlspecialchars($review['course_name']); ?>
                        </div>
                        <div class="review-text">
                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                        </div>
                        <div class="review-date">
                            <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="logout-section">
            <a href="logout.php" class="btn btn-logout">Выйти из аккаунта</a>
        </div>
    </div>
    
    <script>
        document.querySelectorAll('.rating-stars').forEach(container => {
            const stars = container.querySelectorAll('.star');
            const ratingInput = document.getElementById('rating_' + container.dataset.application);
            
            stars.forEach(star => {
                star.addEventListener('click', function() {
                    const rating = this.dataset.rating;
                    ratingInput.value = rating;
                    
                    stars.forEach(s => {
                        if (s.dataset.rating <= rating) {
                            s.classList.add('active');
                        } else {
                            s.classList.remove('active');
                        }
                    });
                });
                
                star.addEventListener('mouseenter', function() {
                    const rating = this.dataset.rating;
                    stars.forEach(s => {
                        if (s.dataset.rating <= rating) {
                            s.style.color = '#ffc107';
                        } else {
                            s.style.color = '#dee2e6';
                        }
                    });
                });
                
                container.addEventListener('mouseleave', function() {
                    const currentRating = ratingInput.value;
                    stars.forEach(s => {
                        if (currentRating && s.dataset.rating <= currentRating) {
                            s.style.color = '#ffc107';
                        } else {
                            s.style.color = '#dee2e6';
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>