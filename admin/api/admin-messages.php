<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../backend/config/database.php';
session_start();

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
        getMessages($db);
        break;
    case 'stats':
        getMessageStats($db);
        break;
    case 'delete':
        deleteMessage($db);
        break;
    case 'deleteMultiple':
        deleteMultipleMessages($db);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

function getMessages($db) {
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);
    $search = $_GET['search'] ?? '';
    $offset = ($page - 1) * $limit;
    
    $sql = "SELECT m.*, 
            u1.username as sender_name, 
            u2.username as receiver_name
            FROM messages m
            LEFT JOIN users u1 ON u1.id = m.sender_id
            LEFT JOIN users u2 ON u2.id = m.receiver_id
            WHERE 1=1";
    $params = [];
    
    if ($search) {
        $sql .= " AND (m.message LIKE ? OR u1.username LIKE ? OR u2.username LIKE ?)";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    
    $sql .= " ORDER BY m.created_at DESC LIMIT $limit OFFSET $offset";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تعداد کل
    $countSql = "SELECT COUNT(*) as total FROM messages m";
    $countParams = [];
    if ($search) {
        $countSql = "SELECT COUNT(*) as total FROM messages m 
                     LEFT JOIN users u1 ON u1.id = m.sender_id 
                     LEFT JOIN users u2 ON u2.id = m.receiver_id
                     WHERE m.message LIKE ? OR u1.username LIKE ? OR u2.username LIKE ?";
        $countParams = ["%$search%", "%$search%", "%$search%"];
    }
    $stmt = $db->prepare($countSql);
    $stmt->execute($countParams);
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'total' => (int)$total,
        'page' => $page,
        'limit' => $limit
    ]);
}

function getMessageStats($db) {
    // تعداد کل پیام‌ها
    $stmt = $db->query("SELECT COUNT(*) as total FROM messages");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // پیام‌های امروز
    $stmt = $db->query("SELECT COUNT(*) as today FROM messages WHERE DATE(created_at) = CURDATE()");
    $today = $stmt->fetch(PDO::FETCH_ASSOC)['today'];
    
    // پیام‌های خوانده نشده
    $stmt = $db->query("SELECT COUNT(*) as unread FROM messages WHERE is_read = 0");
    $unread = $stmt->fetch(PDO::FETCH_ASSOC)['unread'];
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total' => (int)$total,
            'today' => (int)$today,
            'unread' => (int)$unread
        ]
    ]);
}

function deleteMessage($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    $stmt = $db->prepare("DELETE FROM messages WHERE id = ?");
    
    if ($stmt->execute([$id])) {
        echo json_encode(['success' => true, 'message' => 'پیام با موفقیت حذف شد']);
    } else {
        echo json_encode(['success' => false, 'message' => 'خطا در حذف پیام']);
    }
}

function deleteMultipleMessages($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $ids = $data['ids'] ?? [];
    
    if (empty($ids)) {
        echo json_encode(['success' => false, 'message' => 'هیچ پیامی انتخاب نشده است']);
        return;
    }
    
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("DELETE FROM messages WHERE id IN ($placeholders)");
    
    if ($stmt->execute($ids)) {
        echo json_encode(['success' => true, 'message' => count($ids) . ' پیام با موفقیت حذف شد']);
    } else {
        echo json_encode(['success' => false, 'message' => 'خطا در حذف پیام‌ها']);
    }
}
?>