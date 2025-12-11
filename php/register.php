<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموحة']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$fullname = trim($input['fullname'] ?? '');
$username = trim($input['username'] ?? '');
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');
$password = $input['password'] ?? '';
$confirmPassword = $input['confirmPassword'] ?? '';

// التحقق من البيانات
if (empty($fullname) || empty($username) || empty($email) || empty($phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'جميع الحقول مطلوبة']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني غير صحيح']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل']);
    exit;
}

if ($password !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'كلمات المرور غير متطابقة']);
    exit;
}

try {
    // التحقق من وجود المستخدم
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني أو اسم المستخدم موجود بالفعل']);
        exit;
    }
    
    // إنشاء المستخدم الجديد
    $hashedPassword = hashPassword($password);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $email, $hashedPassword, $fullname, $phone]);
    
    echo json_encode(['success' => true, 'message' => 'تم إنشاء الحساب بنجاح']);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في إنشاء الحساب']);
}
?>