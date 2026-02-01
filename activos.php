<?php
// activos.php - Versión Maestra Corregida Técnicamente
session_start();
require 'config.php';

// Bypass de identidad para Hosting
$nombre_usuario = $_SESSION['user_nombre'] ?? 'Administrador';

$ESTADOS_MAPA = [
    'Disponible' => 'bg-success text-white',
    'Asignado' => 'bg-primary text-white',
    'Mantenimiento' => 'bg-warning text-dark',
    'Fuera de Servicio' => 'bg-secondary text-white',
    'Operativo' => 'bg-success text-white',
    'Dañado' => 'bg-danger text-white'
];

// --- CARGA DE LISTAS DINÁMICAS ---
$sedes_db = $pdo->query("SELECT * FROM sedes ORDER BY nombre_sede ASC")->fetchAll();
$deptos_db = $pdo->query("SELECT * FROM departamentos ORDER BY nombre_depto ASC")->fetchAll();
$cats_db = $pdo->query("SELECT * FROM categorias ORDER BY nombre_categoria ASC")->fetchAll();

// --- PROCESO DE GUARDADO ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_activo'])) {
    $qr = "TIC-" . date("Y") . "-" . strtoupper(substr(md5(uniqid()), 0, 6));
    
    $nombre_final = trim($_POST['nombre'] ?? '');
    if (empty($nombre_final)) {
        $nombre_final = $_POST['categoria'] . " " . $_POST['marca'] . " " . ($_POST['modelo'] ?? '');
    }

    try {
        $sql = "INSERT INTO activos (
            qr_code, nombre, marca, modelo, serial, 
            categoria, ubicacion_fisica, estado, id_sede, departamento,
            cpu, memoria, disco_duro, sistema_operativo, 
            tamano_monitor, tipo_cable, cantidad_puertos, velocidad_puertos, 
            fecha_ingreso, fecha_compra
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURDATE())";
        
        $stmt = $pdo->prepare($sql);
        
        // CORRECCIÓN TÉCNICA: Validar que campos numéricos vacíos se envíen como NULL y no como ''
        $stmt->execute([
            $qr, 
            strtoupper($nombre_final), 
            strtoupper($_POST['marca']), 
            strtoupper($_POST['modelo'] ?? ''), 
            strtoupper($_POST['serial']), 
            $_POST['categoria'], 
            $_POST['ubicacion_fisica'], 
            $_POST['estado'] ?? 'Disponible',
            $_POST['id_sede'], 
            $_POST['departamento'],
            (!empty($_POST['cpu'])) ? $_POST['cpu'] : null, 
            (!empty($_POST['memoria'])) ? $_POST['memoria'] : null, 
            (!empty($_POST['disco_duro'])) ? $_POST['disco_duro'] : null, 
            (!empty($_POST['sistema_operativo'])) ? $_POST['sistema_operativo'] : null, 
            (!empty($_POST['tamano_monitor'])) ? $_POST['tamano_monitor'] : null, 
            (!empty($_POST['tipo_cable'])) ? $_POST['tipo_cable'] : null, 
            (isset($_POST['cantidad_puertos']) && $_POST['cantidad_puertos'] !== '') ? $_POST['cantidad_puertos'] : null, 
            (!empty($_POST['velocidad_puertos'])) ? $_POST['velocidad_puertos'] : null
        ]);
        
        $_SESSION['mensaje'] = "✅ Activo guardado: $qr";
    } catch (Exception $e) { $_SESSION['error'] = "❌ Error: " . $e->getMessage(); }
    header("Location: activos.php"); exit;
}

