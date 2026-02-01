<?php
// imprimir_reporte.php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$tipo = $_GET['tipo'] ?? 'inventario_general';
$titulo_reporte = "REPORTE";
$contenido = "";

// OBTENER DATOS EMPRESA
$stmt_conf = $pdo->query("SELECT * FROM configuracion LIMIT 1");
$empresa = $stmt_conf->fetch(PDO::FETCH_ASSOC);
if(!$empresa) $empresa = ['nombre_empresa' => 'NOMBRE EMPRESA S.A.', 'rif' => 'J-00000000', 'direccion' => 'Dirección Fiscal de la Empresa'];

// --- GENERACIÓN DE CONTENIDO ---
switch ($tipo) {
    case 'inventario_general':
        $titulo_reporte = "INVENTARIO GENERAL DE ACTIVOS";
        $data = $pdo->query("SELECT * FROM activos WHERE estado != 'De Baja' ORDER BY categoria ASC, nombre ASC")->fetchAll();
        $contenido .= "<table class='clean-table'><thead><tr><th>QR</th><th>Equipo</th><th>Marca/Modelo</th><th>Serial</th><th>Categoría</th><th>Ubicación</th><th>Estado</th></tr></thead><tbody>";
        foreach ($data as $d) {
            $estado_color = ($d['estado']=='Operativo') ? '#198754' : (($d['estado']=='Dañado') ? '#dc3545' : '#000');
            $contenido .= "<tr><td class='mono'>{$d['qr_code']}</td><td><b>{$d['nombre']}</b></td><td>{$d['marca']} {$d['modelo']}</td><td class='mono'>{$d['serial']}</td><td>{$d['categoria']}</td><td>{$d['ubicacion_fisica']}</td><td style='color:$estado_color; font-weight:bold;'>{$d['estado']}</td></tr>";
        }
        $contenido .= "</tbody></table>";
        break;

    case 'financiero':
        $titulo_reporte = "REPORTE FINANCIERO DE GESTIÓN TIC";
        $mant = $pdo->query("SELECT m.fecha_mantenimiento, a.nombre, m.tipo, m.costo FROM mantenimientos m JOIN activos a ON m.id_activo = a.id_activo ORDER BY m.fecha_mantenimiento DESC LIMIT 50")->fetchAll();
        $total_mant = $pdo->query("SELECT SUM(costo) FROM mantenimientos")->fetchColumn() ?: 0;
        $soft = $pdo->query("SELECT nombre, proveedor, costo FROM software_licencias ORDER BY costo DESC")->fetchAll();
        $total_soft = $pdo->query("SELECT SUM(costo) FROM software_licencias")->fetchColumn() ?: 0;
        $total_consumibles = $pdo->query("SELECT SUM(stock_actual * costo_unitario) FROM consumibles")->fetchColumn() ?: 0;
        $grand_total = $total_mant + $total_soft + $total_consumibles;

        $contenido .= "<div class='summary-box'><h3>COSTO TOTAL OPERATIVO Y VALORACIÓN: $ " . number_format($grand_total, 2) . "</h3></div>";
        $contenido .= "<h4>1. Mantenimientos Recientes (Total Acumulado: $ " . number_format($total_mant, 2) . ")</h4>";
        $contenido .= "<table class='clean-table'><thead><tr><th>Fecha</th><th>Equipo</th><th>Tipo</th><th class='text-right'>Costo</th></tr></thead><tbody>";
        foreach ($mant as $m) { $contenido .= "<tr><td>".date('d/m/Y', strtotime($m['fecha_mantenimiento']))."</td><td>{$m['nombre']}</td><td>{$m['tipo']}</td><td class='text-right'>$ ".number_format($m['costo'], 2)."</td></tr>"; }
        $contenido .= "</tbody></table>";
        
        $contenido .= "<h4>2. Licencias de Software (Anual/Único: $ " . number_format($total_soft, 2) . ")</h4>";
        $contenido .= "<table class='clean-table'><thead><tr><th>Software</th><th>Proveedor</th><th class='text-right'>Costo</th></tr></thead><tbody>";
        foreach ($soft as $s) { $contenido .= "<tr><td>{$s['nombre']}</td><td>{$s['proveedor']}</td><td class='text-right'>$ ".number_format($s['costo'], 2)."</td></tr>"; }
        $contenido .= "</tbody></table>";
        break;

    case 'asignaciones':
        $titulo_reporte = "REPORTE DE CUSTODIA (ASIGNACIONES)";
        $data = $pdo->query("SELECT e.nombre as empleado, e.departamento, a.qr_code, a.nombre as equipo, a.marca, asig.fecha_entrega FROM asignaciones asig JOIN empleados e ON asig.id_empleado = e.id_empleado JOIN activos a ON asig.id_activo = a.id_activo WHERE a.estado = 'Asignado' ORDER BY e.nombre ASC")->fetchAll();
        $contenido .= "<table class='clean-table'><thead><tr><th>Empleado / Depto</th><th>Equipo Asignado</th><th>QR</th><th>Fecha Entrega</th></tr></thead><tbody>";
        $current_emp = "";
        foreach ($data as $d) {
            $emp_display = ($d['empleado'] != $current_emp) ? "<b>{$d['empleado']}</b><br><small>{$d['departamento']}</small>" : "";
            $current_emp = $d['empleado'];
            $bg = $emp_display ? "background-color:#f8f9fa;" : "";
            $contenido .= "<tr style='$bg'><td>$emp_display</td><td>{$d['equipo']} ({$d['marca']})</td><td class='mono'>{$d['qr_code']}</td><td>".date('d/m/Y', strtotime($d['fecha_entrega']))."</td></tr>";
        }
        $contenido .= "</tbody></table>";
        break;

    case 'software':
        $titulo_reporte = "ESTADO DE LICENCIAS Y VENCIMIENTOS";
        $data = $pdo->query("SELECT *, DATEDIFF(fecha_vencimiento, CURDATE()) as dias FROM software_licencias ORDER BY dias ASC")->fetchAll();
        $contenido .= "<table class='clean-table'><thead><tr><th>Software</th><th>Proveedor</th><th>Tipo</th><th>Vencimiento</th><th>Estado</th></tr></thead><tbody>";
        foreach ($data as $d) {
            $estado = "Vigente"; $style = "color: green";
            if ($d['fecha_vencimiento']) {
                if ($d['dias'] < 0) { $estado = "VENCIDA"; $style = "color: red; font-weight: bold;"; }
                elseif ($d['dias'] < 30) { $estado = "Por Vencer ({$d['dias']} días)"; $style = "color: orange; font-weight: bold;"; }
                $fecha = date('d/m/Y', strtotime($d['fecha_vencimiento']));
            } else { $fecha = "N/A"; }
            $contenido .= "<tr><td><b>{$d['nombre']}</b></td><td>{$d['proveedor']}</td><td>{$d['tipo']}</td><td>$fecha</td><td style='$style'>$estado</td></tr>";
        }
        $contenido .= "</tbody></table>";
        break;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $titulo_reporte ?></title>
    <style>
        /* ESTILOS DE IMPRESIÓN LIMPIOS */
        @page { size: letter; margin: 1.5cm; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 10pt; color: #333; -webkit-print-color-adjust: exact; }
        
        /* Encabezado */
        .header { text-align: center; margin-bottom: 25px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .company-name { font-size: 16pt; font-weight: bold; margin: 0; text-transform: uppercase; }
        .report-title { font-size: 14pt; margin: 10px 0; font-weight: bold; background: #e9ecef; padding: 8px; border: 1px solid #dee2e6; }
        .meta-info { font-size: 8pt; color: #666; }

        /* Tablas */
        .clean-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 9pt; }
        .clean-table th { background-color: #343a40 !important; color: white !important; padding: 8px; text-align: left; border: 1px solid #343a40; }
        .clean-table td { border: 1px solid #dee2e6; padding: 6px 8px; vertical-align: top; }
        .clean-table tr:nth-child(even) { background-color: #f8f9fa; }
        
        .text-right { text-align: right; }
        .mono { font-family: 'Courier New', monospace; font-weight: bold; }
        
        /* Cajas de Resumen */
        .summary-box { border: 2px solid #333; background: #fff; padding: 10px; text-align: center; margin-bottom: 20px; }
        
        /* Firmas */
        .signatures { margin-top: 50px; display: flex; justify-content: space-between; page-break-inside: avoid; }
        .sig-box { width: 40%; text-align: center; border-top: 1px solid #000; padding-top: 5px; font-size: 10pt; }

        /* Footer */
        .footer { position: fixed; bottom: 0; left: 0; width: 100%; text-align: center; font-size: 7pt; color: #aaa; border-top: 1px solid #eee; padding-top: 5px; }

        @media print { .no-print { display: none !important; } }
        
        /* Botón Flotante */
        .fab { position: fixed; bottom: 30px; right: 30px; background: #0d6efd; color: white; padding: 12px 24px; border-radius: 50px; text-decoration: none; font-weight: bold; box-shadow: 0 4px 10px rgba(0,0,0,0.2); cursor: pointer; border: none; font-size: 14px; z-index: 999; }
        .fab:hover { background: #0b5ed7; }
    </style>
</head>
<body>

    <button onclick="window.print()" class="fab no-print">🖨️ IMPRIMIR REPORTE</button>

    <div class="header">
        <h1 class="company-name"><?= $empresa['nombre_empresa'] ?></h1>
        <div class="meta-info"><?= $empresa['direccion'] ?> | RIF: <?= $empresa['rif'] ?></div>
        <div class="report-title"><?= $titulo_reporte ?></div>
        <div class="meta-info">Generado el <?= date('d/m/Y h:i A') ?> por el usuario: <?= $_SESSION['user_nombre'] ?? 'Sistema' ?></div>
    </div>

    <?= $contenido ?>

    <div class="signatures">
        <div class="sig-box">
            <b>ELABORADO POR</b><br><br>
            __________________________<br>
            Departamento TIC
        </div>
        <div class="sig-box">
            <b>REVISADO POR</b><br><br>
            __________________________<br>
            Gerencia / Auditoría
        </div>
    </div>

    <div class="footer">
        Documento oficial generado por el Sistema de Gestión TIC. La información contenida es confidencial y para uso interno.
    </div>

</body>
</html>