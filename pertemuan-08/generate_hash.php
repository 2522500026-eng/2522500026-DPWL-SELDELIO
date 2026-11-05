<?php
$password = "admin123";

$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password asli: " . $password . "<br>";
echo "Password Hash: " . $hash;
?>