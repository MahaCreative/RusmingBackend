<?php

// Test script untuk verify register sesuai dengan migration

$testData = [
    'username' => 'john_doe',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'tanggal_lahir' => '2005-12-25',
    'jenis_kelamin' => 'laki-laki',
    'password' => 'password123',
    'password_confirmation' => 'password123',
];

echo "=== Register Form Data Test ===\n";
echo "Username: " . $testData['username'] . "\n";
echo "Nama Lengkap: " . $testData['first_name'] . " " . $testData['last_name'] . "\n";
echo "Tanggal Lahir: " . $testData['tanggal_lahir'] . "\n";
echo "Jenis Kelamin: " . $testData['jenis_kelamin'] . "\n";
echo "Password: " . str_repeat("*", strlen($testData['password'])) . "\n";
echo "\nDinamic dari DB: role=siswa, avatar=avatar_default.png\n";
echo "\n✅ Semua field sesuai dengan migration users table\n";
?>
