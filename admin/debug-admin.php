<?php
echo "<h3>دیباگ اتصال دیتابیس</h3>";

// بررسی مسیرها
$possiblePaths = [
    __DIR__ . '/../../../config.php',
    __DIR__ . '/../../config.php', 
    __DIR__ . '/../config.php'
];

echo "<h4>بررسی مسیرها:</h4>";
foreach ($possiblePaths as $i => $path) {
    echo ($i+1) . ". $path - " . (file_exists($path) ? "✓ موجود" : "✗ موجود نیست") . "<br>";
}

// بارگذاری config
$configLoaded = false;
foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $configLoaded = true;
        echo "<br>✓ Config بارگذاری شد از: $path<br>";
        break;
    }
}

if (!$configLoaded) {
    die("❌ هیچ فایل config.php یافت نشد");
}

// بررسی متغیرهای موجود
echo "<h4>متغیرهای موجود:</h4>";
echo "- \$db: " . (isset($db) ? "✓ موجود (" . get_class($db) . ")" : "✗ موجود نیست") . "<br>";
echo "- DB_HOST: " . (defined('DB_HOST') ? "✓ " . DB_HOST : "✗ تعریف نشده") . "<br>";
echo "- DB_NAME: " . (defined('DB_NAME') ? "✓ " . DB_NAME : "✗ تعریف نشده") . "<br>";

// بررسی کلاس‌ها
echo "<h4>کلاس‌های موجود:</h4>";
echo "- Database: " . (class_exists('Database') ? "✓ موجود" : "✗ موجود نیست") . "<br>";
echo "- PDO: " . (class_exists('PDO') ? "✓ موجود" : "✗ موجود نیست") . "<br>";

// تلاش برای اتصال
echo "<h4>تلاش برای اتصال:</h4>";

$db = null;

// روش 1: از متغیر global
if (isset($GLOBALS['db'])) {
    $db = $GLOBALS['db'];
    echo "✓ دیتابیس از \$GLOBALS['db'] گرفته شد<br>";
}

// روش 2: از کلاس Database
elseif (class_exists('Database')) {
    try {
        $db = Database::getInstance()->getConnection();
        echo "✓ دیتابیس از کلاس Database گرفته شد<br>";
    } catch (Exception $e) {
        echo "❌ خطا در کلاس Database: " . $e->getMessage() . "<br>";
    }
}

// روش 3: اتصال مستقیم PDO
elseif (defined('DB_HOST') && defined('DB_NAME')) {
    try {
        $db = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            defined('DB_USER') ? DB_USER : 'root',
            defined('DB_PASS') ? DB_PASS : ''
        );
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "✓ اتصال مستقیم PDO موفق<br>";
    } catch (PDOException $e) {
        echo "❌ خطا در اتصال PDO: " . $e->getMessage() . "<br>";
    }
}

if ($db) {
    echo "<h4>✓ اتصال دیتابیس برقرار شد!</h4>";
    
    // تست جدول
    try {
        $stmt = $db->prepare("SHOW TABLES LIKE 'simple_users'");
        $stmt->execute();
        $tableExists = $stmt->fetch();
        
        if ($tableExists) {
            echo "✓ جدول simple_users موجود است<br>";
            
            // تعداد کاربران
            $stmt = $db->prepare("SELECT COUNT(*) FROM simple_users");
            $stmt->execute();
            $count = $stmt->fetchColumn();
            echo "✓ تعداد کاربران: $count<br>";
            
            if ($count > 0) {
                echo "<br><h4>نمونه کاربران:</h4>";
                $stmt = $db->prepare("SELECT * FROM simple_users LIMIT 5");
                $stmt->execute();
                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo "<table border='1' cellpadding='5'>";
                echo "<tr><th>ID</th><th>نام</th><th>ایمیل</th><th>وضعیت</th></tr>";
                foreach ($users as $user) {
                    echo "<tr>";
                    echo "<td>{$user['id']}</td>";
                    echo "<td>" . htmlspecialchars($user['name']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                    echo "<td>{$user['status']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
            
        } else {
            echo "❌ جدول simple_users موجود نیست<br>";
            echo "<em>ابتدا از API register استفاده کنید تا جدول ایجاد شود</em><br>";
        }
        
    } catch (Exception $e) {
        echo "❌ خطا در تست جدول: " . $e->getMessage() . "<br>";
    }
    
} else {
    echo "<h4>❌ اتصال دیتابیس برقرار نشد</h4>";
    echo "<p>لطفاً تنظیمات دیتابیس در config.php را بررسی کنید</p>";
}

echo "<br><hr><p><a href='?'>رفرش</a></p>";
?>