<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
session_start();

$database = new Database();
$db = $database->getConnection();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$current_user_id = $input['user_id'] ?? $_GET['user_id'] ?? (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);

if (!$current_user_id) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit();
}

$action = $_GET['action'] ?? '';

switch($action) {
    case 'list':
        getFriends($db, $current_user_id);
        break;
    case 'add':
        addFriend($db, $current_user_id);
        break;
    case 'remove':
        removeFriend($db, $current_user_id);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getFriends($db, $user_id) {
    $stmt = $db->prepare("
        SELECT DISTINCT u.id, u.username, u.phone, u.avatar, u.is_online
        FROM friends f
        JOIN users u ON (u.id = f.friend_id OR u.id = f.user_id)
        WHERE (f.user_id = ? OR f.friend_id = ?) AND u.id != ? AND f.status = 'accepted'
    ");
    $stmt->execute([$user_id, $user_id, $user_id]);
    $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'friends' => $friends]);
}

function addFriend($db, $user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $phone = $input['phone'] ?? '';
    $friend_id = $input['friend_id'] ?? 0;
    
    // اگر شماره تلفن داده شده، کاربر را پیدا کن
    if ($phone && !$friend_id) {
        $stmt = $db->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found with this phone number']);
            return;
        }
        $friend_id = $user['id'];
    }
    
    if (!$friend_id) {
        echo json_encode(['success' => false, 'message' => 'Friend ID or phone number required']);
        return;
    }
    
    if ($friend_id == $user_id) {
        echo json_encode(['success' => false, 'message' => 'Cannot add yourself as friend']);
        return;
    }
    
    // بررسی وجود رابطه قبلی
    $stmt = $db->prepare("SELECT id FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
    $stmt->execute([$user_id, $friend_id, $friend_id, $user_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Friend already exists']);
        return;
    }
    
    $stmt = $db->prepare("INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'accepted')");
    if ($stmt->execute([$user_id, $friend_id])) {
        echo json_encode(['success' => true, 'message' => 'Friend added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function removeFriend($db, $user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $friend_id = $input['friend_id'] ?? 0;
    
    if (!$friend_id) {
        echo json_encode(['success' => false, 'message' => 'Friend ID required']);
        return;
    }
    
    $stmt = $db->prepare("DELETE FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
    if ($stmt->execute([$user_id, $friend_id, $friend_id, $user_id])) {
        echo json_encode(['success' => true, 'message' => 'Friend removed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}
?>