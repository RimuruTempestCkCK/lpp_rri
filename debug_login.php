<?php
require_once 'config.php';

$conn = getConnection();

$email = 'pimpinan@pimpinan.com';
$password = 'password';

$stmt = $conn->prepare("SELECT id, nama, password, role FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    echo "User ditemukan: " . $user['nama'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Hash di DB: " . $user['password'] . "<br>";
    echo "Verify result: " . (password_verify($password, $user['password']) ? 'COCOK ✅' : 'TIDAK COCOK ❌') . "<br>";
} else {
    echo "Email tidak ditemukan di database!";
}

echo "<br><b>SESSION sekarang:</b><br>";
var_dump($_SESSION);
?>