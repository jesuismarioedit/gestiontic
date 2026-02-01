<?php
// ver_empleado.php - Hoja de Vida del Empleado
require 'config.php';

// Bypass de identidad
$nombre_usuario = $_SESSION['user_nombre'] ?? 'Administrador';

if (!isset($_GET['id'])) { header("Location: personal.php"); exit; }

$id_empleado = $_GET['id'];

// CONSULTA DATOS BASICOS
$stmt = $pdo->prepare("SELECT * FROM empleados WHERE id_empleado = ?");
$stmt->execute([$id_empleado]);
$empleado = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$empleado) { echo "<div class='alert alert-danger m-5 text-center fw-bold'>Empleado no encontrado.</div>"; exit; }

// ACTIVOS EN CUSTODIA ACTUAL (EQUIPOS)
$sql_activos = "SELECT a.*, asig.fecha_entrega, asig.id_asignacion 
                FROM asignaciones asig 
                JOIN activos a ON asig.id_activo = a.id_activo 
                WHERE asig.id_empleado = ? AND a.estado = 'Asignado' 
                ORDER BY asig.fecha_entrega DESC";
$stmt_activos = $pdo->prepare($sql_activos);
$stmt_activos->execute([$id_empleado]);
$mis_activos = $stmt_activos->fetchAll();

// HISTORIAL DE CONSUMIBLES ENTREGADOS
$sql_consumo = "SELECT m.*, c.nombre, c.unidad_medida 
                FROM movimientos_consumibles m 
                JOIN consumibles c ON m.id_consumible = c.id_consumible 
                WHERE m.id_empleado = ? AND m.tipo_movimiento = 'Salida' 
                ORDER BY m.fecha_movimiento DESC LIMIT 20";
$stmt_consumo = $pdo->prepare($sql_consumo);
$stmt_consumo->execute([$id_empleado]);
$mis_consumibles = $stmt_consumo->fetchAll();

// HISTORIAL GENERAL DE MOVIMIENTOS (EQUIPOS PASADOS Y PRESENTES)
$sql_historial = "SELECT asig.fecha_entrega, 'Asignación' as tipo, a.nombre, a.qr_code, asig.observaciones 
                  FROM asignaciones asig 
                  JOIN activos a ON asig.id_activo = a.id_activo 
                  WHERE asig.id_empleado = ? 
                  ORDER BY asig.fecha_entrega DESC";
