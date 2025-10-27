<?php
// Generar hash para futuristica2025
$password = 'futuristica2025';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: $password<br>";
echo "Hash: $hash<br><br>";

// Verificar si funciona
$test = password_verify($password, $hash);
echo "Verificación: " . ($test ? 'OK' : 'FALLO');
?>


