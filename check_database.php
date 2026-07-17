<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>🔍 Database Connection Check</h2>";

// Check which database is connected
$query = "SELECT DATABASE() as current_db";
$stmt = $db->query($query);
$result = $stmt->fetch(PDO::FETCH_ASSOC);
echo "<p><strong>Currently connected to database:</strong> " . $result['current_db'] . "</p>";

// List all tables in this database
echo "<h3>Tables in this database:</h3>";
$query = "SHOW TABLES";
$stmt = $db->query($query);
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "<ul>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ul>";

// Check login_attempts table structure
if (in_array('login_attempts', $tables)) {
    echo "<h3>login_attempts table structure:</h3>";
    $query = "DESCRIBE login_attempts";
    $stmt = $db->query($query);
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . $col['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'><strong>❌ login_attempts table NOT FOUND!</strong></p>";
}

// Check config/database.php settings
echo "<h3>Database Configuration:</h3>";
echo "<p>Check your <code>config/database.php</code> file to see which database it's connecting to.</p>";
?>
