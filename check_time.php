<?php
echo "<h2>Time Check</h2>";
echo "PHP time(): " . time() . "<br>";
echo "PHP date(): " . date('Y-m-d H:i:s') . "<br>";
echo "PHP date() + 30min: " . date('Y-m-d H:i:s', time() + 1800) . "<br>";

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$result = $db->query("SELECT NOW() as mysql_time")->fetch(PDO::FETCH_ASSOC);
echo "MySQL NOW(): " . $result['mysql_time'] . "<br>";

$result2 = $db->query("SELECT DATE_ADD(NOW(), INTERVAL 30 MINUTE) as mysql_plus_30")->fetch(PDO::FETCH_ASSOC);
echo "MySQL NOW() + 30min: " . $result2['mysql_plus_30'] . "<br>";
?>
