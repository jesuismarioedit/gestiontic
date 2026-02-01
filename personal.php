<?php
// personal.php - Gestión de Personal con Edición Integrada
require 'config.php';

$nombre_usuario = $_SESSION['user_nombre'] ?? 'Administrador';

// --- LÓGICA DE PROCESAMIENTO ---

// 1. Eliminar Empleado
if (isset($_GET['del_id'])) {
    try {
        $pdo->prepare("DELETE FROM empleados WHERE id_empleado = ?")->execute([$_GET['del_id']]);
        $_SESSION['mensaje'] = "✅ Empleado eliminado.";
    } catch (Exception $e) { $_SESSION['error'] = "❌ No se puede eliminar: Tiene activos asignados."; }
    header("Location: personal.php"); exit;
}

// 2. Guardar o Actualizar Empleado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_empleado'])) {
    $nombre = strtoupper($_POST['nombre']);
    $cedula = $_POST['cedula'];
    $cargo = strtoupper($_POST['cargo']);
    $depto = $_POST['departamento'];
    $email = $_POST['email'];
    $id_emp = $_POST['id_empleado'] ?? '';

    try {
        if (!empty($id_emp)) {
            // EDITAR
            $sql = "UPDATE empleados SET nombre=?, cedula=?, cargo=?, departamento=?, email=? WHERE id_empleado=?";
            $pdo->prepare($sql)->execute([$nombre, $cedula, $cargo, $depto, $email, $id_emp]);
            $_SESSION['mensaje'] = "✅ Datos actualizados.";
        } else {
            // NUEVO
            $sql = "INSERT INTO empleados (nombre, cedula, cargo, departamento, email, estado) VALUES (?, ?, ?, ?, ?, 'Activo')";
            $pdo->prepare($sql)->execute([$nombre, $cedula, $cargo, $depto, $email]);
            $_SESSION['mensaje'] = "✅ Empleado registrado.";
        }
    } catch (Exception $e) { $_SESSION['error'] = "❌ Error: " . $e->getMessage(); }
    header("Location: personal.php"); exit;
}

// Consultas
$deptos_db = $pdo->query("SELECT * FROM departamentos ORDER BY nombre_depto ASC")->fetchAll();
$empleados = $pdo->query("SELECT * FROM empleados ORDER BY nombre ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Personal | Gestión TIC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-secondary p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-people-fill me-2"></i>DIRECTORIO DE PERSONAL</span>
        <a href="index.php" class="btn btn-light btn-sm fw-bold">Dashboard</a>
    </div>
</nav>

<div class="container-fluid px-4">
    <?php if(isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-success fw-bold"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-3">
            <div class="card p-3 shadow-sm border-0 sticky-top" style="top: 20px;">
                <h6 class="fw-bold text-secondary mb-3 border-bottom pb-2">Registrar / Editar Empleado</h6>
                <form method="POST" id="formEmpleado">
                    <input type="hidden" name="id_empleado" id="id_empleado">
                    <div class="mb-2"><label class="small fw-bold">Nombre</label><input type="text" name="nombre" id="nombre" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="small fw-bold">Cédula</label><input type="text" name="cedula" id="cedula" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="small fw-bold">Cargo</label><input type="text" name="cargo" id="cargo" class="form-control form-control-sm"></div>
                    <div class="mb-2">
                        <label class="small fw-bold text-primary">Departamento</label>
                        <select name="departamento" id="departamento" class="form-select form-select-sm" required>
                            <option value="">Seleccione...</option>
                            <?php foreach($deptos_db as $d): ?>
                                <option value="<?= $d['nombre_depto'] ?>"><?= $d['nombre_depto'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="small fw-bold">Email</label><input type="email" name="email" id="email" class="form-control form-control-sm"></div>
                    <button type="submit" name="guardar_empleado" class="btn btn-secondary w-100 fw-bold">GUARDAR CAMBIOS</button>
                    <button type="button" onclick="resetForm()" class="btn btn-link btn-sm w-100 mt-2 text-decoration-none text-muted">Limpiar Formulario</button>
                </form>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card p-4 shadow-sm border-0">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Nombre</th><th>Cédula</th><th>Cargo</th><th>Departamento</th><th class="text-center">Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($empleados as $e): ?>
                        <tr>
                            <td><strong><?= $e['nombre'] ?></strong></td>
                            <td><?= $e['cedula'] ?></td>
                            <td><?= $e['cargo'] ?></td>
                            <td><span class="badge bg-info text-dark"><?= $e['departamento'] ?></span></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-warning border-0" onclick='editarEmp(<?= json_encode($e) ?>)'><i class="bi bi-pencil-square"></i></button>
                                <a href="personal.php?del_id=<?= $e['id_empleado'] ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('¿Eliminar empleado?')"><i class="bi bi-trash"></i></a>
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
    function editarEmp(e) {
        document.getElementById('id_empleado').value = e.id_empleado;
        document.getElementById('nombre').value = e.nombre;
        document.getElementById('cedula').value = e.cedula;
        document.getElementById('cargo').value = e.cargo;
        document.getElementById('departamento').value = e.departamento;
        document.getElementById('email').value = e.email;
        window.scrollTo(0,0);
    }
    function resetForm() {
        document.getElementById('formEmpleado').reset();
        document.getElementById('id_empleado').value = '';
    }
</script>
</body>
</html>