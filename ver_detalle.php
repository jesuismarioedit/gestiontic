<?php
// ver_detalle.php
session_start();
require 'config.php';

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
if (!isset($_GET['id'])) { header("Location: activos.php"); exit; }

$qr_code = $_GET['id'];
$mensaje = "";

// --- LÓGICA DE RETORNO INTELIGENTE ---
$origen = $_GET['src'] ?? '';
$id_origen = $_GET['id_src'] ?? '';
$link_volver = "activos.php";
$texto_volver = "Volver al Listado";
$class_volver = "btn-light text-primary";

// Si venimos del perfil de un empleado
if ($origen == 'emp' && !empty($id_origen)) {
    // Obtenemos el nombre del empleado para ponerlo en el botón
    $stmt_e = $pdo->prepare("SELECT nombre FROM empleados WHERE id_empleado = ?");
    $stmt_e->execute([$id_origen]);
    $nombre_emp = $stmt_e->fetchColumn();
    
    if ($nombre_emp) {
        $link_volver = "ver_empleado.php?id=" . $id_origen;
        $texto_volver = "Volver a " . explode(' ', $nombre_emp)[0]; // Solo primer nombre para que no sea largo
        $class_volver = "btn-warning text-dark"; // Color diferente para destacar
    }
}

// --- ACCIONES (BAJA, ACTUALIZAR) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dar_baja_activo'])) {
    try {
        $pdo->prepare("UPDATE activos SET estado = 'De Baja', ubicacion = 'Almacén de Bajas' WHERE qr_code = ?")->execute([$qr_code]);
        $_SESSION['mensaje'] = "📉 Activo dado de baja.";
        header("Location: activos.php"); exit;
    } catch (Exception $e) { $mensaje = "❌ Error: " . $e->getMessage(); }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_activo'])) {
    try {
        $sql = "UPDATE activos SET nombre=?, marca=?, modelo=?, serial=?, estado=?, ubicacion_fisica=?, id_sede=?, cpu=?, memoria=?, disco_duro=?, sistema_operativo=?, tamano_monitor=?, tipo_cable=?, cantidad_puertos=?, velocidad_puertos=?, fecha_ingreso=? WHERE qr_code=?";
        $pdo->prepare($sql)->execute([
            $_POST['nombre'], $_POST['marca'], $_POST['modelo'], $_POST['serial'], $_POST['estado'], $_POST['ubicacion_fisica'], $_POST['id_sede'],
            $_POST['cpu']??null, $_POST['memoria']??null, $_POST['disco_duro']??null, $_POST['sistema_operativo']??null, $_POST['tamano_monitor']??null, $_POST['tipo_cable']??null, $_POST['cantidad_puertos']??null, $_POST['velocidad_puertos']??null, $_POST['fecha_ingreso'], $qr_code
        ]);
        $mensaje = "✅ Datos actualizados.";
    } catch (Exception $e) { $mensaje = "❌ Error: " . $e->getMessage(); }
}

// CONSULTAS
$stmt = $pdo->prepare("SELECT a.*, s.codigo_sede, s.nombre_sede FROM activos a LEFT JOIN sedes s ON a.id_sede = s.id_sede WHERE a.qr_code = ?");
$stmt->execute([$qr_code]);
$activo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activo) { echo "<div class='alert alert-danger m-5'>Activo no encontrado. <a href='activos.php'>Volver</a></div>"; exit; }

$sedes = $pdo->query("SELECT * FROM sedes")->fetchAll();
$historial_mant = $pdo->prepare("SELECT fecha_mantenimiento as fecha, 'Mantenimiento' as tipo, descripcion as detalle, tecnico_responsable as usuario FROM mantenimientos WHERE id_activo = ?"); $historial_mant->execute([$activo['id_activo']]);
$registros_mant = $historial_mant->fetchAll(PDO::FETCH_ASSOC);
$historial_asig = $pdo->prepare("SELECT fecha_entrega as fecha, 'Asignación' as tipo, observaciones as detalle, e.nombre as usuario FROM asignaciones asig JOIN empleados e ON asig.id_empleado = e.id_empleado WHERE id_activo = ?"); $historial_asig->execute([$activo['id_activo']]);
$registros_asig = $historial_asig->fetchAll(PDO::FETCH_ASSOC);
$historial = array_merge($registros_mant, $registros_asig);
usort($historial, function($a, $b) { return strtotime($b['fecha']) - strtotime($a['fecha']); });

