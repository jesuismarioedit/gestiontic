<?php
// logs.php - Auditoría y Seguridad
session_start();
require 'config.php';

// Headers anti-caché
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Seguridad: Solo usuarios logueados
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

// --- 1. LÓGICA DE LIMPIEZA ---
if (isset($_GET['limpiar']) && $_GET['limpiar'] == 'true') {
    try {
        $pdo->exec("DELETE FROM logs");
        // Reiniciamos el auto_increment
        $pdo->exec("ALTER TABLE logs AUTO_INCREMENT = 1");
        
        // Registramos que se limpió
        if(function_exists('registrar_log')) {
            registrar_log($pdo, "LIMPIEZA CRÍTICA", "El usuario {$_SESSION['user_nombre']} vació el historial de auditoría.");
        }
        
        header("Location: logs.php"); exit;
    } catch (Exception $e) {
        // Manejo de error silencioso o mostrar si se desea
    }
}

// --- 2. CONSULTAS DIRECTAS (SIN FILTROS) ---
// Total de eventos hoy
$eventos_hoy = $pdo->query("SELECT COUNT(*) FROM logs WHERE DATE(fecha) = CURDATE()")->fetchColumn();

// Listado directo: Últimos 500 registros
$sql = "SELECT * FROM logs ORDER BY id_log DESC LIMIT 500";
$stmt = $pdo->query($sql);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Auditoría del Sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .icon-box { width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
        /* Colores semánticos */
        .type-delete { background-color: #f8d7da; color: #dc3545; } /* Rojo */
        .type-edit { background-color: #fff3cd; color: #ffc107; }   /* Amarillo */
        .type-create { background-color: #d1e7dd; color: #198754; } /* Verde */
        .type-security { background-color: #cff4fc; color: #0dcaf0; } /* Azul */
        .type-general { background-color: #e2e3e5; color: #6c757d; } /* Gris */
        
        .row-danger { background-color: #fff5f5 !important; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>BITÁCORA DE SEGURIDAD</span>
        <a href="index.php" class="btn btn-outline-light btn-sm fw-bold">Volver al Dashboard</a>
    </div>
</nav>

<div class="container-fluid px-4 pb-5">

    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white rounded p-3 me-3"><i class="bi bi-activity fs-4"></i></div>
                        <div>
                            <h5 class="mb-0 fw-bold">Movimientos Registrados</h5>
                            <small class="text-muted">Eventos hoy: <strong class="text-dark"><?= $eventos_hoy ?></strong></small>
                        </div>
                    </div>
                    <div>
                        <a href="logs.php?limpiar=true" class="btn btn-outline-danger btn-sm fw-bold" onclick="return confirm('⚠️ ¿ESTÁS SEGURO?\n\nEsto borrará permanentemente todo el historial de auditoría.\nEsta acción es irreversible.')">
                            <i class="bi bi-trash-fill me-1"></i> VACIAR HISTORIAL
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 fw-bold text-secondary">
            <i class="bi bi-list-ul me-2"></i>Historial de Operaciones Recientes
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tipo</th>
                            <th>Fecha / Hora</th>
                            <th>Usuario Responsable</th>
                            <th>Acción</th>
                            <th>Detalle del Movimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($logs as $l): 
                            // Lógica de visualización
                            $accion = strtoupper($l['accion']);
                            $icon = 'bi-info-circle';
                            $style = 'type-general';
                            $row_class = '';

                            if (strpos($accion, 'ELIMINAR') !== false || strpos($accion, 'BORRAR') !== false || strpos($accion, 'BAJA') !== false) {
                                $icon = 'bi-trash-fill'; $style = 'type-delete'; $row_class = 'row-danger';
                            } elseif (strpos($accion, 'EDITAR') !== false || strpos($accion, 'ACTUALIZAR') !== false) {
                                $icon = 'bi-pencil-fill'; $style = 'type-edit';
                            } elseif (strpos($accion, 'CREAR') !== false || strpos($accion, 'INSERTAR') !== false || strpos($accion, 'REGISTRAR') !== false) {
                                $icon = 'bi-plus-lg'; $style = 'type-create';
                            } elseif (strpos($accion, 'LOGIN') !== false || strpos($accion, 'LOGOUT') !== false) {
                                $icon = 'bi-person-badge'; $style = 'type-security';
                            }
                        ?>
                        <tr class="<?= $row_class ?>">
                            <td class="ps-4">
                                <div class="icon-box <?= $style ?>"><i class="bi <?= $icon ?>"></i></div>
                            </td>
                            <td class="font-monospace text-muted fw-bold">
                                <?= date('d/m/Y', strtotime($l['fecha'])) ?> <br>
                                <span class="text-dark"><?= date('H:i:s', strtotime($l['fecha'])) ?></span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($l['nombre_usuario']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-dark"><?= $l['accion'] ?></span>
                            </td>
                            <td class="text-secondary">
                                <?= htmlspecialchars($l['detalle']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($logs)): ?>
                            <tr><td colspan="5" class="text-center p-5 text-muted">No se encontraron registros de auditoría.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white text-muted small text-center">
            Mostrando los últimos 500 movimientos.
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>