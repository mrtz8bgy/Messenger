<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../backend/config/database.php';
session_start();

// بررسی احراز هویت ادمین
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please login first']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? '';

switch($action) {
    case 'list':
        getUsers($db);
        break;
    case 'stats':
        getUserStats($db);
        break;
    case 'toggleStatus':
        toggleUserStatus($db);
        break;
    case 'delete':
        deleteUser($db);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

function getUsers($db) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $offset = ($page - 1) * $limit;
    
    try {
        // لیست ستون‌های موجود در جدول (بدون email)
        $sql = "SELECT id, username, phone, avatar, bio, is_online, is_active, role, created_at, last_seen 
                FROM users WHERE 1=1";
        $params = [];
        
        // اضافه کردن شرط جستجو
        if (!empty($search)) {
            $sql .= " AND (username LIKE ? OR phone LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        // اضافه کردن ORDER BY و LIMIT
        $sql .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // کوئری برای تعداد کل
        $countSql = "SELECT COUNT(*) as total FROM users WHERE 1=1";
        $countParams = [];
        
        if (!empty($search)) {
            $countSql .= " AND (username LIKE ? OR phone LIKE ?)";
            $countParams[] = "%$search%";
            $countParams[] = "%$search%";
        }
        
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($countParams);
        $total = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
        
        echo json_encode([
            'success' => true,
            'users' => $users,
            'total' => (int)$total,
            'page' => $page,
            'limit' => $limit
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

function getUserStats($db) {
    try {
        // تعداد کل کاربران
        $stmt = $db->query("SELECT COUNT(*) as total FROM users");
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // کاربران آنلاین
        $stmt = $db->query("SELECT COUNT(*) as online FROM users WHERE is_online = 1");
        $online = $stmt->fetch(PDO::FETCH_ASSOC)['online'];
        
        // کاربران جدید امروز
        $stmt = $db->query("SELECT COUNT(*) as today FROM users WHERE DATE(created_at) = CURDATE()");
        $today = $stmt->fetch(PDO::FETCH_ASSOC)['today'];
        
        // کاربران فعال
        $stmt = $db->query("SELECT COUNT(*) as active FROM users WHERE is_active = 1");
        $active = $stmt->fetch(PDO::FETCH_ASSOC)['active'];
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total' => (int)$total,
                'online' => (int)$online,
                'today' => (int)$today,
                'active' => (int)$active
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

function toggleUserStatus($db) {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    $id = isset($data['id']) ? (int)$data['id'] : 0;
    $is_active = isset($data['is_active']) ? (int)$data['is_active'] : 1;
    
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    try {
        $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        
        if ($stmt->execute([$is_active, $id])) {
            echo json_encode(['success' => true, 'message' => 'وضعیت کاربر تغییر کرد']);
        } else {
            echo json_encode(['success' => false, 'message' => 'خطا در تغییر وضعیت']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function deleteUser($db) {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    $id = isset($data['id']) ? (int)$data['id'] : 0;
    
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    try {
        $db->beginTransaction();
        
        // حذف پیام‌های ارسالی کاربر
        $stmt = $db->prepare("DELETE FROM messages WHERE sender_id = ?");
        $stmt->execute([$id]);
        
        // حذف پیام‌های دریافتی کاربر
        $stmt = $db->prepare("DELETE FROM messages WHERE receiver_id = ?");
        $stmt->execute([$id]);
        
        // حذف پیام‌های گروهی کاربر
        $stmt = $db->prepare("DELETE FROM group_messages WHERE sender_id = ?");
        $stmt->execute([$id]);
        
        // حذف عضویت‌های کاربر در گروه‌ها
        $stmt = $db->prepare("DELETE FROM group_members WHERE user_id = ?");
        $stmt->execute([$id]);
        
        // حذف دوستی‌ها
        $stmt = $db->prepare("DELETE FROM friends WHERE user_id = ? OR friend_id = ?");
        $stmt->execute([$id, $id]);
        
        // حذف کاربر
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        $db->commit();
        echo json_encode(['success' => true, 'message' => 'کاربر با موفقیت حذف شد']);
        
    } catch (PDOException $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'خطا در حذف کاربر: ' . $e->getMessage()]);
    }
}
?>