$stmt_hist = $pdo->prepare($sql_historial);
$stmt_hist->execute([$id_empleado]);
$historial_general = $stmt_hist->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Perfil: <?= htmlspecialchars($empleado['nombre']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .profile-header { background: linear-gradient(to right, #2c3e50, #4ca1af); color: white; padding: 2rem 0; }
        .avatar-circle { width: 100px; height: 100px; background-color: white; color: #2c3e50; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3rem; margin: 0 auto; border: 4px solid rgba(255,255,255,0.3); }
        .nav-tabs .nav-link.active { border-top: 3px solid #0dcaf0; font-weight: bold; color: #0dcaf0; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark p-3 shadow-sm mb-0">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-person-vcard-fill me-2"></i> PERFIL TÉCNICO</span>
        <a href="personal.php" class="btn btn-outline-light btn-sm fw-bold">Volver al Directorio</a>
    </div>
</nav>

<div class="profile-header shadow-sm mb-4">
    <div class="container">
        <div class="row align-items-center text-center text-md-start">
            <div class="col-md-2 mb-3 mb-md-0"><div class="avatar-circle"><i class="bi bi-person-fill"></i></div></div>
            <div class="col-md-7">
                <h2 class="fw-bold mb-1"><?= htmlspecialchars($empleado['nombre']) ?></h2>
                <p class="mb-1 opacity-75 fs-5"><?= htmlspecialchars($empleado['cargo']) ?> | <?= htmlspecialchars($empleado['departamento']) ?></p>
                <div class="d-flex gap-3 justify-content-center justify-content-md-start text-warning small">
                    <span><i class="bi bi-person-badge me-1"></i> ID: <?= htmlspecialchars($empleado['cedula']) ?></span>
                    <span><i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($empleado['email']) ?></span>
                    <span class="badge bg-success">ESTADO: ACTIVO</span>
                </div>
            </div>
            <div class="col-md-3 text-center text-md-end mt-3 mt-md-0">
                <div class="d-grid gap-2">
                    <a href="asignaciones.php?id_empleado=<?= $id_empleado ?>" class="btn btn-light btn-sm fw-bold"><i class="bi bi-laptop me-2"></i>Asignar Nuevo Equipo</a>
                    <a href="consumibles.php" class="btn btn-warning btn-sm fw-bold"><i class="bi bi-box-seam me-2"></i>Entregar Consumible</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-bold text-primary">Resumen de Custodia</div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex justify-content-between align-items-center small">Equipos en Custodia Actual<span class="badge bg-primary rounded-pill"><?= count($mis_activos) ?></span></div>
                    <div class="list-group-item d-flex justify-content-between align-items-center small">Insumos Solicitados<span class="badge bg-warning text-dark rounded-pill"><?= count($mis_consumibles) ?></span></div>
                </div>
            </div>
            
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold text-dark small text-uppercase">Últimas Salidas de Almacén</div>
                <div class="card-body p-0">
                    <?php if(empty($mis_consumibles)): ?>
                        <div class="p-3 text-center text-muted small">No hay entregas registradas.</div>
                    <?php else: ?>
                        <ul class="list-group list-group-flush small">
                            <?php foreach($mis_consumibles as $con): ?>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold"><?= htmlspecialchars($con['nombre']) ?></span>
                                    <span class="badge bg-light text-dark border"><?= $con['cantidad'] ?></span>
                                </div>
                                <div class="text-muted" style="font-size: 0.7rem;"><?= date('d/m/Y', strtotime($con['fecha_movimiento'])) ?></div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white p-0">
                    <ul class="nav nav-tabs" id="myTab" role="tablist">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-activos">CUSTODIA ACTUAL</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-historial">HISTÓRICO GENERAL</button></li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab-activos">
                            <?php if(empty($mis_activos)): ?>
                                <div class="alert alert-light text-center border-dashed py-5">Sin equipos asignados actualmente.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle small">
                                        <thead class="table-light"><tr><th>Activo / QR</th><th>Marca/Modelo</th><th>Fecha Entrega</th><th class="text-end">Ficha</th></tr></thead>
                                        <tbody>
                                            <?php foreach($mis_activos as $a): ?>
                                            <tr>
                                                <td><span class="fw-bold"><?= htmlspecialchars($a['nombre']) ?></span><br><span class="badge bg-dark"><?= $a['qr_code'] ?></span></td>
                                                <td><?= htmlspecialchars($a['marca']) ?> <?= htmlspecialchars($a['modelo']) ?></td>
                                                <td><?= date('d/m/Y', strtotime($a['fecha_entrega'])) ?></td>
                                                <td class="text-end">
                                                    <a href="ver_detalle.php?id=<?= $a['qr_code'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="tab-pane fade" id="tab-historial">
                            <div class="table-responsive">
                                <table class="table table-sm table-striped small">
                                    <thead class="table-light"><tr><th>Fecha</th><th>Movimiento</th><th>Equipo</th><th>Observaciones</th></tr></thead>
                                    <tbody>
                                        <?php foreach($historial_general as $h): ?>
                                        <tr>
                                            <td><?= date('d/m/Y', strtotime($h['fecha_entrega'])) ?></td>
                                            <td><span class="badge bg-success-subtle text-success border border-success-subtle">ASIGNACIÓN</span></td>
                                            <td><strong><?= htmlspecialchars($h['nombre']) ?></strong> (<?= $h['qr_code'] ?>)</td>
                                            <td class="text-muted small"><?= htmlspecialchars($h['observaciones']) ?></td>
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
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>