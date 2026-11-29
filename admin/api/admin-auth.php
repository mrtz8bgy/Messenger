<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../backend/config/database.php';

session_start();

$database = new Database();
$db = $database->getConnection();
$action = $_GET['action'] ?? '';

switch($action) {
    case 'login':
        adminLogin($db);
        break;
    case 'logout':
        adminLogout($db);
        break;
    case 'check':
        checkAdmin($db);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

function adminLogin($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Username and password are required']);
        return;
    }
    
    // جستجو در جدول admins
    $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin && password_verify($password, $admin['password'])) {
        // به‌روزرسانی آخرین ورود
        try {
            $stmt = $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$admin['id']]);
        } catch (Exception $e) {
            // ستون last_login ممکن است وجود نداشته باشد
        }
        
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_role'] = $admin['role'];
        
        echo json_encode([
            'success' => true,
            'message' => 'ورود موفقیت آمیز',
            'admin' => [
                'id' => $admin['id'],
                'username' => $admin['username'],
                'full_name' => $admin['full_name'] ?? $admin['username'],
                'role' => $admin['role']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است']);
    }
}

function adminLogout($db) {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'خروج با موفقیت انجام شد']);
}

function checkAdmin($db) {
    if (isset($_SESSION['admin_id'])) {
        echo json_encode([
            'success' => true,
            'admin' => [
                'id' => $_SESSION['admin_id'],
                'username' => $_SESSION['admin_username'],
                'role' => $_SESSION['admin_role']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
    }
}
?>