$activos = $pdo->query("SELECT a.*, s.nombre_sede FROM activos a LEFT JOIN sedes s ON a.id_sede = s.id_sede ORDER BY a.id_activo DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario TIC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .bloque-oculto { display: none; background-color: #f8f9fa; border-left: 4px solid #0d6efd; padding: 15px; margin-bottom: 15px; }
        .titulo-bloque { font-size: 0.8rem; font-weight: bold; color: #0d6efd; text-transform: uppercase; display: block; margin-bottom: 10px; }
    </style>
</head>
<body class="bg-light text-start">

<nav class="navbar navbar-dark bg-primary p-3 mb-4 shadow position-relative">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-box-seam me-2"></i>INVENTARIO DE ACTIVOS</span>
        <div class="d-flex align-items-center gap-3">
            <a href="index.php" class="btn btn-light btn-sm fw-bold text-primary shadow-sm"><i class="bi bi-grid-fill me-1"></i> Dashboard</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4">
    <?php if(isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-success shadow-sm fw-bold mb-4"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger shadow-sm fw-bold mb-4"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-3">
            <div class="card p-3 shadow-sm border-0 mb-4 sticky-top" style="top: 20px; z-index: 1;">
                <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">Registrar Nuevo Activo</h6>
                <form method="POST" id="formActivo">
                    
                    <label class="small fw-bold">1. Categoría</label>
                    <div class="mb-3">
                        <select name="categoria" id="categoriaSelect" class="form-select border-primary fw-bold" required onchange="mostrarCamposDinamicos()">
                            <option value="">Seleccione...</option>
                            <?php foreach($cats_db as $c): ?>
                                <option value="<?= $c['nombre_categoria'] ?>"><?= $c['nombre_categoria'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="div_nombre" style="display:none;">
                        <label class="small fw-bold text-primary">Nombre del Equipo (Hostname)</label>
                        <input type="text" name="nombre" id="input_nombre" class="form-control form-control-sm mb-2" placeholder="Ej: LAP-GERENCIA-01">
                    </div>

                    <div class="row g-1 mb-2">
                        <div class="col-6"><label class="small fw-bold">Marca</label><input type="text" name="marca" class="form-control form-control-sm" placeholder="Marca" required></div>
                        <div class="col-6"><label class="small fw-bold">Modelo</label><input type="text" name="modelo" class="form-control form-control-sm" placeholder="Modelo"></div>
                    </div>

                    <label class="small fw-bold">Serial (S/N)</label>
                    <input type="text" name="serial" class="form-control form-control-sm mb-2" required>

                    <label class="small fw-bold text-danger">Sede</label>
                    <select name="id_sede" class="form-select form-select-sm mb-2 border-danger" required>
                        <option value="">Seleccione Sede...</option>
                        <?php foreach($sedes_db as $s): ?>
                            <option value="<?= $s['id_sede'] ?>"><?= $s['nombre_sede'] ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="small fw-bold text-info">Departamento</label>
                    <select name="departamento" class="form-select form-select-sm mb-2 border-info" required>
                        <option value="">Seleccione...</option>
                        <?php foreach($deptos_db as $d): ?>
                            <option value="<?= $d['nombre_depto'] ?>"><?= $d['nombre_depto'] ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="small fw-bold">Ubicación Física</label>
                    <input type="text" name="ubicacion_fisica" class="form-control form-control-sm mb-3" placeholder="Ej: Piso 1, Oficina 3">
                    
                    <div id="bloque_computo" class="bloque-oculto">
                        <span class="titulo-bloque"><i class="bi bi-cpu"></i> Hardware</span>
                        <input type="text" name="cpu" class="form-control form-control-sm mb-1" placeholder="Procesador">
                        <input type="text" name="memoria" class="form-control form-control-sm mb-1" placeholder="RAM">
                        <input type="text" name="disco_duro" class="form-control form-control-sm mb-1" placeholder="Disco">
                        <input type="text" name="sistema_operativo" class="form-control form-control-sm" placeholder="SO">
                    </div>

                    <div id="bloque_monitor" class="bloque-oculto">
                        <span class="titulo-bloque"><i class="bi bi-display"></i> Pantalla</span>
                        <input type="text" name="tamano_monitor" class="form-control form-control-sm" placeholder="Pulgadas (Ej: 24&quot;)">
                    </div>

                    <div id="bloque_red" class="bloque-oculto">
                        <span class="titulo-bloque"><i class="bi bi-router"></i> Redes</span>
                        <input type="number" name="cantidad_puertos" class="form-control form-control-sm mb-1" placeholder="Cant. Puertos">
                        <input type="text" name="velocidad_puertos" class="form-control form-control-sm" placeholder="Velocidad (Ej: Giga)">
                    </div>

                    <div id="bloque_periferico" class="bloque-oculto">
                        <span class="titulo-bloque"><i class="bi bi-usb-plug"></i> Conectividad</span>
                        <select name="tipo_cable" class="form-select form-select-sm">
                            <option value="USB">USB</option>
                            <option value="Inalámbrico">Inalámbrico</option>
                            <option value="HDMI">HDMI</option>
                            <option value="VGA">VGA</option>
                        </select>
                    </div>
                    
                    <label class="small fw-bold mt-2">Estado Inicial</label>
                    <select name="estado" class="form-select form-select-sm mb-3" required>
                        <option value="Disponible">Disponible (En Stock)</option>
                        <option value="Operativo">Operativo</option>
                        <option value="Dañado">Dañado</option>
                        <option value="Mantenimiento">Mantenimiento</option>
                    </select>

                    <button type="submit" name="guardar_activo" class="btn btn-primary w-100 fw-bold shadow-sm py-2">GUARDAR ACTIVO</button>
                </form>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card p-4 shadow-sm border-0 mb-5">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>QR</th><th>Equipo / Serie</th><th>Sede</th><th>Ubic. Física</th><th>Estado</th><th class="text-center">Ver</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($activos as $a): $clase = $ESTADOS_MAPA[trim($a['estado'])] ?? 'bg-secondary'; ?>
                        <tr>
                            <td><button class="btn btn-dark btn-sm rounded-pill px-2 font-monospace" onclick="verQR('<?= $a['qr_code'] ?>','<?= $a['nombre'] ?>')"><?= $a['qr_code'] ?></button></td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($a['nombre']) ?></div>
                                <small class="text-muted"><?= $a['marca'] ?> <?= $a['modelo'] ?></small>
                            </td>
                            <td><span class="badge bg-light text-primary border border-primary"><?= $a['nombre_sede'] ?: 'N/A' ?></span></td>
                            <td><small><?= htmlspecialchars($a['ubicacion_fisica'] ?? '-') ?></small></td>
                            <td><span class="badge <?= $clase ?>"><?= $a['estado'] ?></span></td>
                            <td class="text-center">
                                <a href="ver_detalle.php?id=<?= $a['qr_code'] ?>" class="btn btn-primary btn-sm rounded-circle shadow-sm">
                                    <i class="bi bi-eye-fill"></i>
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

<script>
    function verQR(id,n){ /* Función QR original */ }
    
    function mostrarCamposDinamicos() {
        let cat = document.getElementById('categoriaSelect').value.toUpperCase();
        document.getElementById('div_nombre').style.display = 'none';
        document.getElementById('bloque_computo').style.display = 'none';
        document.getElementById('bloque_monitor').style.display = 'none';
        document.getElementById('bloque_red').style.display = 'none';
        document.getElementById('bloque_periferico').style.display = 'none';
        
        if (cat.includes('LAPTOP') || cat.includes('DESKTOP') || cat.includes('SERVIDOR') || cat.includes('ESCRITORIO')) {
            document.getElementById('bloque_computo').style.display = 'block';
            document.getElementById('div_nombre').style.display = 'block';
            document.getElementById('input_nombre').required = true;
        } else if (cat.includes('MONITOR')) {
            document.getElementById('bloque_monitor').style.display = 'block';
        } else if (cat.includes('SWITCH') || cat.includes('RED')) {
            document.getElementById('bloque_red').style.display = 'block';
        } else if (cat.includes('IMPRESORA') || cat.includes('PERIFÉRICO')) {
            document.getElementById('bloque_periferico').style.display = 'block';
        }
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>