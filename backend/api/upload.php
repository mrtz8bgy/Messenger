<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
session_start();

$database = new Database();
$db = $database->getConnection();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$current_user_id = $input['user_id'] ?? $_POST['user_id'] ?? $_GET['user_id'] ?? (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);

if (!$current_user_id) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

// دریافت پارامترها
$chat_id = $_POST['chat_id'] ?? 0;
$chat_type = $_POST['chat_type'] ?? 'private';

if (!$chat_id) {
    echo json_encode(['success' => false, 'message' => 'Chat ID required']);
    exit;
}

// بررسی نوع آپلود (فایل معمولی یا صوتی)
$is_audio = isset($_FILES['audio']);
$file_key = $is_audio ? 'audio' : 'file';

if (!isset($_FILES[$file_key]) || $_FILES[$file_key]['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES[$file_key];
$originalName = $file['name'];
$tmpPath = $file['tmp_name'];

// تعیین نوع فایل
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
$videoExts = ['mp4', 'webm', 'avi', 'mov', 'mkv'];
$audioExts = ['mp3', 'wav', 'ogg', 'm4a', 'webm'];

if (in_array($ext, $imageExts)) {
    $file_type = 'image';
} elseif (in_array($ext, $videoExts)) {
    $file_type = 'video';
} elseif (in_array($ext, $audioExts) || $is_audio) {
    $file_type = 'audio';
} else {
    $file_type = 'file';
}

// ایجاد نام یکتا برای فایل (بدون پوشه زیرمجموعه)
$newFileName = time() . '_' . uniqid() . '.' . $ext;
$uploadPath = "../uploads/" . $newFileName;
$dbPath = $newFileName;  // فقط نام فایل در دیتابیس ذخیره می‌شود

// ایجاد پوشه uploads اگر وجود ندارد
if (!is_dir("../uploads/")) {
    mkdir("../uploads/", 0777, true);
}

// انتقال فایل
if (move_uploaded_file($tmpPath, $uploadPath)) {
    // ذخیره در دیتابیس
    $messageText = '';
    if ($file_type === 'audio') {
        $messageText = '🎤 پیام صوتی';
    } elseif ($file_type === 'image') {
        $messageText = '📷 تصویر';
    } elseif ($file_type === 'video') {
        $messageText = '🎥 ویدیو';
    } else {
        $messageText = '📎 فایل: ' . $originalName;
    }
    
    if ($chat_type === 'private') {
        $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, file_type, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$current_user_id, $chat_id, $messageText, $dbPath, $file_type]);
    } else {
        $stmt = $db->prepare("INSERT INTO group_messages (group_id, sender_id, message, file_path, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$chat_id, $current_user_id, $messageText, $dbPath]);
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'File uploaded successfully',
        'path' => $dbPath,
        'full_url' => '/messenger/uploads/' . $dbPath,
        'type' => $file_type
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
}
?>