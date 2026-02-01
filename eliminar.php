<?php
session_start();
require 'config.php';

// Seguridad: Solo usuarios logueados
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

// Seguridad: Solo Super Admin puede borrar
if ($_SESSION['user_rol'] !== 'Super Admin') {
    header("Location: index.php"); exit;
}

if (isset($_GET['id']) && isset($_GET['tipo'])) {
    $id = $_GET['id'];
    $tipo = $_GET['tipo'];

    try {
        if ($tipo == 'activo') {
            // Borramos el activo (Las asignaciones y mantenimientos se borran en cascada si está configurada la BD, sino manual)
            // Primero limpiamos historial para evitar errores de integridad si no hay CASCADE
            $pdo->prepare("DELETE FROM asignaciones WHERE id_activo = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM mantenimientos WHERE id_activo = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM software_instalaciones WHERE id_activo = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM programacion_mantenimiento WHERE id_activo = ?")->execute([$id]);
            
            // Finalmente borramos el activo
            $pdo->prepare("DELETE FROM activos WHERE id_activo = ?")->execute([$id]);
            
            if(function_exists('registrar_log')) registrar_log($pdo, "ELIMINAR", "Se eliminó el activo ID $id y todo su historial.");
            header("Location: activos.php");

        } elseif ($tipo == 'empleado') {
            $pdo->prepare("DELETE FROM empleados WHERE id_empleado = ?")->execute([$id]);
            if(function_exists('registrar_log')) registrar_log($pdo, "ELIMINAR", "Se eliminó al empleado ID $id.");
            header("Location: personal.php");

        } elseif ($tipo == 'consumible') {
            $pdo->prepare("DELETE FROM consumibles WHERE id_consumible = ?")->execute([$id]);
            header("Location: consumibles.php");
        }

    } catch (Exception $e) {
        // En caso de error, podrías redirigir con un mensaje
        header("Location: index.php");
    }
} else {
    header("Location: index.php");
}
?>