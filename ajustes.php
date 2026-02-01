<?php
// ajustes.php - Gestión Maestra con Persistencia de Pestañas
require 'config.php';

// Bypass de identidad para el hosting
$nombre_usuario = $_SESSION['user_nombre'] ?? 'Administrador';

// --- LÓGICA DE PROCESAMIENTO ---

// 1. ELIMINACIÓN (GET)
if (isset($_GET['del_id']) && isset($_GET['type'])) {
    $id = $_GET['del_id']; $type = $_GET['type'];
    $tab_ref = "empresa";
    try {
        if ($type == 'sede') { $pdo->prepare("DELETE FROM sedes WHERE id_sede = ?")->execute([$id]); $tab_ref = "estructura"; }
        if ($type == 'depto') { $pdo->prepare("DELETE FROM departamentos WHERE id_depto = ?")->execute([$id]); $tab_ref = "estructura"; }
        if ($type == 'cat') { $pdo->prepare("DELETE FROM categorias WHERE id_categoria = ?")->execute([$id]); $tab_ref = "estructura"; }
        if ($type == 'user') { $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?")->execute([$id]); $tab_ref = "usuarios"; }
        $_SESSION['mensaje'] = "✅ Eliminado correctamente.";
    } catch (Exception $e) { $_SESSION['error'] = "❌ Error: Registro en uso."; }
    header("Location: ajustes.php?tab=" . $tab_ref); exit;
}

// 2. GUARDADO Y EDICIÓN (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Guardar Empresa
    if (isset($_POST['guardar_empresa'])) {
        $pdo->prepare("UPDATE configuracion SET nombre_empresa=?, rif=? WHERE id_config=1")
            ->execute([$_POST['nombre_e'], $_POST['rif_e']]);
        header("Location: ajustes.php?tab=empresa"); exit;
    }

    // Gestionar Sedes
    if (isset($_POST['add_sede'])) {
        $pdo->prepare("INSERT INTO sedes (nombre_sede, codigo_sede) VALUES (?, ?)")
            ->execute([strtoupper($_POST['nombre']), strtoupper($_POST['codigo'])]);
        header("Location: ajustes.php?tab=estructura"); exit;
    }

    // Gestionar Departamentos
    if (isset($_POST['add_depto'])) {
        $pdo->prepare("INSERT INTO departamentos (nombre_depto) VALUES (?)")
            ->execute([strtoupper($_POST['nombre'])]);
        header("Location: ajustes.php?tab=estructura"); exit;
    }

    // Gestionar Categorías
    if (isset($_POST['add_cat'])) {
        $pdo->prepare("INSERT INTO categorias (nombre_categoria) VALUES (?)")
            ->execute([strtoupper($_POST['nombre'])]);
        header("Location: ajustes.php?tab=estructura"); exit;
    }
    
    // Gestionar Usuarios
    if (isset($_POST['save_user'])) {
        if (!empty($_POST['id_u'])) {
            if (!empty($_POST['pass'])) {
                $pass = password_hash($_POST['pass'], PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE usuarios SET nombre=?, email=?, password=?, rol=? WHERE id_usuario=?")
                    ->execute([$_POST['nom'], $_POST['mail'], $pass, $_POST['rol'], $_POST['id_u']]);
            } else {
                $pdo->prepare("UPDATE usuarios SET nombre=?, email=?, rol=? WHERE id_usuario=?")
                    ->execute([$_POST['nom'], $_POST['mail'], $_POST['rol'], $_POST['id_u']]);
            }
        } else {
            $pass = password_hash($_POST['pass'], PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol, activo) VALUES (?, ?, ?, ?, 1)")
                ->execute([$_POST['nom'], $_POST['mail'], $pass, $_POST['rol']]);
        }
        header("Location: ajustes.php?tab=usuarios"); exit;
    }

    // Reset Maestro
    if (isset($_POST['confirmar_reset_maestro'])) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0; TRUNCATE activos; TRUNCATE asignaciones; TRUNCATE mantenimientos; SET FOREIGN_KEY_CHECKS = 1;");
        header("Location: ajustes.php?tab=reset"); exit;
    }
}

