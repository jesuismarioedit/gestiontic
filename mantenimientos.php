<?php
// mantenimientos.php
session_start();
require 'config.php';

// Seguridad y Cache
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$readonly = false; 
$id_activo_retorno = $_GET['id_activo'] ?? null;
$qr_volver = null;
$nombre_activo_volver = "";

// --- 1. LÓGICA DE BOTÓN DE RETORNO ---
if ($id_activo_retorno) {
    $stmt_qr = $pdo->prepare("SELECT qr_code, nombre FROM activos WHERE id_activo = ?");
    $stmt_qr->execute([$id_activo_retorno]);
    $dato_activo = $stmt_qr->fetch(PDO::FETCH_ASSOC);
    if ($dato_activo) {
        $qr_volver = $dato_activo['qr_code'];
        $nombre_activo_volver = $dato_activo['nombre'];
    }
}

// --- 2. GUARDAR MANTENIMIENTO (MANUAL) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_mantenimiento'])) {
    try {
        $sql = "INSERT INTO mantenimientos (id_activo, tipo, descripcion, fecha_mantenimiento, costo, tecnico_responsable) VALUES (?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([
            $_POST['id_activo'], 
            $_POST['tipo'], 
            $_POST['descripcion'], 
            $_POST['fecha'], 
            $_POST['costo'], 
            $_SESSION['user_nombre'] ?? 'Usuario'
        ]);
        
        if($_POST['tipo'] == 'Correctivo') { 
            $pdo->prepare("UPDATE activos SET estado = 'En Reparación' WHERE id_activo = ?")->execute([$_POST['id_activo']]); 
        }
        $_SESSION['mensaje'] = "✅ Reporte guardado correctamente.";
    } catch (Exception $e) { $_SESSION['mensaje'] = "❌ Error: " . $e->getMessage(); }
    
    // Redirección inteligente
    if ($qr_volver) {
        header("Location: mantenimientos.php?id_activo=" . $_POST['id_activo']);
    } else {
        header("Location: mantenimientos.php");
    }
    exit;
}

// --- 3. PROGRAMAR TAREA (PLANIFICADOR) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['programar_tarea'])) {
    try {
        $pdo->prepare("INSERT INTO programacion_mantenimiento (id_activo, frecuencia_dias, proxima_fecha, titulo_tarea) VALUES (?, ?, ?, ?)")
            ->execute([$_POST['id_activo_prog'], $_POST['frecuencia'], $_POST['fecha_inicio'], $_POST['titulo_tarea']]);
        $_SESSION['mensaje'] = "✅ Tarea agendada correctamente.";
    } catch (Exception $e) { $_SESSION['mensaje'] = "❌ Error: " . $e->getMessage(); }
    header("Location: mantenimientos.php" . ($id_activo_retorno ? "?id_activo=$id_activo_retorno" : "")); 
    exit;
}

// --- 4. EJECUTAR TAREA (PLANIFICADOR) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ejecutar_tarea'])) {
    try {
        $pdo->beginTransaction();
        // Registrar en historial
        $pdo->prepare("INSERT INTO mantenimientos (id_activo, tipo, descripcion, fecha_mantenimiento, costo, tecnico_responsable) VALUES (?, 'Preventivo', ?, ?, ?, ?)")
            ->execute([
                $_POST['id_activo_hidden'], 
                $_POST['detalles_ejecucion'] . " (Tarea: " . $_POST['titulo_tarea_hidden'] . ")", 
                date('Y-m-d'), 
                $_POST['costo_ejecucion'], 
                $_SESSION['user_nombre'] ?? 'Usuario'
            ]);
        
        // Calcular próxima fecha
        $nueva_fecha = date('Y-m-d', strtotime("+".$_POST['frecuencia_hidden']." days")); 
        $pdo->prepare("UPDATE programacion_mantenimiento SET proxima_fecha = ? WHERE id_prog = ?")->execute([$nueva_fecha, $_POST['id_prog_hidden']]);
        
        $pdo->commit();
        $_SESSION['mensaje'] = "✅ Mantenimiento ejecutado y reprogramado.";
    } catch (Exception $e) { 
        $pdo->rollBack(); 
        $_SESSION['mensaje'] = "❌ Error: " . $e->getMessage(); 
    }
    header("Location: mantenimientos.php" . ($id_activo_retorno ? "?id_activo=$id_activo_retorno" : "")); 
    exit;
}

