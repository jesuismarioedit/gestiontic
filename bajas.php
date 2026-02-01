<?php
// bajas.php - Lista de Equipos Desincorporados
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

// --- RESTAURAR ACTIVO (Si te equivocaste) ---
if (isset($_GET['restaurar'])) {
    $id_restaurar = $_GET['restaurar'];
    $pdo->prepare("UPDATE activos SET estado = 'Disponible', ubicacion = 'Stock' WHERE id_activo = ?")->execute([$id_restaurar]);
    $_SESSION['mensaje'] = "♻️ Activo restaurado al inventario principal.";
    header("Location: bajas.php"); exit;
}

// CONSULTA SOLO DE BAJAS
$bajas = $pdo->query("SELECT a.*, s.codigo_sede FROM activos a LEFT JOIN sedes s ON a.id_sede = s.id_sede WHERE a.estado = 'De Baja' ORDER BY a.id_activo DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Equipos de Baja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-secondary p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold"><i class="bi bi-archive-fill me-2"></i>EQUIPOS DESINCORPORADOS</span>
        <a href="activos.php" class="btn btn-light btn-sm fw-bold text-dark"><i class="bi bi-arrow-left me-1"></i>Volver al Inventario</a>
    </div>
</nav>

<div class="container">
    <?php if(isset($_SESSION['mensaje'])): ?><div class="alert alert-success fw-bold"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div><?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <?php if(empty($bajas)): ?>
                <div class="text-center p-5 text-muted">
                    <i class="bi bi-inbox fs-1"></i>
                    <p class="mt-2">No hay equipos dados de baja.</p>
                </div>
            <?php else: ?>
                <table class="table table-hover align-middle">
                    <thead class="table-secondary">
                        <tr>
                            <th>QR</th>
                            <th>Equipo</th>
                            <th>Serial</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($bajas as $b): ?>
                        <tr class="opacity-75">
                            <td class="fw-bold text-secondary"><?= $b['qr_code'] ?></td>
                            <td>
                                <span class="d-block fw-bold"><?= $b['nombre'] ?></span>
                                <small class="text-muted"><?= $b['marca'] ?> <?= $b['modelo'] ?></small>
                            </td>
                            <td><?= $b['serial'] ?></td>
                            <td><?= $b['fecha_ingreso'] ?></td>
                            <td>
                                <a href="ver_detalle.php?id=<?= $b['qr_code'] ?>" class="btn btn-sm btn-outline-dark" title="Ver Historial"><i class="bi bi-eye"></i></a>
                                <a href="bajas.php?restaurar=<?= $b['id_activo'] ?>" onclick="return confirm('¿Restaurar este equipo al inventario activo?')" class="btn btn-sm btn-success text-white fw-bold" title="Reactivar"><i class="bi bi-arrow-counterclockwise"></i> Restaurar</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>