<?php
// software.php
session_start();
require 'config.php';

// Seguridad
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

// --- CORRECCIÓN: Definimos la variable para evitar el error ---
$readonly = false; 

$id_activo_retorno = $_GET['id_activo'] ?? null;
$view_manage = $_GET['gestionar'] ?? null; 

// --- 1. CREAR NUEVO RECURSO ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_licencia']) && !$readonly) {
    try {
        $sql = "INSERT INTO software_licencias (nombre, proveedor, clave_producto, datos_acceso, tipo, categoria, cantidad_total, costo, fecha_compra, fecha_vencimiento) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([
            $_POST['nombre'], $_POST['proveedor'], $_POST['clave'], $_POST['datos_acceso'],
            $_POST['tipo'], $_POST['categoria'], $_POST['cantidad'], $_POST['costo'], 
            $_POST['fecha_compra'], $_POST['fecha_vencimiento']
        ]);
        $_SESSION['mensaje'] = "✅ Recurso registrado exitosamente.";
    } catch (Exception $e) { $_SESSION['mensaje'] = "❌ Error: " . $e->getMessage(); }
    header("Location: software.php"); exit;
}

// --- 2. EDITAR DATOS ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_licencia']) && !$readonly) {
    try {
        $sql = "UPDATE software_licencias SET nombre=?, proveedor=?, clave_producto=?, datos_acceso=?, categoria=?, cantidad_total=?, costo=?, fecha_vencimiento=? WHERE id_licencia=?";
        $pdo->prepare($sql)->execute([
            $_POST['nombre'], $_POST['proveedor'], $_POST['clave'], $_POST['datos_acceso'],
            $_POST['categoria'], $_POST['cantidad'], $_POST['costo'], $_POST['fecha_vencimiento'], 
            $_POST['id_licencia']
        ]);
        $_SESSION['mensaje'] = "✅ Información actualizada.";
    } catch (Exception $e) { $_SESSION['mensaje'] = "❌ Error al editar: " . $e->getMessage(); }
    header("Location: software.php?gestionar=" . $_POST['id_licencia']); exit;
}

// --- 3. ASIGNAR / VINCULAR A ACTIVO ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['asignar_licencia']) && !$readonly) {
    try {
        // Verificar cupos
        $stmt = $pdo->prepare("SELECT cantidad_total, (SELECT COUNT(*) FROM software_instalaciones WHERE id_licencia = ?) as usados FROM software_licencias WHERE id_licencia = ?");
        $stmt->execute([$_POST['id_licencia'], $_POST['id_licencia']]);
        $lic = $stmt->fetch();
        
        if ($lic['usados'] < $lic['cantidad_total']) {
            $pdo->prepare("INSERT INTO software_instalaciones (id_licencia, id_activo, fecha_instalacion) VALUES (?, ?, CURDATE())")->execute([$_POST['id_licencia'], $_POST['id_activo']]);
            $_SESSION['mensaje'] = "✅ Asignado correctamente.";
        } else { 
            $_SESSION['mensaje'] = "⚠️ No quedan cupos disponibles en esta licencia."; 
        }
    } catch (Exception $e) { $_SESSION['mensaje'] = "❌ Error de asignación: " . $e->getMessage(); }
    header("Location: software.php?gestionar=" . $_POST['id_licencia']); exit;
}

// --- 4. LIBERAR RECURSO ---
if (isset($_GET['liberar']) && isset($_GET['lic']) && !$readonly) {
    $pdo->prepare("DELETE FROM software_instalaciones WHERE id_instalacion = ?")->execute([$_GET['liberar']]);
    $_SESSION['mensaje'] = "♻️ Recurso liberado (desvinculado).";
    header("Location: software.php?gestionar=" . $_GET['lic']); exit;
}

// --- CONSULTAS GENERALES ---
$sql_gral = "SELECT l.*, (SELECT COUNT(*) FROM software_instalaciones WHERE id_licencia = l.id_licencia) as usados, DATEDIFF(l.fecha_vencimiento, CURDATE()) as dias_restantes FROM software_licencias l ORDER BY l.categoria ASC, l.nombre ASC";
$licencias = $pdo->query($sql_gral)->fetchAll();

$licencia_actual = null; 
$instalaciones = []; 
$activos_libres = [];

