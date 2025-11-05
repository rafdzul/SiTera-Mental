<?php
$password_plain = 'konselor123'; 
$password_hash = password_hash($password_plain, PASSWORD_DEFAULT);

echo "Password teks biasa: " . $password_plain . "<br>";
echo "Hash yang perlu disalin ke database: " . $password_hash;
?>