$cat = $activo['categoria'];
$es_computo = in_array($cat, ['Laptop', 'Desktop', 'Servidor']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Hoja de Vida - <?= $qr_code ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>.nav-tabs .nav-link.active { border-top: 3px solid #0d6efd; font-weight: bold; color: #0d6efd; } .card-kpi { border-left: 4px solid; }</style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-file-earmark-medical me-2"></i>HOJA DE VIDA DEL ACTIVO</span>
        
        <a href="<?= $link_volver ?>" class="btn btn-sm fw-bold <?= $class_volver ?>">
            <i class="bi bi-arrow-left me-1"></i><?= $texto_volver ?>
        </a>
    </div>
</nav>

<div class="container mb-5">
    <?php if($mensaje): ?><div class="alert alert-success fw-bold text-center shadow-sm alert-dismissible fade show"><?= $mensaje ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="row mb-4">
        <div class="col-12 d-flex gap-2 flex-wrap align-items-center">
            <a href="asignaciones.php?id_activo=<?= $activo['id_activo'] ?>" class="btn btn-primary shadow-sm"><i class="bi bi-person-check-fill me-2"></i>Asignar</a>
            <a href="mantenimientos.php?id_activo=<?= $activo['id_activo'] ?>" class="btn btn-warning text-dark shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i>Falla</a>
            <?php if($es_computo): ?><a href="gestion_software.php?id=<?= $activo['id_activo'] ?>" class="btn btn-info text-white shadow-sm"><i class="bi bi-windows me-2"></i>Software</a><?php endif; ?>
            <button class="btn btn-outline-dark shadow-sm" onclick="window.print()"><i class="bi bi-printer me-2"></i>Imprimir</button>
            <form method="POST" class="ms-auto" onsubmit="return confirm('¿DAR DE BAJA este equipo?');"><input type="hidden" name="dar_baja_activo" value="1"><button type="submit" class="btn btn-danger shadow-sm"><i class="bi bi-archive-fill me-2"></i>Baja</button></form>
        </div>
    </div>

    <div class="row mb-4 g-3">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 card-kpi border-primary h-100 p-3">
                <div class="text-center"><div id="qrcode" class="d-flex justify-content-center mb-2"></div><div class="fw-bold font-monospace text-primary fs-5"><?= $activo['qr_code'] ?></div></div>
            </div>
        </div>
        <div class="col-md-9">
            <div class="card shadow-sm border-0 h-100 bg-white p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div><h3 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($activo['nombre']) ?></h3><span class="badge bg-secondary fs-6 me-1"><?= $activo['categoria'] ?></span><span class="badge bg-dark fs-6"><?= htmlspecialchars($activo['marca'] . ' ' . $activo['modelo']) ?></span></div>
                    <div class="text-end"><span class="badge bg-<?= $activo['estado'] == 'Operativo' ? 'success' : ($activo['estado'] == 'Asignado' ? 'primary' : 'warning') ?> fs-5 px-4 py-2 rounded-pill"><?= strtoupper($activo['estado']) ?></span></div>
                </div>
                <hr>
                <div class="row mt-3">
                    <div class="col-md-4"><small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Ubicación Física</small><div class="text-danger fw-bold"><i class="bi bi-geo-alt-fill me-1"></i><?= htmlspecialchars($activo['ubicacion_fisica'] ?: 'No definida') ?></div></div>
                    <div class="col-md-4"><small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Sede</small><div class="fw-bold"><?= $activo['codigo_sede'] ?></div></div>
                    <div class="col-md-4"><small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Fecha Ingreso</small><div class="fw-bold"><?= date('d/m/Y', strtotime($activo['fecha_ingreso'])) ?></div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom-0 pb-0">
            <ul class="nav nav-tabs card-header-tabs" id="myTab" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#ficha">Ficha Técnica</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#historial">Historial de Eventos</button></li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="ficha">
                    <form method="POST">
                        <h6 class="text-primary fw-bold mb-3 border-bottom pb-2">Información General</h6>
                        <div class="row g-3 mb-4">
                            <?php if($es_computo): ?><div class="col-md-6"><label class="small fw-bold text-primary">Hostname</label><input type="text" name="nombre" class="form-control fw-bold" value="<?= htmlspecialchars($activo['nombre']) ?>"></div><?php else: ?><input type="hidden" name="nombre" value="<?= htmlspecialchars($activo['nombre']) ?>"><?php endif; ?>
                            <div class="col-md-3"><label class="small fw-bold text-muted">Marca</label><input type="text" name="marca" class="form-control" value="<?= htmlspecialchars($activo['marca']) ?>"></div>
                            <div class="col-md-3"><label class="small fw-bold text-muted">Modelo</label><input type="text" name="modelo" class="form-control" value="<?= htmlspecialchars($activo['modelo']) ?>"></div>
                            <div class="col-md-4"><label class="small fw-bold text-muted">Serial</label><input type="text" name="serial" class="form-control" value="<?= htmlspecialchars($activo['serial']) ?>"></div>
                            <div class="col-md-4"><label class="small fw-bold text-muted">Ingreso</label><input type="date" name="fecha_ingreso" class="form-control" value="<?= $activo['fecha_ingreso'] ?>"></div>
                            <div class="col-md-4"><label class="small fw-bold text-muted">Sede</label><select name="id_sede" class="form-select"><?php foreach($sedes as $s): ?><option value="<?= $s['id_sede'] ?>" <?= ($activo['id_sede'] == $s['id_sede']) ? 'selected' : '' ?>><?= $s['codigo_sede'] ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-12"><label class="small fw-bold text-muted">Ubicación</label><input type="text" name="ubicacion_fisica" class="form-control" value="<?= htmlspecialchars($activo['ubicacion_fisica']) ?>"></div>
                        </div>
                        <?php if($es_computo): ?>
                            <h6 class="text-primary fw-bold mb-3 border-top pt-3">Hardware</h6>
                            <div class="row g-3 mb-4 bg-light p-3 rounded border">
                                <div class="col-md-3"><label class="small fw-bold">CPU</label><input type="text" name="cpu" class="form-control form-control-sm" value="<?= $activo['cpu'] ?>"></div>
                                <div class="col-md-3"><label class="small fw-bold">RAM</label><input type="text" name="memoria" class="form-control form-control-sm" value="<?= $activo['memoria'] ?>"></div>
                                <div class="col-md-3"><label class="small fw-bold">Disco</label><input type="text" name="disco_duro" class="form-control form-control-sm" value="<?= $activo['disco_duro'] ?>"></div>
                                <div class="col-md-3"><label class="small fw-bold">OS</label><input type="text" name="sistema_operativo" class="form-control form-control-sm" value="<?= $activo['sistema_operativo'] ?>"></div>
                            </div>
                        <?php endif; ?>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-6"><label class="small fw-bold text-muted">Estado</label><select name="estado" class="form-select bg-white text-dark fw-bold"><option value="Operativo" <?= $activo['estado'] == 'Operativo' ? 'selected' : '' ?>>Operativo</option><option value="Disponible" <?= $activo['estado'] == 'Disponible' ? 'selected' : '' ?>>Disponible</option><option value="En Reparación" <?= $activo['estado'] == 'En Reparación' ? 'selected' : '' ?>>En Reparación</option><option value="Dañado" <?= $activo['estado'] == 'Dañado' ? 'selected' : '' ?>>Dañado</option><option value="Asignado" <?= $activo['estado'] == 'Asignado' ? 'selected' : '' ?>>Asignado</option></select></div>
                            <div class="col-md-6 text-end"><button type="submit" name="actualizar_activo" class="btn btn-success fw-bold px-4 shadow-sm">Guardar Cambios</button></div>
                        </div>
                    </form>
                </div>
                <div class="tab-pane fade" id="historial">
                    <div class="list-group list-group-flush">
                        <?php if(count($historial) > 0): foreach($historial as $h): ?>
                            <div class="list-group-item px-0 py-3">
                                <div class="d-flex w-100 justify-content-between"><h6 class="mb-1 text-primary fw-bold"><?= $h['tipo'] ?></h6><small class="text-muted fw-bold"><?= date('d/m/Y', strtotime($h['fecha'])) ?></small></div>
                                <p class="mb-1 ms-3 ps-1 border-start border-2 ps-3"><?= $h['detalle'] ?></p><small class="text-muted ms-3 ps-3"><i class="bi bi-person-circle me-1"></i> <?= $h['usuario'] ?></small>
                            </div>
                        <?php endforeach; else: ?><div class="text-center p-5 text-muted">Sin historial.</div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>new QRCode(document.getElementById("qrcode"), { text: "http://192.168.1.60/gestiontic/ver_detalle.php?id=<?= $qr_code ?>", width: 140, height: 140 });</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>