<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموحة']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

// التحقق من البيانات
if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني وكلمة المرور مطلوبان']);
    exit;
}

try {
    // البحث عن المستخدم
    $stmt = $pdo->prepare("SELECT id, username, email, password, full_name, role, status FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة']);
        exit;
    }
    
    if ($user['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'الحساب غير نشط']);
        exit;
    }
    
    // التحقق من كلمة المرور
    if (!verifyPassword($password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة']);
        exit;
    }
    
    // إنشاء الجلسة
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    
    $redirectUrl = ($user['role'] === 'admin') ? 'admin-dashboard.html' : 'dashboard.html';
    
    echo json_encode([
        'success' => true, 
        'message' => 'تم تسجيل الدخول بنجاح',
        'redirect' => $redirectUrl,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role']
        ]
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في تسجيل الدخول']);
}
?>