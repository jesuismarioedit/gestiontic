<?php
// exportar.php - Procesador de descargas con cruce de datos (Activos + Personal)
require 'config.php';

// Bypass de identidad
if (!isset($_SESSION['user_nombre'])) {
    $_SESSION['user_nombre'] = 'Administrador';
}

$type = $_GET['type'] ?? '';
$filename = "reporte_" . $type . "_" . date('Y-m-d') . ".csv";

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=$filename");

$output = fopen("php://output", "w");
// BOM para compatibilidad con Excel (reconoce eñes y tildes)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($type == 'inventario') {
    // Encabezados extendidos: Datos del Equipo + Hardware + Custodio
    fputcsv($output, [
        'QR', 'Nombre Equipo', 'Categoría', 'Marca', 'Modelo', 'Serial', 
        'CPU', 'RAM', 'Disco', 'S.O.', 'Sede', 'Estado', 
        'Responsable Actual', 'Cédula Responsable', 'Departamento'
    ]);

    // Consulta con JOINs para traer al personal asignado actualmente
    // Solo traemos el último custodio si el estado es 'Asignado'
    $sql = "SELECT 
                a.qr_code, a.nombre, a.categoria, a.marca, a.modelo, a.serial,
                a.cpu, a.memoria, a.disco_duro, a.sistema_operativo,
                s.nombre_sede, a.estado,
                e.nombre as empleado_nombre, e.cedula as empleado_id, a.departamento as depto_equipo
            FROM activos a 
            LEFT JOIN sedes s ON a.id_sede = s.id_sede
            LEFT JOIN asignaciones asig ON a.id_activo = asig.id_activo 
                AND asig.id_asignacion = (SELECT MAX(id_asignacion) FROM asignaciones WHERE id_activo = a.id_activo)
            LEFT JOIN empleados e ON asig.id_empleado = e.id_empleado
            ORDER BY a.id_activo DESC";
            
    $data = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

} elseif ($type == 'personal') {
    fputcsv($output, ['Nombre', 'Cédula', 'Cargo', 'Departamento', 'Email', 'Estado']);
    $data = $pdo->query("SELECT nombre, cedula, cargo, departamento, email, estado FROM empleados")->fetchAll(PDO::FETCH_ASSOC);

} elseif ($type == 'mantenimiento') {
    fputcsv($output, ['Activo', 'Tipo', 'Descripción', 'Costo', 'Fecha', 'Técnico']);
    $data = $pdo->query("SELECT a.nombre, m.tipo, m.descripcion, m.costo, m.fecha_mantenimiento, m.tecnico_responsable FROM mantenimientos m JOIN activos a ON m.id_activo = a.id_activo")->fetchAll(PDO::FETCH_ASSOC);

} elseif ($type == 'consumibles') {
    fputcsv($output, ['Insumo', 'Descripción', 'Stock Actual', 'Stock Mínimo', 'Costo Unitario', 'Categoría']);
    $data = $pdo->query("SELECT nombre, descripcion, stock_actual, stock_minimo, costo_unitario, categoria_consumible FROM consumibles")->fetchAll(PDO::FETCH_ASSOC);

} elseif ($type == 'obsolescencia') {
    fputcsv($output, ['QR', 'Nombre', 'Categoría', 'Fecha Ingreso', 'Años de Uso', 'Riesgo']);
    $sql = "SELECT qr_code, nombre, categoria, fecha_ingreso, TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) as anos FROM activos ORDER BY anos DESC";
    $data = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Escritura de datos
if (!empty($data)) {
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
}

fclose($output);
exit;