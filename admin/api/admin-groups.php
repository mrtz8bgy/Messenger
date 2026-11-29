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
        getGroups($db);
        break;
    case 'stats':
        getGroupStats($db);
        break;
    case 'delete':
        deleteGroup($db);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

function getGroups($db) {
    $sql = "SELECT g.*, 
            u.username as owner_name,
            COUNT(DISTINCT gm.user_id) as member_count
            FROM groups g
            LEFT JOIN users u ON u.id = g.owner_id
            LEFT JOIN group_members gm ON gm.group_id = g.id
            GROUP BY g.id
            ORDER BY g.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'groups' => $groups
    ]);
}

function getGroupStats($db) {
    // تعداد کل گروه‌ها
    $stmt = $db->query("SELECT COUNT(*) as total FROM groups");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // تعداد کل کانال‌ها
    $stmt = $db->query("SELECT COUNT(*) as channels FROM groups WHERE type = 'channel'");
    $channels = $stmt->fetch(PDO::FETCH_ASSOC)['channels'];
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total' => (int)$total,
            'channels' => (int)$channels
        ]
    ]);
}

function deleteGroup($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    try {
        $db->beginTransaction();
        
        // حذف پیام‌های گروه
        $stmt = $db->prepare("DELETE FROM group_messages WHERE group_id = ?");
        $stmt->execute([$id]);
        
        // حذف اعضای گروه
        $stmt = $db->prepare("DELETE FROM group_members WHERE group_id = ?");
        $stmt->execute([$id]);
        
        // حذف گروه
        $stmt = $db->prepare("DELETE FROM groups WHERE id = ?");
        $stmt->execute([$id]);
        
        $db->commit();
        echo json_encode(['success' => true, 'message' => 'گروه با موفقیت حذف شد']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'خطا در حذف گروه: ' . $e->getMessage()]);
    }
}
?>