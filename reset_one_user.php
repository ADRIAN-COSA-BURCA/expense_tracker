<?php
require_once 'config/database.php';

$email = 'b1@yahoo.com';
$test_password = 'Temp1234!';

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT user_id, email, password_hash FROM users WHERE email = :email");
$stmt->execute([':email' => $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

var_dump($user);

if ($user) {
    echo "<br>Password verify result: ";
    var_dump(password_verify($test_password, $user['password_hash']));
}