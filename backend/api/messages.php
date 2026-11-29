<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE, PUT');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
session_start();

$database = new Database();
$db = $database->getConnection();

// دریافت کاربر فعلی
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$current_user_id = $input['user_id'] ?? $_GET['user_id'] ?? (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);

if (!$current_user_id) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit();
}

$action = $_GET['action'] ?? '';

switch($action) {
    case 'send':
        sendMessage($db, $current_user_id);
        break;
    case 'get':
        getMessages($db, $current_user_id);
        break;
    case 'typingStatus':
        typingStatus($db, $current_user_id);
        break;
    case 'getTypingStatus':
        getTypingStatus($db, $current_user_id);
        break;
    case 'forward':
        forwardMessage($db, $current_user_id);
        break;
    case 'getUsers':
        getUsers($db, $current_user_id);
        break;
    case 'getFriends':
        getFriends($db, $current_user_id);
        break;
    case 'deleteMessage':
        deleteMessage($db, $current_user_id);
        break;
    case 'editMessage':
        editMessage($db, $current_user_id);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

function sendMessage($db, $sender_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $receiver_id = $input['receiver_id'] ?? 0;
    $message = $input['message'] ?? '';
    $file_path = $input['file_path'] ?? null;
    $file_type = $input['file_type'] ?? null;
    $reply_to = $input['reply_to'] ?? null;
    $self_destruct_seconds = $input['self_destruct_seconds'] ?? null;
    $self_destruct_at = null;
    
    if (!$receiver_id) {
        echo json_encode(['success' => false, 'message' => 'Receiver ID is required']);
        return;
    }
    
    if (empty($message) && empty($file_path)) {
        echo json_encode(['success' => false, 'message' => 'Message or file is required']);
        return;
    }
    
    if ($self_destruct_seconds && is_numeric($self_destruct_seconds) && $self_destruct_seconds > 0) {
        $self_destruct_at = date('Y-m-d H:i:s', time() + (int)$self_destruct_seconds);
    }

    $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, file_type, reply_to, is_read, self_destruct_at, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, ?, NOW())");
    
    if ($stmt->execute([$sender_id, $receiver_id, $message, $file_path, $file_type, $reply_to, $self_destruct_at])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Message sent successfully',
            'message_id' => $db->lastInsertId()
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . implode(' ', $stmt->errorInfo())]);
    }
}

function getMessages($db, $current_user_id) {
    $with_user = $_GET['with'] ?? 0;
    
    if (!$with_user) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        return;
    }

    expireSelfDestructMessages($db);

    // علامت گذاری پیام‌ها به عنوان خوانده شده
    $stmt = $db->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0");
    $stmt->execute([$current_user_id, $with_user]);

    // ثبت خوانده شدن پیام‌ها
    $stmt = $db->prepare("INSERT IGNORE INTO message_reads (message_id, user_id, read_at)
        SELECT m.id, ?, NOW()
        FROM messages m
        WHERE m.receiver_id = ? AND m.sender_id = ? AND m.is_read = 1");
    $stmt->execute([$current_user_id, $current_user_id, $with_user]);

    // دریافت پیام‌ها - حذف شرط is_deleted چون این ستون وجود ندارد
    $stmt = $db->prepare("
        SELECT m.*, u.username as sender_name,
               r.message AS reply_message, ru.username AS reply_sender_name, r.file_type AS reply_file_type, r.file_path AS reply_file_path, r.sender_id AS reply_sender_id
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        LEFT JOIN messages r ON r.id = m.reply_to
        LEFT JOIN users ru ON ru.id = r.sender_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$current_user_id, $with_user, $with_user, $current_user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'messages' => $messages]);
}

