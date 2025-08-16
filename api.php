<?php
/**
 * API ساده کاربران
 */

$action = $GLOBALS['plugin_action'] ?? '';
$data = $GLOBALS['plugin_data'] ?? [];

switch ($action) {
    
    case 'register':
        if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
            jsonResponse(['success' => false, 'message' => 'اطلاعات ناقص است'], 400);
        }
        
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['success' => false, 'message' => 'ایمیل نامعتبر است'], 400);
        }
        
        global $db;
        
        // بررسی تکراری نبودن ایمیل
        $stmt = $db->prepare("SELECT id FROM simple_users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'این ایمیل قبلاً ثبت شده'], 409);
        }
        
        // ثبت کاربر
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO simple_users (name, email, password) VALUES (?, ?, ?)");
        $result = $stmt->execute([$data['name'], $data['email'], $hashedPassword]);
        
        if ($result) {
            jsonResponse(['success' => true, 'message' => 'ثبت‌نام موفق', 'user_id' => $db->lastInsertId()]);
        } else {
            jsonResponse(['success' => false, 'message' => 'خطا در ثبت‌نام'], 500);
        }
        break;
        
    case 'login':
        if (empty($data['email']) || empty($data['password'])) {
            jsonResponse(['success' => false, 'message' => 'ایمیل و رمز الزامی است'], 400);
        }
        
        global $db;
        $stmt = $db->prepare("SELECT * FROM simple_users WHERE email = ? AND status = 'active'");
        $stmt->execute([$data['email']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($data['password'], $user['password'])) {
            jsonResponse(['success' => false, 'message' => 'ایمیل یا رمز اشتباه است'], 401);
        }
        
        // تولید token ساده
        $token = base64_encode(json_encode(['user_id' => $user['id'], 'email' => $user['email'], 'time' => time()]));
        
        jsonResponse([
            'success' => true, 
            'message' => 'ورود موفق',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email']
            ]
        ]);
        break;
        
    case 'profile':
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            jsonResponse(['success' => false, 'message' => 'نیاز به احراز هویت'], 401);
        }
        
        $token = substr($authHeader, 7);
        $tokenData = json_decode(base64_decode($token), true);
        
        if (!$tokenData || !isset($tokenData['user_id'])) {
            jsonResponse(['success' => false, 'message' => 'توکن نامعتبر'], 401);
        }
        
        global $db;
        $stmt = $db->prepare("SELECT id, name, email, status, created_at FROM simple_users WHERE id = ?");
        $stmt->execute([$tokenData['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'کاربر یافت نشد'], 404);
        }
        
        jsonResponse(['success' => true, 'user' => $user]);
        break;
        
    case 'users':
        // فقط برای ادمین
        $auth = new Auth();
        try {
            $auth->requireAdminLogin();
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'دسترسی مجاز نیست'], 403);
        }
        
        global $db;
        $page = max(1, intval($data['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM simple_users");
        $stmt->execute();
        $total = $stmt->fetchColumn();
        
        // تصحیح شده - استفاده از bindValue برای LIMIT و OFFSET
        $stmt = $db->prepare("SELECT id, name, email, status, created_at FROM simple_users ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        jsonResponse([
            'success' => true,
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'total_pages' => ceil($total / $limit)
        ]);
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'عملیات نامعتبر'], 400);
}