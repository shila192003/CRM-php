<?php
$host   = "localhost";   // XAMPP MySQL host
$dbname = "BDFS";        // Database name
$user   = "root";        // Default XAMPP username
$pass   = "";            // Default XAMPP password (empty)

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
