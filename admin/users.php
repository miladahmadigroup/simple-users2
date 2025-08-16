<?php
require_once __DIR__ . '/../../../config.php';

$pageTitle = 'کاربران ساده';

// اتصال به دیتابیس
try {
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        defined('DB_USER') ? DB_USER : 'root',
        defined('DB_PASS') ? DB_PASS : ''
    );
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('خطا در اتصال دیتابیس: ' . $e->getMessage());
}

// ایجاد جدول در صورت عدم وجود
try {
    $db->exec("
        CREATE TABLE IF NOT EXISTS `simple_users` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(255) NOT NULL,
            `email` varchar(255) NOT NULL UNIQUE,
            `password` varchar(255) NOT NULL,
            `status` enum('active','inactive') DEFAULT 'active',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Exception $e) {
    $createTableError = 'خطا در ایجاد جدول: ' . $e->getMessage();
}

// دریافت کاربران - تصحیح شده
try {
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    // ابتدا تعداد کل کاربران
    $stmt = $db->prepare("SELECT COUNT(*) FROM simple_users");
    $stmt->execute();
    $totalUsers = $stmt->fetchColumn();
    
    // سپس دریافت کاربران با bindValue برای LIMIT و OFFSET
    $stmt = $db->prepare("SELECT * FROM simple_users ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalPages = ceil($totalUsers / $limit);
    
} catch (Exception $e) {
    $users = [];
    $totalUsers = 0;
    $totalPages = 0;
    $error = 'خطا: ' . $e->getMessage();
}

// حذف کاربر
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $db->prepare("DELETE FROM simple_users WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = 'کاربر حذف شد';
        header('Location: users.php');
        exit;
    } catch (Exception $e) {
        $error = 'خطا در حذف: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <style>
        body { 
            font-family: Tahoma, Arial, sans-serif; 
            margin: 20px; 
            background: #f8f9fa;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
        }
        table { 
            border-collapse: collapse; 
            width: 100%; 
            margin-top: 20px;
        }
        th, td { 
            border: 1px solid #dee2e6; 
            padding: 12px; 
            text-align: right; 
        }
        th { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e3f2fd;
        }
        .error { 
            color: #dc3545; 
            padding: 15px; 
            border: 1px solid #dc3545; 
            background: #f8d7da; 
            border-radius: 6px;
            margin: 20px 0;
        }
        .success {
            color: #155724;
            padding: 15px;
            border: 1px solid #c3e6cb;
            background: #d4edda;
            border-radius: 6px;
            margin: 20px 0;
        }
        .info {
            color: #0c5460;
            padding: 15px;
            border: 1px solid #bee5eb;
            background: #d1ecf1;
            border-radius: 6px;
            margin: 20px 0;
        }
        .pagination { 
            margin-top: 30px; 
            text-align: center;
        }
        .pagination a { 
            margin: 0 5px; 
            padding: 10px 15px; 
            text-decoration: none; 
            border: 2px solid #007bff;
            color: #007bff;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .pagination a:hover {
            background: #007bff;
            color: white;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
            transition: background 0.3s;
        }
        .btn-delete:hover {
            background: #c82333;
            color: white;
        }
        .status-active { 
            color: #28a745; 
            font-weight: bold; 
            background: #d4edda;
            padding: 4px 8px;
            border-radius: 12px;
        }
        .status-inactive { 
            color: #6c757d;
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 12px;
        }
        .stats {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }
        .stats h3 {
            margin: 0 0 10px 0;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        .test-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .test-form input, .test-form button {
            padding: 8px 12px;
            margin: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .test-form button {
            background: #28a745;
            color: white;
            border: none;
            cursor: pointer;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-users"></i> <?php echo $pageTitle; ?></h1>
        
        <div class="stats">
            <h3><i class="fas fa-chart-bar"></i> آمار کاربران</h3>
            <p><strong>تعداد کل:</strong> <?php echo number_format($totalUsers); ?> کاربر</p>
            <?php if ($totalPages > 1): ?>
                <p>صفحه <?php echo $page; ?> از <?php echo $totalPages; ?></p>
            <?php endif; ?>
        </div>
        
        <?php if (isset($createTableError)): ?>
            <div class="error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($createTableError); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($totalUsers == 0): ?>
            <div class="empty-state">
                <i class="fas fa-user-plus"></i>
                <h3>هیچ کاربری یافت نشد</h3>
                <p>برای تست می‌توانید از فرم زیر استفاده کنید:</p>
                
                <div class="test-form">
                    <h4><i class="fas fa-flask"></i> فرم تست ثبت‌نام</h4>
                    <form method="post" action="">
                        <input type="text" name="test_name" placeholder="نام" required>
                        <input type="email" name="test_email" placeholder="ایمیل" required>
                        <input type="password" name="test_password" placeholder="رمز عبور" required>
                        <button type="submit" name="test_register">
                            <i class="fas fa-user-plus"></i> ثبت‌نام تست
                        </button>
                    </form>
                </div>
                
                <?php
                if (isset($_POST['test_register'])) {
                    try {
                        $hashedPassword = password_hash($_POST['test_password'], PASSWORD_DEFAULT);
                        $stmt = $db->prepare("INSERT INTO simple_users (name, email, password) VALUES (?, ?, ?)");
                        $result = $stmt->execute([$_POST['test_name'], $_POST['test_email'], $hashedPassword]);
                        
                        if ($result) {
                            echo '<div class="success"><i class="fas fa-check"></i> کاربر تست ایجاد شد! <a href="users.php">رفرش</a></div>';
                        }
                    } catch (Exception $e) {
                        echo '<div class="error"><i class="fas fa-times"></i> خطا: ' . $e->getMessage() . '</div>';
                    }
                }
                ?>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-hashtag"></i> ID</th>
                        <th><i class="fas fa-user"></i> نام</th>
                        <th><i class="fas fa-envelope"></i> ایمیل</th>
                        <th><i class="fas fa-toggle-on"></i> وضعیت</th>
                        <th><i class="fas fa-calendar"></i> تاریخ عضویت</th>
                        <th><i class="fas fa-cogs"></i> عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><strong><?php echo $user['id']; ?></strong></td>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="status-<?php echo $user['status']; ?>">
                                <?php echo $user['status'] === 'active' ? 'فعال' : 'غیرفعال'; ?>
                            </span>
                        </td>
                        <td><?php echo date('Y/m/d H:i', strtotime($user['created_at'])); ?></td>
                        <td>
                            <a href="?delete=<?php echo $user['id']; ?>" 
                               class="btn-delete" 
                               onclick="return confirm('مطمئن هستید؟')">
                                <i class="fas fa-trash"></i> حذف
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">
                        <i class="fas fa-chevron-right"></i> قبلی
                    </a>
                <?php endif; ?>
                
                <span style="margin: 0 15px; color: #666;">
                    صفحه <?php echo $page; ?> از <?php echo $totalPages; ?>
                </span>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">
                        بعدی <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <div style="margin-top: 40px; text-align: center; border-top: 2px solid #eee; padding-top: 20px;">
            <p style="color: #666;">
                <i class="fas fa-info-circle"></i>
                برای تست API می‌توانید از Postman یا فرم‌های ثبت‌نام/ورود استفاده کنید
            </p>
        </div>
    </div>
</body>
</html>