// Si estamos en modo "Gestionar", cargamos detalles
if ($view_manage) {
    $stmt = $pdo->prepare("SELECT * FROM software_licencias WHERE id_licencia = ?"); 
    $stmt->execute([$view_manage]); 
    $licencia_actual = $stmt->fetch();
    
    // Lista de donde está instalado
    $stmt_i = $pdo->prepare("SELECT i.id_instalacion, i.fecha_instalacion, a.nombre, a.qr_code, (SELECT e.nombre FROM asignaciones asig JOIN empleados e ON asig.id_empleado = e.id_empleado WHERE asig.id_activo = a.id_activo ORDER BY asig.fecha_entrega DESC LIMIT 1) as custodio FROM software_instalaciones i JOIN activos a ON i.id_activo = a.id_activo WHERE i.id_licencia = ?");
    $stmt_i->execute([$view_manage]); 
    $instalaciones = $stmt_i->fetchAll();
    
    // Lista de activos disponibles para asignar (que no tengan ya este software)
    $activos_libres = $pdo->query("SELECT id_activo, nombre, qr_code FROM activos WHERE id_activo NOT IN (SELECT id_activo FROM software_instalaciones WHERE id_licencia = $view_manage) ORDER BY nombre ASC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Recursos IT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .card-licencia { transition: transform 0.2s; border-left: 5px solid #0dcaf0; }
        .card-licencia:hover { transform: translateY(-5px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important; }
        .cat-software { border-left-color: #0dcaf0; } 
        .cat-infra { border-left-color: #6f42c1; } 
        .cat-web { border-left-color: #fd7e14; } 
        .cat-seguridad { border-left-color: #dc3545; }
        .vencido { background-color: #fff5f5; border: 1px solid #dc3545; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-info p-3 mb-4 shadow">
    <div class="container">
        <span class="navbar-brand fw-bold text-white"><i class="bi bi-cloud-check-fill me-2"></i>RECURSOS, NUBE Y LICENCIAS</span>
        <div>
            <?php if($id_activo_retorno): 
                $q = $pdo->prepare("SELECT qr_code FROM activos WHERE id_activo = ?"); 
                $q->execute([$id_activo_retorno]); 
                $qr_link = $q->fetchColumn(); 
            ?>
                <a href="ver_detalle.php?id=<?= $qr_link ?>" class="btn btn-warning btn-sm fw-bold shadow me-2">Volver a Ficha</a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-dark btn-sm fw-bold">Volver al Dashboard</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <?php if(isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-info shadow-sm"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <?php if(!$view_manage): ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-secondary">Mis Suscripciones y Recursos</h4>
        <?php if(!$readonly): ?>
            <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaLic">
                <i class="bi bi-plus-lg me-2"></i>REGISTRAR NUEVO
            </button>
        <?php endif; ?>
    </div>
    
    <div class="row g-4">
        <?php foreach($licencias as $l): 
            $porcentaje = ($l['cantidad_total'] > 0) ? ($l['usados'] / $l['cantidad_total']) * 100 : 0;
            
            // Colores por categoría
            $clase_card = "cat-software";
            if($l['categoria'] == 'Infraestructura (VPS/Nube)') $clase_card = "cat-infra";
            if($l['categoria'] == 'Dominios y Web') $clase_card = "cat-web";
            if($l['categoria'] == 'Seguridad / Antivirus') $clase_card = "cat-seguridad";
            
            $estado_venc = ($l['dias_restantes'] < 0) ? "vencido" : "";
        ?>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100 card-licencia <?= $clase_card ?> <?= $estado_venc ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="badge bg-secondary"><?= $l['categoria'] ?></span>
                        <?php if($l['dias_restantes'] < 0): ?>
                            <span class="badge bg-danger">VENCIDO</span>
                        <?php elseif($l['dias_restantes'] <= 30): ?>
                            <span class="badge bg-warning text-dark">Vence en <?= $l['dias_restantes'] ?> días</span>
                        <?php else: ?>
                            <span class="badge bg-success">Activo</span>
                        <?php endif; ?>
                    </div>
                    
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($l['nombre']) ?></h5>
                    <small class="text-muted d-block mb-3"><?= htmlspecialchars($l['proveedor']) ?></small>
                    
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small fw-bold mb-1">
                            <span>Ocupados: <?= $l['usados'] ?> / <?= $l['cantidad_total'] ?></span>
                            <span><?= round($porcentaje) ?>%</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-info" style="width: <?= $porcentaje ?>%"></div>
                        </div>
                    </div>
                    
                    <p class="small text-muted mb-1 text-truncate"><i class="bi bi-key me-1"></i> <?= htmlspecialchars($l['clave_producto']) ?></p>
                    <p class="small text-muted mb-3"><i class="bi bi-calendar-event me-1"></i> Fin: <?= date('d/m/Y', strtotime($l['fecha_vencimiento'])) ?></p>
                    
                    <a href="software.php?gestionar=<?= $l['id_licencia'] ?>" class="btn btn-outline-dark w-100 btn-sm fw-bold">ADMINISTRAR</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php else: ?>
    
    <div class="card shadow-sm border-0 mb-4 bg-dark text-white">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-0">Admin: <?= htmlspecialchars($licencia_actual['nombre']) ?></h4>
                <small class="opacity-75">Categoría: <?= $licencia_actual['categoria'] ?> | Total Cupos: <?= $licencia_actual['cantidad_total'] ?></small>
            </div>
            <div>
                <?php if(!$readonly): ?>
                    <button class="btn btn-warning btn-sm fw-bold me-2" onclick='editarDatos(<?= json_encode($licencia_actual) ?>)'>
                        <i class="bi bi-pencil-square"></i> EDITAR DATOS
                    </button>
                <?php endif; ?>
                <a href="software.php" class="btn btn-outline-light btn-sm">Volver</a>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card p-3 shadow-sm border-0 mb-3">
                <h6 class="fw-bold text-secondary border-bottom pb-2">Información</h6>
                <div class="mb-2"><small class="fw-bold">Proveedor:</small><br><?= htmlspecialchars($licencia_actual['proveedor']) ?></div>
                <div class="mb-2"><small class="fw-bold">Serial / Key:</small><br><code class="text-dark bg-light px-2 py-1 rounded"><?= htmlspecialchars($licencia_actual['clave_producto']) ?></code></div>
                <?php if($licencia_actual['datos_acceso']): ?>
                    <div class="mb-2"><small class="fw-bold">Datos Acceso:</small><br><small><?= htmlspecialchars($licencia_actual['datos_acceso']) ?></small></div>
                <?php endif; ?>
                <div class="mb-2"><small class="fw-bold">Costo Anual:</small><br>$<?= number_format($licencia_actual['costo'], 2) ?></div>
            </div>
            
            <?php if(!$readonly): ?>
            <div class="card p-4 shadow-sm border-0 bg-white border-top border-info border-4">
                <h6 class="fw-bold mb-3 text-info">Asignar / Vincular</h6>
                <?php if(count($instalaciones) < $licencia_actual['cantidad_total']): ?>
                    <form method="POST">
                        <input type="hidden" name="id_licencia" value="<?= $view_manage ?>">
                        <div class="mb-3">
                            <select name="id_activo" class="form-select" required>
                                <option value="">Buscar Activo...</option>
                                <?php foreach($activos_libres as $al): ?>
                                    <option value="<?= $al['id_activo'] ?>"><?= $al['qr_code'] ?> - <?= $al['nombre'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="asignar_licencia" class="btn btn-info w-100 fw-bold text-white">VINCULAR</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning text-center small"><strong>Límite de cupos alcanzado.</strong></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="col-md-8">
            <div class="card p-4 shadow-sm border-0">
                <h5 class="fw-bold mb-3">Asignaciones Activas</h5>
                <table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>Activo</th><th>Responsable Actual</th><th>Acción</th></tr></thead>
                    <tbody>
                        <?php foreach($instalaciones as $inst): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($inst['nombre']) ?></strong><br>
                                <span class="badge bg-light text-dark border"><?= $inst['qr_code'] ?></span>
                            </td>
                            <td>
                                <?php if($inst['custodio']): ?>
                                    <i class="bi bi-person-fill"></i> <?= $inst['custodio'] ?>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">-- Sin Asignar --</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if(!$readonly): ?>
                                    <a href="software.php?gestionar=<?= $view_manage ?>&liberar=<?= $inst['id_instalacion'] ?>&lic=<?= $view_manage ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('¿Desvincular este equipo de la licencia?')">
                                        <i class="bi bi-link-45deg"></i> Desvincular
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($instalaciones)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No hay equipos vinculados a esta licencia.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if(!$readonly): ?>
<div class="modal fade" id="modalNuevaLic" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Nuevo Recurso</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2"><label class="small fw-bold">Nombre</label><input type="text" name="nombre" class="form-control" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="small fw-bold">Categoría</label><select name="categoria" class="form-select"><option value="Seguridad / Antivirus">Antivirus / Seguridad</option><option value="Software">Software / Office</option><option value="Dominios y Web">Dominios / Hosting</option><option value="Infraestructura (VPS/Nube)">Infraestructura (VPS)</option></select></div>
                    <div class="col-6"><label class="small fw-bold">Tipo</label><select name="tipo" class="form-select"><option value="Nube/Suscripción">Nube (SaaS)</option><option value="Local/Instalable">Local</option></select></div>
                </div>
                <div class="mb-2"><label class="small fw-bold">Proveedor</label><input type="text" name="proveedor" class="form-control"></div>
                <div class="mb-2"><label class="small fw-bold">Serial / Key</label><input type="text" name="clave" class="form-control"></div>
                <div class="mb-2"><label class="small fw-bold">Datos Acceso</label><input type="text" name="datos_acceso" class="form-control"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="small fw-bold">Costo</label><input type="number" name="costo" class="form-control" step="0.01"></div>
                    <div class="col-6"><label class="small fw-bold">Cantidad</label><input type="number" name="cantidad" class="form-control" value="1" required></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="small fw-bold">Compra</label><input type="date" name="fecha_compra" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-6"><label class="small fw-bold">Vence</label><input type="date" name="fecha_vencimiento" class="form-control" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" name="crear_licencia" class="btn btn-primary w-100 fw-bold">GUARDAR</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title fw-bold">Actualizar Datos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_licencia" id="edit_id">
                <div class="mb-2"><label class="small fw-bold">Nombre</label><input type="text" name="nombre" id="edit_nombre" class="form-control" required></div>
                <div class="mb-2"><label class="small fw-bold">Categoría</label><select name="categoria" id="edit_cat" class="form-select"><option value="Seguridad / Antivirus">Antivirus / Seguridad</option><option value="Software">Software / Office</option><option value="Dominios y Web">Dominios / Hosting</option><option value="Infraestructura (VPS/Nube)">Infraestructura (VPS)</option></select></div>
                <div class="mb-2"><label class="small fw-bold">Proveedor</label><input type="text" name="proveedor" id="edit_prov" class="form-control"></div>
                <div class="mb-2"><label class="small fw-bold">Clave</label><input type="text" name="clave" id="edit_clave" class="form-control"></div>
                <div class="mb-2"><label class="small fw-bold">Datos Acceso</label><input type="text" name="datos_acceso" id="edit_datos" class="form-control"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="small fw-bold">Costo</label><input type="number" name="costo" id="edit_costo" class="form-control" step="0.01"></div>
                    <div class="col-6"><label class="small fw-bold">Cantidad</label><input type="number" name="cantidad" id="edit_cant" class="form-control" required></div>
                </div>
                <div class="mb-2"><label class="small fw-bold">Nueva Fecha Vencimiento</label><input type="date" name="fecha_vencimiento" id="edit_venc" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="submit" name="editar_licencia" class="btn btn-warning w-100 fw-bold">ACTUALIZAR DATOS</button></div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function editarDatos(data) {
        document.getElementById('edit_id').value = data.id_licencia;
        document.getElementById('edit_nombre').value = data.nombre;
        document.getElementById('edit_cat').value = data.categoria;
        document.getElementById('edit_prov').value = data.proveedor;
        document.getElementById('edit_clave').value = data.clave_producto;
        document.getElementById('edit_datos').value = data.datos_acceso;
        document.getElementById('edit_costo').value = data.costo;
        document.getElementById('edit_cant').value = data.cantidad_total;
        document.getElementById('edit_venc').value = data.fecha_vencimiento;
        new bootstrap.Modal(document.getElementById('modalEditar')).show();
    }
</script>
<?php endif; ?>
</body>
</html>