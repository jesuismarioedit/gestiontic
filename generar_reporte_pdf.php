<?php
// generar_reporte_pdf.php
session_start();
require 'config.php';

$type = $_GET['type'] ?? 'inventario';
$titulo = "REPORTE";
$data = [];

// Consulta de datos de la empresa (Para el encabezado)
$empresa = $pdo->query("SELECT * FROM configuracion LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$nombre_emp = $empresa['nombre_empresa'] ?? 'DHVCA Gestión TIC';

// LÓGICA DE DATOS SEGÚN EL TIPO SELECCIONADO
if ($type == 'inventario') {
    $titulo = "REPORTE GENERAL DE INVENTARIO DE ACTIVOS";
    $data = $pdo->query("SELECT a.qr_code, a.nombre, a.categoria, s.nombre_sede as sede, a.estado FROM activos a LEFT JOIN sedes s ON a.id_sede = s.id_sede ORDER BY a.id_activo DESC")->fetchAll(PDO::FETCH_ASSOC);
    $columnas = ['QR', 'ACTIVO', 'CATEGORÍA', 'SEDE', 'ESTADO'];

} elseif ($type == 'personal') {
    $titulo = "DIRECTORIO ACTUAL DE PERSONAL";
    $data = $pdo->query("SELECT nombre, cedula, cargo, departamento, email FROM empleados ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
    $columnas = ['NOMBRE', 'CÉDULA', 'CARGO', 'DEPARTAMENTO', 'EMAIL'];

} elseif ($type == 'mantenimiento') {
    $titulo = "HISTORIAL DE MANTENIMIENTOS REALIZADOS";
    $data = $pdo->query("SELECT a.nombre as activo, m.tipo, m.costo, m.fecha_mantenimiento as fecha, m.tecnico_responsable FROM mantenimientos m JOIN activos a ON m.id_activo = a.id_activo ORDER BY m.id_mantenimiento DESC")->fetchAll(PDO::FETCH_ASSOC);
    $columnas = ['ACTIVO', 'TIPO', 'COSTO', 'FECHA', 'TÉCNICO'];

} elseif ($type == 'consumibles') {
    $titulo = "REPORTE DE EXISTENCIAS EN ALMACÉN (CONSUMIBLES)";
    $data = $pdo->query("SELECT nombre, categoria_consumible as cat, stock_actual, stock_minimo, costo_unitario FROM consumibles ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
    $columnas = ['INSUMO', 'CATEGORÍA', 'STOCK', 'MÍNIMO', 'COSTO U.'];

} elseif ($type == 'obsolescencia') {
    $titulo = "PLAN DE RENOVACIÓN TECNOLÓGICA (OBSOLESCENCIA)";
    $data = $pdo->query("SELECT qr_code, nombre, categoria, fecha_ingreso, TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) as anos FROM activos WHERE fecha_ingreso IS NOT NULL ORDER BY anos DESC")->fetchAll(PDO::FETCH_ASSOC);
    $columnas = ['QR', 'EQUIPO', 'CATEGORÍA', 'INGRESO', 'AÑOS USO'];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Helvetica', sans-serif; padding: 20px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #444; padding-bottom: 10px; margin-bottom: 30px; }
        .header h2 { margin: 0; color: #0d6efd; text-transform: uppercase; }
        .header h4 { margin: 5px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; text-transform: uppercase; }
        .footer { margin-top: 30px; text-align: right; font-size: 10px; color: #888; border-top: 1px solid #eee; padding-top: 10px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="<?= isset($_GET['download']) ? 'window.print()' : '' ?>">
    <div class="header">
        <h2><?= htmlspecialchars($nombre_emp) ?></h2>
        <h4><?= $titulo ?></h4>
        <p style="font-size: 12px;">Generado el: <?= date('d/m/Y H:i:s') ?> por <?= htmlspecialchars($_SESSION['user_nombre'] ?? 'Sistema TIC') ?></p>
    </div>
    
    <table>
        <thead>
            <tr>
                <?php foreach($columnas as $col): ?>
                    <th><?= $col ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($data)): ?>
                <tr><td colspan="<?= count($columnas) ?>" style="text-align:center;">No hay información disponible para este reporte.</td></tr>
            <?php else: ?>
                <?php foreach($data as $row): ?>
                    <tr>
                        <?php foreach($row as $val): ?>
                            <td><?= htmlspecialchars($val) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        Documento generado automáticamente por el Sistema de Gestión TIC - DHVCA.
    </div>
</body>
</html>