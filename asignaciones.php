<?php
// asignaciones.php - Versión con listado de empleados corregido
session_start();
require 'config.php';

// Bypass de seguridad para Hosting
$nombre_usuario = $_SESSION['user_nombre'] ?? 'Administrador';

$readonly = false; 
$id_activo_pre = $_GET['id_activo'] ?? '';
$qr_volver = null;

// --- LOGICA DE RETORNO INMEDIATO ---
if ($id_activo_pre) {
    $stmt_qr = $pdo->prepare("SELECT qr_code, nombre FROM activos WHERE id_activo = ?");
    $stmt_qr->execute([$id_activo_pre]);
    $dato_activo = $stmt_qr->fetch(PDO::FETCH_ASSOC);
    if ($dato_activo) {
        $qr_volver = $dato_activo['qr_code'];
        $nombre_activo_volver = $dato_activo['nombre'];
    }
}

// --- CREAR ASIGNACIÓN ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['asignar'])) {
    try {
        $pdo->beginTransaction();
        
        $pdo->prepare("INSERT INTO asignaciones (id_activo, id_empleado, fecha_entrega, observaciones) VALUES (?, ?, ?, ?)")
            ->execute([$_POST['id_activo'], $_POST['id_empleado'], $_POST['fecha'], $_POST['obs']]);
        
        $pdo->prepare("UPDATE activos SET estado = 'Asignado' WHERE id_activo = ?")->execute([$_POST['id_activo']]);
        
        $pdo->commit();
        $_SESSION['mensaje'] = "✅ Asignación registrada exitosamente.";
        
        if (!$qr_volver) { 
             $stmt_qr = $pdo->prepare("SELECT qr_code FROM activos WHERE id_activo = ?");
             $stmt_qr->execute([$_POST['id_activo']]);
             $qr_volver = $stmt_qr->fetchColumn();
        }
        
    } catch (Exception $e) { 
        $pdo->rollBack(); 
        $_SESSION['mensaje'] = "❌ Error: " . $e->getMessage(); 
    }
    
    if ($qr_volver) {
        header("Location: asignaciones.php?id_activo=" . $_POST['id_activo']); 
    } else {
        header("Location: asignaciones.php");
    }
    exit;
}

// --- CONSULTAS MEJORADAS ---
// Corrección: Cambiamos estado=1 por estado='Activo' para que aparezcan tus empleados creados
$empleados = $pdo->query("SELECT * FROM empleados WHERE estado='Activo' ORDER BY nombre ASC")->fetchAll();

$activos = $pdo->query("SELECT * FROM activos WHERE estado='Disponible' OR id_activo = '$id_activo_pre' ORDER BY nombre ASC")->fetchAll();

$historial = $pdo->query("SELECT asig.*, a.nombre as equipo, a.qr_code, e.nombre as empleado 
    FROM asignaciones asig 
    JOIN activos a ON asig.id_activo = a.id_activo 
    JOIN empleados e ON asig.id_empleado = e.id_empleado 
    ORDER BY asig.id_asignacion DESC LIMIT 50")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Asignaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-success p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-person-check-fill me-2"></i>ASIGNACIONES Y CUSTODIAS</span>
        
        <div class="d-flex gap-2">
            <?php if($qr_volver): ?>
                <a href="ver_detalle.php?id=<?= $qr_volver ?>" class="btn btn-warning btn-sm fw-bold shadow-sm text-dark">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a <?= htmlspecialchars($nombre_activo_volver) ?>
                </a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-dark btn-sm fw-bold text-white border-0 shadow-sm">Dashboard</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <?php if(isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-success shadow-sm mb-4"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-bold text-success">Nueva Asignación</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="small fw-bold">Empleado (Custodio)</label>
                            <select name="id_empleado" class="form-select" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($empleados as $e): ?>
                                    <option value="<?= $e['id_empleado'] ?>"><?= $e['nombre'] ?> (<?= $e['cargo'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="small fw-bold">Activo a Entregar</label>
                            <select name="id_activo" class="form-select" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($activos as $a): ?>
                                    <option value="<?= $a['id_activo'] ?>" <?= ($id_activo_pre == $a['id_activo']) ? 'selected' : '' ?>>
                                        <?= $a['qr_code'] ?> - <?= $a['nombre'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3"><label class="small fw-bold">Fecha Entrega</label><input type="date" name="fecha" value="<?= date('Y-m-d') ?>" class="form-control"></div>
                        <div class="mb-3"><label class="small fw-bold">Observaciones</label><textarea name="obs" class="form-control" rows="2" placeholder="Estado del equipo, accesorios..."></textarea></div>
                        <button type="submit" name="asignar" class="btn btn-success w-100 fw-bold">REGISTRAR Y GENERAR ACTA</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold">Historial de Entregas</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Fecha</th><th>Empleado</th><th>Equipo</th><th>Acta</th></tr></thead>
                            <tbody>
                                <?php foreach($historial as $h): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($h['fecha_entrega'])) ?></td>
                                    <td><?= $h['empleado'] ?></td>
                                    <td><?= $h['equipo'] ?> <br> <small class="text-muted"><?= $h['qr_code'] ?></small></td>
                                    <td>
                                        <a href="imprimir_acta.php?id=<?= $h['id_asignacion'] ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Imprimir Acta">
                                            <i class="bi bi-file-earmark-pdf"></i> PDF
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>