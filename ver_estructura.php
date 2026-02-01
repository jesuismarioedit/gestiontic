<?php
// ver_estructura.php
require 'config.php';

echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Estructura de BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{padding:20px; background:#f4f4f4;} .card{margin-bottom:20px;} th{background:#eee!important;}</style>
</head>
<body>
<div class="container">
    <h2 class="mb-4">🔍 Estructura Actual de la Base de Datos</h2>';

try {
    // 1. Obtener todas las tablas
    $tablas = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    if (!$tablas) {
        echo "<div class='alert alert-warning'>No se encontraron tablas en la base de datos.</div>";
    } else {
        foreach ($tablas as $tabla) {
            echo "<div class='card shadow-sm'>";
            echo "<div class='card-header bg-primary text-white fw-bold'>Tabla: $tabla</div>";
            echo "<div class='card-body p-0'>";
            echo "<table class='table table-bordered table-sm mb-0'>";
            echo "<thead><tr><th>Columna</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th><th>Extra</th></tr></thead>";
            echo "<tbody>";

            // 2. Obtener columnas de cada tabla
            $stmt = $pdo->prepare("DESCRIBE `$tabla`");
            $stmt->execute();
            $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($columnas as $col) {
                echo "<tr>";
                echo "<td class='fw-bold text-primary'>" . $col['Field'] . "</td>";
                echo "<td>" . $col['Type'] . "</td>";
                echo "<td>" . $col['Null'] . "</td>";
                echo "<td>" . $col['Key'] . "</td>";
                echo "<td>" . ($col['Default'] === null ? 'NULL' : $col['Default']) . "</td>";
                echo "<td>" . $col['Extra'] . "</td>";
                echo "</tr>";
            }
            echo "</tbody></table></div></div>";
        }
    }

} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}

echo '</div></body></html>';
?>