// CONSULTAS
$activos = $pdo->query("SELECT id_activo, nombre, qr_code FROM activos WHERE estado != 'De Baja' ORDER BY nombre ASC")->fetchAll();
$historial = $pdo->query("SELECT m.*, a.nombre as equipo, a.qr_code FROM mantenimientos m JOIN activos a ON m.id_activo = a.id_activo ORDER BY m.fecha_mantenimiento DESC LIMIT 50")->fetchAll();
$alertas = $pdo->query("SELECT p.*, a.nombre, a.qr_code, DATEDIFF(p.proxima_fecha, CURDATE()) as dias_restantes FROM programacion_mantenimiento p JOIN activos a ON p.id_activo = a.id_activo WHERE a.estado != 'De Baja' ORDER BY p.proxima_fecha ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mantenimiento TIC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .border-left-danger { border-left: 5px solid #dc3545; }
        .border-left-warning { border-left: 5px solid #ffc107; }
        .border-left-success { border-left: 5px solid #198754; background-color: #f8fff9; }
        .link-ficha { text-decoration: none; font-weight: bold; }
        .link-ficha:hover { text-decoration: underline; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-danger p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-tools me-2"></i>GESTIÓN DE MANTENIMIENTO</span>
        <div class="d-flex gap-2">
            <?php if($qr_volver): ?>
                <a href="ver_detalle.php?id=<?= $qr_volver ?>" class="btn btn-warning btn-sm fw-bold shadow-sm text-dark">
                    <i class="bi bi-arrow-left-circle me-2"></i>Volver a <?= htmlspecialchars($nombre_activo_volver) ?>
                </a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-dark btn-sm fw-bold">Dashboard</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <?php if(isset($_SESSION['mensaje'])): ?><div class="alert alert-success shadow-sm"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div><?php endif; ?>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm" id="pills-tab" role="tablist">
        <li class="nav-item"><button class="nav-link active fw-bold" id="tab-historial" data-bs-toggle="pill" data-bs-target="#pills-historial">BITÁCORA E HISTORIAL</button></li>
        <li class="nav-item">
            <button class="nav-link fw-bold text-danger" id="tab-planificador" data-bs-toggle="pill" data-bs-target="#pills-planificador">
                PLANIFICADOR 
                <?php 
                    $pendientes=0; foreach($alertas as $al) if($al['dias_restantes'] <= 7) $pendientes++; 
                    if($pendientes>0) echo "<span class='badge bg-danger ms-2'>$pendientes</span>"; 
                ?>
            </button>
        </li>
    </ul>

    <div class="tab-content">
        
        <div class="tab-pane fade show active" id="pills-historial">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card p-4 shadow-sm border-0 border-top border-danger border-4">
                        <h5 class="fw-bold mb-3">Registrar Falla / Mantenimiento</h5>
                        <form method="POST">
                            <div class="mb-3"><label class="small fw-bold">Activo</label>
                                <select name="id_activo" class="form-select" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach($activos as $a): ?>
                                        <option value="<?= $a['id_activo'] ?>" <?= ($id_activo_retorno == $a['id_activo']) ? 'selected' : '' ?>>
                                            <?= $a['qr_code'] ?> - <?= $a['nombre'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3"><label class="small fw-bold">Tipo</label><select name="tipo" class="form-select"><option value="Correctivo">Correctivo (Falla)</option><option value="Preventivo">Preventivo</option><option value="Mejora">Mejora</option></select></div>
                            <div class="mb-3"><label class="small fw-bold">Fecha</label><input type="date" name="fecha" value="<?= date('Y-m-d') ?>" class="form-control"></div>
                            <div class="mb-3"><label class="small fw-bold">Descripción</label><textarea name="descripcion" class="form-control" rows="3" required placeholder="Detalle el problema o trabajo realizado..."></textarea></div>
                            <div class="mb-3"><label class="small fw-bold">Costo ($)</label><input type="number" name="costo" step="0.01" class="form-control" value="0.00"></div>
                            <button type="submit" name="guardar_mantenimiento" class="btn btn-danger w-100 fw-bold">GUARDAR REPORTE</button>
                        </form>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Historial Reciente</h5>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light"><tr><th>Fecha</th><th>Activo</th><th>Detalle</th><th>Costo</th><th>Ver</th></tr></thead>
                                <tbody>
                                    <?php foreach($historial as $h): ?>
                                    <tr>
                                        <td class="small fw-bold"><?= date('d/m/Y', strtotime($h['fecha_mantenimiento'])) ?></td>
                                        <td><strong><?= $h['equipo'] ?></strong><br><small class="text-muted"><?= $h['qr_code'] ?></small></td>
                                        <td class="small text-truncate" style="max-width: 200px;"><?= $h['descripcion'] ?></td>
                                        <td class="fw-bold">$<?= number_format($h['costo'], 2) ?></td>
                                        <td><a href="ver_detalle.php?id=<?= $h['qr_code'] ?>" class="btn btn-outline-dark btn-sm rounded-circle"><i class="bi bi-eye-fill"></i></a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="pills-planificador">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card p-4 shadow-sm border-0 bg-white">
                        <h6 class="fw-bold text-primary mb-3">Programar Tarea Recurrente</h6>
                        <form method="POST">
                            <div class="mb-2"><label class="small fw-bold">Activo</label>
                                <select name="id_activo_prog" class="form-select form-select-sm" required>
                                    <?php foreach($activos as $a): ?>
                                        <option value="<?= $a['id_activo'] ?>" <?= ($id_activo_retorno == $a['id_activo']) ? 'selected' : '' ?>>
                                            <?= $a['qr_code'] ?> - <?= $a['nombre'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2"><label class="small fw-bold">Tarea</label><input type="text" name="titulo_tarea" class="form-control form-control-sm" placeholder="Ej: Limpieza interna" required></div>
                            <div class="mb-2"><label class="small fw-bold">Frecuencia</label><select name="frecuencia" class="form-select form-select-sm"><option value="30">Mensual</option><option value="90">Trimestral</option><option value="180">Semestral</option><option value="365">Anual</option></select></div>
                            <div class="mb-3"><label class="small fw-bold">Próxima Fecha</label><input type="date" name="fecha_inicio" class="form-control form-control-sm" required></div>
                            <button type="submit" name="programar_tarea" class="btn btn-primary w-100 fw-bold btn-sm">AGENDAR</button>
                        </form>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card p-0 shadow-sm border-0">
                        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between">
                            <span>📅 TAREAS PENDIENTES</span>
                            <span class="badge bg-danger"><?= $pendientes ?> URGENTES</span>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach($alertas as $al): 
                                $es_pendiente = ($al['dias_restantes'] <= 7);
                                $class_borde = $es_pendiente ? ($al['dias_restantes'] < 0 ? "border-left-danger" : "border-left-warning") : "border-left-success";
                                $texto_dias = $es_pendiente ? ($al['dias_restantes'] < 0 ? "VENCIDO hace ".abs($al['dias_restantes'])." días" : "Vence en ".$al['dias_restantes']." días") : "Programado: " . date('d/m/Y', strtotime($al['proxima_fecha']));
                            ?>
                            <div class="list-group-item p-3 <?= $class_borde ?>">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1 fw-bold"><?= $al['titulo_tarea'] ?> <a href="ver_detalle.php?id=<?= $al['qr_code'] ?>" class="badge bg-light text-primary border ms-2 link-ficha text-decoration-none"><?= $al['qr_code'] ?></a></h6>
                                        <small class="text-muted"><?= $al['nombre'] ?></small>
                                        <div class="text-muted small fst-italic mt-1 <?= $es_pendiente ? 'text-danger fw-bold':'' ?>"><?= $texto_dias ?></div>
                                    </div>
                                    
                                    <?php if($es_pendiente): ?>
                                        <button class="btn btn-danger btn-sm fw-bold shadow-sm" onclick='abrirModalEjecucion(<?= json_encode($al) ?>)'><i class="bi bi-check2-square me-1"></i> EJECUTAR</button>
                                    <?php else: ?>
                                        <button class="btn btn-outline-success btn-sm disabled" style="opacity: 0.7;">EN ESPERA</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if(empty($alertas)): ?><div class="p-3 text-center text-muted">No hay tareas programadas.</div><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEjecucion" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Registrar Ejecución</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_prog_hidden" id="id_prog_hidden">
                <input type="hidden" name="id_activo_hidden" id="id_activo_hidden">
                <input type="hidden" name="titulo_tarea_hidden" id="titulo_tarea_hidden">
                <input type="hidden" name="frecuencia_hidden" id="frecuencia_hidden">
                
                <p>Confirmar ejecución de: <strong id="lbl_tarea"></strong></p>
                <div class="mb-3"><label class="small fw-bold">Detalles / Observaciones</label><textarea name="detalles_ejecucion" class="form-control" rows="2" required>Mantenimiento preventivo realizado según programa.</textarea></div>
                <div class="mb-3"><label class="small fw-bold">Costo ($)</label><input type="number" name="costo_ejecucion" class="form-control" value="0.00" step="0.01"></div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="ejecutar_tarea" class="btn btn-success fw-bold w-100">CONFIRMAR Y REPROGRAMAR</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function abrirModalEjecucion(data) {
        document.getElementById('id_prog_hidden').value = data.id_prog;
        document.getElementById('id_activo_hidden').value = data.id_activo;
        document.getElementById('titulo_tarea_hidden').value = data.titulo_tarea;
        document.getElementById('frecuencia_hidden').value = data.frecuencia_dias;
        document.getElementById('lbl_tarea').innerText = data.titulo_tarea;
        new bootstrap.Modal(document.getElementById('modalEjecucion')).show();
    }
</script>
</body>
</html>