// Consultas y Tab Activa
$active_tab = $_GET['tab'] ?? 'empresa';
$sedes = $pdo->query("SELECT * FROM sedes ORDER BY nombre_sede ASC")->fetchAll();
$deptos = $pdo->query("SELECT * FROM departamentos ORDER BY nombre_depto ASC")->fetchAll();
$cats = $pdo->query("SELECT * FROM categorias ORDER BY nombre_categoria ASC")->fetchAll();
$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY rol ASC")->fetchAll();
$empresa = $pdo->query("SELECT * FROM configuracion WHERE id_config=1")->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración | Gestión TIC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --primary: #0d6efd; --bg: #f4f7f6; }
        body { background-color: var(--bg); font-family: 'Segoe UI', sans-serif; }
        .nav-pills .nav-link { color: #4a5568; font-weight: 500; border-radius: 8px; margin-bottom: 5px; text-align: left; }
        .nav-pills .nav-link.active { background-color: var(--primary); box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2); }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .scroll-list { max-height: 250px; overflow-y: auto; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark shadow-sm p-3 mb-4">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold text-uppercase"><i class="bi bi-gear-wide-connected me-2"></i> Administración del Sistema</span>
        <a href="index.php" class="btn btn-light btn-sm fw-bold border-0 shadow-sm">Dashboard</a>
    </div>
</nav>

<div class="container-fluid px-5 pb-5">
    <div class="row">
        <div class="col-md-2">
            <div class="nav flex-column nav-pills shadow-sm p-3 bg-white rounded-4" role="tablist">
                <button class="nav-link <?= $active_tab=='empresa'?'active':'' ?>" data-bs-toggle="pill" data-bs-target="#tab-empresa"><i class="bi bi-building me-2"></i> Empresa</button>
                <button class="nav-link <?= $active_tab=='estructura'?'active':'' ?>" data-bs-toggle="pill" data-bs-target="#tab-estructura"><i class="bi bi-diagram-3 me-2"></i> Estructura</button>
                <button class="nav-link <?= $active_tab=='usuarios'?'active':'' ?>" data-bs-toggle="pill" data-bs-target="#tab-usuarios"><i class="bi bi-people me-2"></i> Usuarios</button>
                <button class="nav-link text-danger <?= $active_tab=='reset'?'active':'' ?>" data-bs-toggle="pill" data-bs-target="#tab-reset"><i class="bi bi-trash3 me-2"></i> Limpieza</button>
            </div>
        </div>

        <div class="col-md-10">
            <div class="tab-content">
                
                <div class="tab-pane fade <?= $active_tab=='empresa'?'show active':'' ?>" id="tab-empresa">
                    <div class="card card-custom col-md-6 p-4">
                        <h6 class="fw-bold text-primary mb-3">Información de la Institución</h6>
                        <form method="POST">
                            <div class="mb-3"><label class="small fw-bold">Nombre</label><input type="text" name="nombre_e" class="form-control" value="<?= $empresa['nombre_empresa'] ?>"></div>
                            <div class="mb-3"><label class="small fw-bold">RIF</label><input type="text" name="rif_e" class="form-control" value="<?= $empresa['rif'] ?>"></div>
                            <button type="submit" name="guardar_empresa" class="btn btn-primary w-100 fw-bold shadow-sm">GUARDAR CAMBIOS</button>
                        </form>
                    </div>
                </div>

                <div class="tab-pane fade <?= $active_tab=='estructura'?'show active':'' ?>" id="tab-estructura">
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="card card-custom p-3 h-100">
                                <h6 class="fw-bold text-primary border-bottom pb-2">Sedes</h6>
                                <form method="POST" class="input-group mb-3">
                                    <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Nombre" required>
                                    <input type="text" name="codigo" class="form-control form-control-sm" placeholder="Cód" style="max-width:55px">
                                    <button type="submit" name="add_sede" class="btn btn-dark btn-sm"><i class="bi bi-plus"></i></button>
                                </form>
                                <div class="scroll-list small">
                                    <?php foreach($sedes as $s): ?>
                                    <div class="d-flex justify-content-between py-1 border-bottom">
                                        <span><?= $s['nombre_sede'] ?> (<?= $s['codigo_sede'] ?>)</span>
                                        <a href="ajustes.php?type=sede&del_id=<?= $s['id_sede'] ?>" class="text-danger" onclick="return confirm('¿Borrar?')"><i class="bi bi-trash"></i></a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card card-custom p-3 h-100">
                                <h6 class="fw-bold text-info border-bottom pb-2">Departamentos</h6>
                                <form method="POST" class="input-group mb-3">
                                    <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Nombre Depto" required>
                                    <button type="submit" name="add_depto" class="btn btn-info btn-sm text-white"><i class="bi bi-plus"></i></button>
                                </form>
                                <div class="scroll-list small">
                                    <?php foreach($deptos as $d): ?>
                                    <div class="d-flex justify-content-between py-1 border-bottom">
                                        <span><?= $d['nombre_depto'] ?></span>
                                        <a href="ajustes.php?type=depto&del_id=<?= $d['id_depto'] ?>" class="text-danger"><i class="bi bi-trash"></i></a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card card-custom p-3 h-100">
                                <h6 class="fw-bold text-warning border-bottom pb-2">Categorías Activos</h6>
                                <form method="POST" class="input-group mb-3">
                                    <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Categoría" required>
                                    <button type="submit" name="add_cat" class="btn btn-warning btn-sm fw-bold"><i class="bi bi-plus"></i></button>
                                </form>
                                <div class="scroll-list small">
                                    <?php foreach($cats as $c): ?>
                                    <div class="d-flex justify-content-between py-1 border-bottom">
                                        <span><?= $c['nombre_categoria'] ?></span>
                                        <a href="ajustes.php?type=cat&del_id=<?= $c['id_categoria'] ?>" class="text-danger"><i class="bi bi-trash"></i></a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade <?= $active_tab=='usuarios'?'show active':'' ?>" id="tab-usuarios">
                    <div class="card card-custom p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">Accesos de Usuarios</h6>
                            <button class="btn btn-primary btn-sm fw-bold shadow-sm" onclick="nuevoUsuario()">NUEVO USUARIO</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light fw-bold">
                                    <tr><th>Nombre</th><th>Email</th><th>Rol</th><th class="text-center">Acción</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach($usuarios as $u): ?>
                                    <tr>
                                        <td><strong><?= $u['nombre'] ?></strong></td>
                                        <td><?= $u['email'] ?></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border"><?= $u['rol'] ?></span></td>
                                        <td class="text-center">
                                            <button class="btn btn-sm text-primary border-0" onclick='editarUsuario(<?= json_encode($u) ?>)'><i class="bi bi-pencil-square"></i></button>
                                            <a href="ajustes.php?type=user&del_id=<?= $u['id_usuario'] ?>" class="text-danger ms-2"><i class="bi bi-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade <?= $active_tab=='reset'?'show active':'' ?>" id="tab-reset">
                    <div class="alert alert-danger p-4 rounded-4 shadow-sm border-0">
                        <h5 class="fw-bold"><i class="bi bi-exclamation-octagon-fill me-2"></i>Zona de Limpieza de Datos</h5>
                        <p>Esta acción eliminará todos los registros operativos del inventario. Úselo solo para mantenimiento mayor.</p>
                        <form method="POST">
                            <button type="submit" name="confirmar_reset_maestro" class="btn btn-danger fw-bold" onclick="return confirm('¿CONFIRMAR?')">EJECUTAR RESETEO</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>



<div class="modal fade" id="modalUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered px-3">
        <form method="POST" class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0"><h6 class="fw-bold">Gestión de Acceso</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body p-4">
                <input type="hidden" name="id_u" id="user_id">
                <div class="mb-3 small fw-bold">Nombre<input type="text" name="nom" id="user_nom" class="form-control" required></div>
                <div class="mb-3 small fw-bold">Email<input type="email" name="mail" id="user_mail" class="form-control" required></div>
                <div class="mb-3 small fw-bold">Clave (Opcional)<input type="password" name="pass" class="form-control"></div>
                <div class="mb-0 small fw-bold">Rol
                    <select name="rol" id="user_rol" class="form-select">
                        <option value="Super Admin">Super Admin</option>
                        <option value="Tecnico">Técnico</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0"><button type="submit" name="save_user" class="btn btn-primary w-100 fw-bold py-2 rounded-3">GUARDAR USUARIO</button></div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const modalUser = new bootstrap.Modal(document.getElementById('modalUser'));
    function nuevoUsuario() {
        document.getElementById('user_id').value = '';
        document.getElementById('user_nom').value = '';
        document.getElementById('user_mail').value = '';
        modalUser.show();
    }
    function editarUsuario(u) {
        document.getElementById('user_id').value = u.id_usuario;
        document.getElementById('user_nom').value = u.nombre;
        document.getElementById('user_mail').value = u.email;
        document.getElementById('user_rol').value = u.rol;
        modalUser.show();
    }
</script>
</body>
</html>