function typingStatus($db, $current_user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $chat_type = $input['chat_type'] ?? 'private';
    $chat_id = $input['chat_id'] ?? 0;
    $is_typing = isset($input['is_typing']) ? (int)$input['is_typing'] : 1;

    if (!$chat_id) {
        echo json_encode(['success' => false, 'message' => 'Chat ID is required']);
        return;
    }

    $stmt = $db->prepare("INSERT INTO typing_status (user_id, chat_type, chat_id, is_typing, updated_at) VALUES (?, ?, ?, ?, NOW()) 
                          ON DUPLICATE KEY UPDATE is_typing = ?, updated_at = NOW()");
    $stmt->execute([$current_user_id, $chat_type, $chat_id, $is_typing, $is_typing]);

    echo json_encode(['success' => true]);
}

function getTypingStatus($db, $current_user_id) {
    $chat_type = $_GET['chat_type'] ?? 'private';
    $chat_id = $_GET['chat_id'] ?? 0;

    if (!$chat_id) {
        echo json_encode(['success' => false, 'message' => 'Chat ID is required']);
        return;
    }

    $stmt = $db->prepare("SELECT ts.user_id, u.username FROM typing_status ts 
                          JOIN users u ON u.id = ts.user_id 
                          WHERE ts.chat_type = ? AND ts.chat_id = ? AND ts.user_id != ? 
                          AND ts.is_typing = 1 AND ts.updated_at >= DATE_SUB(NOW(), INTERVAL 5 SECOND)");
    $stmt->execute([$chat_type, $chat_id, $current_user_id]);
    $typingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'typing' => $typingUsers]);
}

function forwardMessage($db, $sender_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $message_id = $input['message_id'] ?? 0;
    $receiver_ids = $input['receiver_ids'] ?? [];

    if (!$message_id || !is_array($receiver_ids) || count($receiver_ids) === 0) {
        echo json_encode(['success' => false, 'message' => 'Message ID and receiver IDs are required']);
        return;
    }

    $stmt = $db->prepare("SELECT message, file_path, file_type, reply_to FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $stmt->execute([$message_id, $sender_id, $sender_id]);
    $msg = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$msg) {
        echo json_encode(['success' => false, 'message' => 'Message not found or access denied']);
        return;
    }

    $insert = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, file_type, reply_to, is_read, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
    $sentCount = 0;

    foreach ($receiver_ids as $receiver_id) {
        $receiver_id = (int)$receiver_id;
        if ($receiver_id === $sender_id || $receiver_id <= 0) {
            continue;
        }
        if ($insert->execute([$sender_id, $receiver_id, $msg['message'], $msg['file_path'], $msg['file_type'], $msg['reply_to']])) {
            $sentCount++;
        }
    }

    if ($sentCount > 0) {
        echo json_encode(['success' => true, 'message' => 'Message forwarded', 'forwarded' => $sentCount]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No messages were forwarded']);
    }
}

function expireSelfDestructMessages($db) {
    // اگر ستون self_destruct_at وجود ندارد، این تابع را غیرفعال کنید
    // $stmt = $db->prepare("UPDATE messages SET is_deleted = 1 WHERE self_destruct_at IS NOT NULL AND self_destruct_at <= NOW()");
    // $stmt->execute();
}

function getUsers($db, $current_user_id) {
    $stmt = $db->prepare("SELECT id, username, phone, avatar, is_online FROM users WHERE id != ?");
    $stmt->execute([$current_user_id]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'users' => $users]);
}

function getFriends($db, $current_user_id) {
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.phone, u.avatar, u.is_online
        FROM friends f
        JOIN users u ON (u.id = f.friend_id OR u.id = f.user_id)
        WHERE (f.user_id = ? OR f.friend_id = ?) AND u.id != ?
        AND f.status = 'accepted'
    ");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
    $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'friends' => $friends]);
}

function deleteMessage($db, $user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $message_id = $input['message_id'] ?? 0;
    
    if (!$message_id) {
        echo json_encode(['success' => false, 'message' => 'Message ID required']);
        return;
    }
    
    $stmt = $db->prepare("DELETE FROM messages WHERE id = ? AND sender_id = ?");
    if ($stmt->execute([$message_id, $user_id])) {
        echo json_encode(['success' => true, 'message' => 'Message deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed']);
    }
}

function editMessage($db, $user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $message_id = $input['message_id'] ?? 0;
    $new_message = $input['message'] ?? '';
    
    if (!$message_id) {
        echo json_encode(['success' => false, 'message' => 'Message ID required']);
        return;
    }
    
    if (empty($new_message)) {
        echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
        return;
    }
    
    $stmt = $db->prepare("UPDATE messages SET message = ?, is_edited = 1, edited_at = NOW() WHERE id = ? AND sender_id = ?");
    if ($stmt->execute([$new_message, $message_id, $user_id])) {
        echo json_encode(['success' => true, 'message' => 'Message edited successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Edit failed']);
    }
}
?>