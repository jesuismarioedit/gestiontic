<?php
// config.php - Conexión y Bypass de Seguridad
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$dbname = 'gestion_tic'; 
$username = 'root'; 
$password = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// --- FORZADO DE SESIÓN PARA HOSTING ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inyectamos identidad de administrador automáticamente
$_SESSION['user_id'] = 1;
$_SESSION['user_nombre'] = 'Administrador Maestro';
$_SESSION['user_rol'] = 'Super Admin';

if (!function_exists('registrar_log')) {
    function registrar_log($pdo, $accion, $detalle) {
        $usuario = $_SESSION['user_nombre'] ?? 'Sistema/Bypass';
        try {
            $stmt = $pdo->prepare("INSERT INTO logs (fecha, nombre_usuario, accion, detalle) VALUES (NOW(), ?, ?, ?)");
            $stmt->execute([$usuario, $accion, $detalle]);
        } catch (Exception $e) {}
    }
}
?>