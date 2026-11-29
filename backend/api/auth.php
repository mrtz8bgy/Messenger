<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();
$action = $_GET['action'] ?? '';

switch($action) {
    case 'register':
        register($db);
        break;
    case 'login':
        login($db);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function register($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $phone = $data['phone'] ?? '';
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    // Validation
    if(!preg_match('/^09[0-9]{9}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'شماره تلفن نامعتبر است']);
        return;
    }
    
    if(strlen($username) < 3) {
        echo json_encode(['success' => false, 'message' => 'نام کاربری باید حداقل 3 کاراکتر باشد']);
        return;
    }
    
    if(strlen($password) < 4) {
        echo json_encode(['success' => false, 'message' => 'رمز عبور باید حداقل 4 کاراکتر باشد']);
        return;
    }
    
    // Check if user exists
    $stmt = $db->prepare("SELECT id FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    if($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'این شماره تلفن قبلاً ثبت نام کرده است']);
        return;
    }
    
    // Create user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (phone, username, password) VALUES (?, ?, ?)");
    
    if($stmt->execute([$phone, $username, $hashed_password])) {
        $user_id = $db->lastInsertId();
        $token = bin2hex(random_bytes(32));
        
        echo json_encode([
            'success' => true,
            'message' => 'ثبت نام با موفقیت انجام شد',
            'user' => [
                'id' => $user_id,
                'phone' => $phone,
                'username' => $username,
                'avatar' => 'default-avatar.png'
            ],
            'token' => $token
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'خطا در ثبت نام']);
    }
}

function login($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $phone = $data['phone'] ?? '';
    $password = $data['password'] ?? '';
    
    $stmt = $db->prepare("SELECT * FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();
    
    if($user && password_verify($password, $user['password'])) {
        // Update online status
        $stmt = $db->prepare("UPDATE users SET is_online = TRUE, last_seen = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        $token = bin2hex(random_bytes(32));
        
        echo json_encode([
            'success' => true,
            'message' => 'ورود موفقیت آمیز',
            'user' => [
                'id' => $user['id'],
                'phone' => $user['phone'],
                'username' => $user['username'],
                'avatar' => $user['avatar'] ?? 'default-avatar.png',
                'bio' => $user['bio'] ?? ''
            ],
            'token' => $token
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'شماره تلفن یا رمز عبور اشتباه است']);
    }
}
?>