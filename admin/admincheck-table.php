<?php
require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Table Structure for 'users'</h2>";

$stmt = $db->query("DESCRIBE users");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='8'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
foreach ($columns as $col) {
    echo "<tr>";
    echo "<td>{$col['Field']}</td>";
    echo "<td>{$col['Type']}</td>";
    echo "<td>{$col['Null']}</td>";
    echo "<td>{$col['Key']}</td>";
    echo "<td>{$col['Default']}</td>";
    echo "</tr>";
}
echo "</table>";

// نمایش نمونه داده
echo "<h3>Sample Data (first 5 users):</h3>";
$stmt = $db->query("SELECT * FROM users LIMIT 5");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='8'>";
if (!empty($users)) {
    echo "<tr>";
    foreach (array_keys($users[0]) as $key) {
        echo "<th>{$key}</th>";
    }
    echo "</tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        foreach ($user as $value) {
            echo "<td>" . htmlspecialchars($value ?? '-') . "</td>";
        }
        echo "</tr>";
    }
}
echo "</table>";
?>