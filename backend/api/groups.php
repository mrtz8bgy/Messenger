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
$current_user_id = $input['user_id'] ?? $_GET['user_id'] ?? $_GET['current_user_id'] ?? (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1);

$action = $_GET['action'] ?? '';

error_log("Groups API - Action: $action, User ID: $current_user_id");

switch($action) {
    // توابع پیام گروه
    case 'send':
        sendGroupMessage($db, $current_user_id);
        break;
    case 'getMessages':
        getGroupMessages($db, $current_user_id);
        break;
    case 'deleteMessage':
        deleteGroupMessage($db, $current_user_id);
        break;
    case 'editMessage':
        editGroupMessage($db, $current_user_id);
        break;
    
    // توابع مدیریت گروه
    case 'list':
        listGroups($db, $current_user_id);
        break;
    case 'create':
        createGroup($db, $current_user_id);
        break;
    case 'getGroupInfo':
        getGroupInfo($db, $current_user_id);
        break;
    case 'update':
        updateGroup($db, $current_user_id);
        break;
    case 'delete':
        deleteGroup($db, $current_user_id);
        break;
    
    // توابع مدیریت اعضا
    case 'addMember':
        addGroupMember($db, $current_user_id);
        break;
    case 'removeMember':
        removeGroupMember($db, $current_user_id);
        break;
    case 'getMembers':
        getGroupMembers($db, $current_user_id);
        break;
    case 'searchUsers':
        searchUsersToAdd($db, $current_user_id);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

// ========== توابع پیام گروه ==========

function sendGroupMessage($db, $sender_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $group_id = $input['group_id'] ?? 0;
    $message = $input['message'] ?? '';
    
    error_log("Send Group Message - Group: $group_id, Sender: $sender_id, Message: $message");
    
    if (!$group_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID is required']);
        return;
    }
    
    if (empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Message is required']);
        return;
    }
    
    // بررسی عضویت کاربر در گروه
    $stmt = $db->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $sender_id]);
    $isMember = $stmt->fetch();
    
    if (!$isMember) {
        echo json_encode(['success' => false, 'message' => 'You are not a member of this group']);
        return;
    }
    
    $stmt = $db->prepare("INSERT INTO group_messages (group_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())");
    
    if ($stmt->execute([$group_id, $sender_id, $message])) {
        echo json_encode(['success' => true, 'message_id' => $db->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function getGroupMessages($db, $current_user_id) {
    $group_id = $_GET['group_id'] ?? 0;
    
    if (!$group_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID required']);
        return;
    }
    
    $stmt = $db->prepare("
        SELECT gm.*, u.username as sender_name
        FROM group_messages gm
        JOIN users u ON u.id = gm.sender_id
        WHERE gm.group_id = ? AND gm.is_deleted = 0
        ORDER BY gm.created_at ASC
    ");
    $stmt->execute([$group_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'messages' => $messages]);
}

function deleteGroupMessage($db, $user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $message_id = $input['message_id'] ?? 0;
    
    if (!$message_id) {
        echo json_encode(['success' => false, 'message' => 'Message ID required']);
        return;
    }
    
    // بررسی مالکیت پیام
    $stmt = $db->prepare("
        SELECT gm.*, g.owner_id 
        FROM group_messages gm
        JOIN groups g ON g.id = gm.group_id
        WHERE gm.id = ?
    ");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$message) {
        echo json_encode(['success' => false, 'message' => 'Message not found']);
        return;
    }
    
    // اجازه حذف: فرستنده پیام یا مالک گروه
    if ($message['sender_id'] == $user_id || $message['owner_id'] == $user_id) {
        $stmt = $db->prepare("UPDATE group_messages SET is_deleted = 1 WHERE id = ?");
        if ($stmt->execute([$message_id])) {
            echo json_encode(['success' => true, 'message' => 'Message deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Delete failed']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to delete this message']);
    }
}

function editGroupMessage($db, $user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $message_id = $input['message_id'] ?? 0;
    $new_message = $input['message'] ?? '';
    $group_id = $input['group_id'] ?? $input['chat_id'] ?? 0;
    
    error_log("Edit Group Message - Message ID: $message_id, User ID: $user_id, Group ID: $group_id, New Message: $new_message");
    
    if (!$message_id) {
        echo json_encode(['success' => false, 'message' => 'Message ID required']);
        return;
    }
    
    if (empty($new_message)) {
        echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
        return;
    }
    
    // روش ساده: فقط بررسی sender_id
    $stmt = $db->prepare("SELECT sender_id FROM group_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$message) {
        echo json_encode(['success' => false, 'message' => 'Message not found']);
        return;
    }
    
    error_log("Message Sender ID: " . $message['sender_id'] . ", Request User ID: " . $user_id);
    
    // بررسی اینکه کاربر فرستنده پیام است
    if ($message['sender_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'You can only edit your own messages']);
        return;
    }
    
    // بروزرسانی پیام
    $stmt = $db->prepare("UPDATE group_messages SET message = ?, is_edited = 1, edited_at = NOW() WHERE id = ?");
    if ($stmt->execute([$new_message, $message_id])) {
        echo json_encode(['success' => true, 'message' => 'Message edited successfully']);
    } else {
        error_log("Edit failed: " . implode(' ', $stmt->errorInfo()));
        echo json_encode(['success' => false, 'message' => 'Edit failed']);
    }
}

// ========== توابع مدیریت گروه ==========

function listGroups($db, $user_id) {
    $stmt = $db->prepare("
        SELECT g.*, COUNT(DISTINCT gm.user_id) as member_count
        FROM groups g
        LEFT JOIN group_members gm ON gm.group_id = g.id
        WHERE gm.user_id = ?
        GROUP BY g.id
        ORDER BY g.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'groups' => $groups]);
}

function createGroup($db, $owner_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $name = $input['name'] ?? '';
    $description = $input['description'] ?? '';
    $type = $input['type'] ?? 'group';
    $members = $input['members'] ?? [];
    
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Group name is required']);
        return;
    }
    
    try {
        $db->beginTransaction();
        
        // ایجاد گروه
        $stmt = $db->prepare("INSERT INTO groups (name, description, owner_id, type, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $description, $owner_id, $type]);
        $group_id = $db->lastInsertId();
        
        // اضافه کردن مالک گروه
        $stmt = $db->prepare("INSERT INTO group_members (group_id, user_id, joined_at) VALUES (?, ?, NOW())");
        $stmt->execute([$group_id, $owner_id]);
        
        // اضافه کردن اعضای انتخاب شده
        if (!empty($members) && is_array($members)) {
            $stmt = $db->prepare("INSERT INTO group_members (group_id, user_id, joined_at) VALUES (?, ?, NOW())");
            foreach ($members as $member_id) {
                $checkStmt = $db->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
                $checkStmt->execute([$group_id, $member_id]);
                if (!$checkStmt->fetch()) {
                    $stmt->execute([$group_id, $member_id]);
                }
            }
        }
        
        $db->commit();
        echo json_encode(['success' => true, 'group_id' => $group_id, 'message' => 'Group created successfully']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateGroup($db, $current_user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $group_id = $input['group_id'] ?? 0;
    $name = $input['name'] ?? '';
    $description = $input['description'] ?? '';
    
    if (!$group_id || !$name) {
        echo json_encode(['success' => false, 'message' => 'Group ID and name are required']);
        return;
    }
    
    // بررسی مالک بودن
    $stmt = $db->prepare("SELECT owner_id FROM groups WHERE id = ?");
    $stmt->execute([$group_id]);
    $group = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$group || $group['owner_id'] != $current_user_id) {
        echo json_encode(['success' => false, 'message' => 'Only group owner can update group']);
        return;
    }
    
    $stmt = $db->prepare("UPDATE groups SET name = ?, description = ?, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$name, $description, $group_id])) {
        echo json_encode(['success' => true, 'message' => 'Group updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function deleteGroup($db, $current_user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $group_id = $input['group_id'] ?? 0;
    
    if (!$group_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID is required']);
        return;
    }
    
    // بررسی مالک بودن
    $stmt = $db->prepare("SELECT owner_id FROM groups WHERE id = ?");
    $stmt->execute([$group_id]);
    $group = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$group || $group['owner_id'] != $current_user_id) {
        echo json_encode(['success' => false, 'message' => 'Only group owner can delete group']);
        return;
    }
    
    try {
        $db->beginTransaction();
        
        // حذف پیام‌های گروه
        $stmt = $db->prepare("DELETE FROM group_messages WHERE group_id = ?");
        $stmt->execute([$group_id]);
        
        // حذف اعضای گروه
        $stmt = $db->prepare("DELETE FROM group_members WHERE group_id = ?");
        $stmt->execute([$group_id]);
        
        // حذف گروه
        $stmt = $db->prepare("DELETE FROM groups WHERE id = ?");
        $stmt->execute([$group_id]);
        
        $db->commit();
        echo json_encode(['success' => true, 'message' => 'Group deleted successfully']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getGroupInfo($db, $current_user_id) {
    $group_id = $_GET['group_id'] ?? 0;
    
    if (!$group_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID required']);
        return;
    }
    
    // اطلاعات گروه
    $stmt = $db->prepare("SELECT * FROM groups WHERE id = ?");
    $stmt->execute([$group_id]);
    $group = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$group) {
        echo json_encode(['success' => false, 'message' => 'Group not found']);
        return;
    }
    
    // اعضای گروه
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.phone, u.avatar, u.is_online
        FROM group_members gm
        JOIN users u ON u.id = gm.user_id
        WHERE gm.group_id = ?
        ORDER BY FIELD(u.id, ?) DESC, u.username ASC
    ");
    $stmt->execute([$group_id, $group['owner_id']]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'group' => $group, 'members' => $members]);
}

// ========== توابع مدیریت اعضا ==========

function getGroupMembers($db, $current_user_id) {
    $group_id = $_GET['group_id'] ?? 0;
    
    if (!$group_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID required']);
        return;
    }
    
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.phone, u.avatar, u.is_online,
               (g.owner_id = u.id) as is_owner
        FROM group_members gm
        JOIN users u ON u.id = gm.user_id
        JOIN groups g ON g.id = gm.group_id
        WHERE gm.group_id = ?
        ORDER BY is_owner DESC, u.username ASC
    ");
    $stmt->execute([$group_id]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'members' => $members]);
}

function addGroupMember($db, $current_user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $group_id = $input['group_id'] ?? 0;
    $member_id = $input['member_id'] ?? $input['user_id'] ?? 0;
    
    if (!$group_id || !$member_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID and member ID required']);
        return;
    }
    
    // بررسی مالک بودن
    $stmt = $db->prepare("SELECT owner_id FROM groups WHERE id = ?");
    $stmt->execute([$group_id]);
    $group = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($group['owner_id'] != $current_user_id) {
        echo json_encode(['success' => false, 'message' => 'Only group owner can add members']);
        return;
    }
    
    // بررسی وجود عضو
    $stmt = $db->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $member_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'User is already a member']);
        return;
    }
    
    $stmt = $db->prepare("INSERT INTO group_members (group_id, user_id, joined_at) VALUES (?, ?, NOW())");
    
    if ($stmt->execute([$group_id, $member_id])) {
        echo json_encode(['success' => true, 'message' => 'Member added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function removeGroupMember($db, $current_user_id) {
    $input = json_decode(file_get_contents('php://input'), true);
    $group_id = $input['group_id'] ?? 0;
    $member_id = $input['member_id'] ?? $input['user_id'] ?? 0;
    
    if (!$group_id || !$member_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID and member ID required']);
        return;
    }
    
    // بررسی مالک بودن
    $stmt = $db->prepare("SELECT owner_id FROM groups WHERE id = ?");
    $stmt->execute([$group_id]);
    $group = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($group['owner_id'] != $current_user_id) {
        echo json_encode(['success' => false, 'message' => 'Only group owner can remove members']);
        return;
    }
    
    // جلوگیری از حذف مالک
    if ($member_id == $group['owner_id']) {
        echo json_encode(['success' => false, 'message' => 'Cannot remove group owner']);
        return;
    }
    
    $stmt = $db->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
    
    if ($stmt->execute([$group_id, $member_id])) {
        echo json_encode(['success' => true, 'message' => 'Member removed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function searchUsersToAdd($db, $current_user_id) {
    $group_id = $_GET['group_id'] ?? 0;
    $query = $_GET['q'] ?? '';
    
    if (!$group_id || strlen($query) < 2) {
        echo json_encode(['success' => true, 'users' => []]);
        return;
    }
    
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.phone, u.avatar
        FROM users u
        WHERE (u.username LIKE ? OR u.phone LIKE ?)
        AND u.id != ?
        AND u.id NOT IN (SELECT user_id FROM group_members WHERE group_id = ?)
        AND u.is_active = 1
        LIMIT 20
    ");
    $search = "%$query%";
    $stmt->execute([$search, $search, $current_user_id, $group_id]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'users' => $users]);
}
?>