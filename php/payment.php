<?php
require_once 'config.php';
require_once 'stripe-config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول أولاً']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموحة']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

switch ($action) {
    case 'create_session':
        $plan_id = $input['plan_id'] ?? '';
        
        if (!isset($subscription_plans[$plan_id])) {
            echo json_encode(['success' => false, 'message' => 'خطة غير صحيحة']);
            exit;
        }
        
        $session = createStripeSession($plan_id, $_SESSION['user_id']);
        
        if ($session) {
            echo json_encode([
                'success' => true,
                'session_id' => $session['session_id'],
                'checkout_url' => $session['url']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'خطأ في إنشاء جلسة الدفع']);
        }
        break;
        
    case 'verify_payment':
        $session_id = $input['session_id'] ?? '';
        
        if (empty($session_id)) {
            echo json_encode(['success' => false, 'message' => 'معرف الجلسة مطلوب']);
            exit;
        }
        
        $payment = verifyPayment($session_id);
        
        if ($payment['status'] === 'completed') {
            try {
                // إنشاء اشتراك جديد
                $stmt = $pdo->prepare("INSERT INTO subscriptions (user_id, plan_name, price, start_date, end_date) VALUES (?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH))");
                $stmt->execute([$_SESSION['user_id'], 'الخطة المتقدمة', $payment['amount']]);
                
                $subscription_id = $pdo->lastInsertId();
                
                // تسجيل الدفعة
                $stmt = $pdo->prepare("INSERT INTO payments (user_id, subscription_id, amount, payment_method, stripe_payment_id, status) VALUES (?, ?, ?, 'stripe', ?, 'completed')");
                $stmt->execute([$_SESSION['user_id'], $subscription_id, $payment['amount'], $session_id]);
                
                echo json_encode(['success' => true, 'message' => 'تم تفعيل الاشتراك بنجاح']);
                
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'خطأ في تفعيل الاشتراك']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'فشل في الدفع']);
        }
        break;
        
    case 'get_plans':
        echo json_encode(['success' => true, 'plans' => $subscription_plans]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'إجراء غير صحيح']);
}
?>