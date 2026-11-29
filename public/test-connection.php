<?php
header('Content-Type: application/json');
require_once '../backend/config/database.php';

$database = new Database();
$db = $database->getConnection();

if ($db) {
    // تست اتصال با یک کوئری ساده
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Database connected successfully',
        'users_count' => $result['count']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed'
    ]);
}
?>