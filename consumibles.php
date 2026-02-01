<?php
// consumibles.php - Versión con Métricas Originales y Corrección de Costos
session_start();
require 'config.php';

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$readonly = false;

// --- 1. REGISTRAR NUEVO CONSUMIBLE (CATÁLOGO) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_item'])) {
    try {
        $sql = "INSERT INTO consumibles (nombre, descripcion, categoria_consumible, stock_actual, stock_minimo, unidad_medida, costo_unitario) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([
            $_POST['nombre'], $_POST['descripcion'], $_POST['categoria'], 
            0, $_POST['stock_minimo'], $_POST['unidad'], 0.00
        ]);
        $_SESSION['mensaje'] = "✅ Ítem creado. Ahora registre una entrada de stock.";
    } catch (Exception $e) { $_SESSION['error'] = "Error: " . $e->getMessage(); }
    header("Location: consumibles.php"); exit;
}

// --- 2. REGISTRAR MOVIMIENTO (ENTRADA / SALIDA / AJUSTE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_movimiento'])) {
    try {
        $tipo_accion = $_POST['tipo_accion'];
        $id_consumible = $_POST['id_consumible'];
        $cantidad = (int)$_POST['cantidad'];
        $fecha_manual = $_POST['fecha'] . ' ' . date('H:i:s');
        
        $pdo->beginTransaction();

        $stmt_item = $pdo->prepare("SELECT stock_actual, costo_unitario FROM consumibles WHERE id_consumible = ?");
        $stmt_item->execute([$id_consumible]);
        $item = $stmt_item->fetch();

        $nuevo_stock = $item['stock_actual'];
        $costo_registro = $item['costo_unitario'];
        $tipo_db = ''; 
        $motivo_final = '';
        $id_empleado = !empty($_POST['id_empleado']) ? $_POST['id_empleado'] : null;

        switch ($tipo_accion) {
            case 'Entregar':
                if ($item['stock_actual'] < $cantidad) throw new Exception("⚠️ Stock insuficiente.");
                $nuevo_stock -= $cantidad;
                $tipo_db = 'Salida';
                $motivo_final = $_POST['motivo'];
                break;
            case 'Abastecer':
                $nuevo_stock += $cantidad;
                $costo_registro = $_POST['costo_unitario_abastecer'];
                $tipo_db = 'Entrada';
                $motivo_final = "Compra / Reabastecimiento";
                // Actualizamos el costo maestro del catálogo
                $pdo->prepare("UPDATE consumibles SET costo_unitario = ? WHERE id_consumible = ?")->execute([$costo_registro, $id_consumible]);
                break;
            case 'AjusteSalida':
                if ($item['stock_actual'] < $cantidad) throw new Exception("⚠️ Stock insuficiente para ajuste.");
                $nuevo_stock -= $cantidad;
                $tipo_db = 'Salida';
                $motivo_final = "AJUSTE (-): " . $_POST['motivo_ajuste'];
                break;
            case 'AjusteEntrada':
                $nuevo_stock += $cantidad;
                $tipo_db = 'Entrada';
                $motivo_final = "AJUSTE (+): " . $_POST['motivo_ajuste'];
                break;
        }

        $pdo->prepare("UPDATE consumibles SET stock_actual = ? WHERE id_consumible = ?")->execute([$nuevo_stock, $id_consumible]);
        
        $sql_mov = "INSERT INTO movimientos_consumibles (id_consumible, id_empleado, tipo_movimiento, cantidad, costo_historico, motivo, fecha_movimiento) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql_mov)->execute([$id_consumible, $id_empleado, $tipo_db, $cantidad, $costo_registro, $motivo_final, $fecha_manual]);

        $pdo->commit();
        $_SESSION['mensaje'] = "✅ Operación registrada correctamente.";
    } catch (Exception $e) { $pdo->rollBack(); $_SESSION['error'] = $e->getMessage(); }
    header("Location: consumibles.php"); exit;
}

// --- 3. CORREGIR COSTO DE UN MOVIMIENTO (NUEVO) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['corregir_costo'])) {
    try {
        $id_mov = $_POST['id_movimiento_costo'];
        $nuevo_costo = $_POST['nuevo_costo'];
        $pdo->beginTransaction();
        
        // 1. Actualizar costo en el historial
        $pdo->prepare("UPDATE movimientos_consumibles SET costo_historico = ? WHERE id_movimiento = ?")->execute([$nuevo_costo, $id_mov]);
        
        // 2. Si es la última entrada, actualizar el catálogo principal
        $stmt = $pdo->prepare("SELECT id_consumible FROM movimientos_consumibles WHERE id_movimiento = ?");
        $stmt->execute([$id_mov]);
        $id_c = $stmt->fetchColumn();
        
        $pdo->prepare("UPDATE consumibles SET costo_unitario = ? WHERE id_consumible = ? AND (SELECT MAX(id_movimiento) FROM movimientos_consumibles WHERE id_consumible = ? AND tipo_movimiento = 'Entrada') = ?")
            ->execute([$nuevo_costo, $id_c, $id_c, $id_mov]);

        $pdo->commit();
        $_SESSION['mensaje'] = "✅ Costo corregido exitosamente.";
    } catch (Exception $e) { $pdo->rollBack(); $_SESSION['error'] = $e->getMessage(); }
    header("Location: consumibles.php"); exit;
}

// --- CONSULTAS BI ---
$consumibles = $pdo->query("SELECT * FROM consumibles ORDER BY nombre ASC")->fetchAll();
$empleados = $pdo->query("SELECT id_empleado, nombre FROM empleados WHERE estado='Activo' ORDER BY nombre ASC")->fetchAll();

$valor_inventario = 0; $items_criticos = 0;
foreach ($consumibles as $c) {
    $valor_inventario += ($c['stock_actual'] * $c['costo_unitario']);
    if ($c['stock_actual'] <= $c['stock_minimo']) $items_criticos++;
}

$top_empleados = $pdo->query("SELECT e.nombre, SUM(m.cantidad * m.costo_historico) as gasto_total FROM movimientos_consumibles m JOIN empleados e ON m.id_empleado = e.id_empleado WHERE m.tipo_movimiento = 'Salida' GROUP BY m.id_empleado ORDER BY gasto_total DESC LIMIT 3")->fetchAll();
$top_productos = $pdo->query("SELECT c.nombre, c.unidad_medida, SUM(m.cantidad) as cantidad_total FROM movimientos_consumibles m JOIN consumibles c ON m.id_consumible = c.id_consumible WHERE m.tipo_movimiento = 'Salida' GROUP BY m.id_consumible ORDER BY cantidad_total DESC LIMIT 3")->fetchAll();
$historial_movs = $pdo->query("SELECT m.*, c.nombre as insumo, e.nombre as empleado FROM movimientos_consumibles m LEFT JOIN consumibles c ON m.id_consumible = c.id_consumible LEFT JOIN empleados e ON m.id_empleado = e.id_empleado ORDER BY m.fecha_movimiento DESC LIMIT 50")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de Consumibles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .card-metric { border-left: 5px solid; transition: transform 0.2s; background: white; }
        .bg-low-stock { background-color: #fff3cd !important; }
        .nav-pills .nav-link.active { background-color: #343a40; font-weight: bold; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-warning p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold text-dark"><i class="bi bi-box-seam-fill me-2"></i>CONTROL DE INSUMOS</span>
        <div class="d-flex">
            <button class="btn btn-outline-dark btn-sm fw-bold me-2" data-bs-toggle="modal" data-bs-target="#modalHistorial"><i class="bi bi-clock-history"></i> Historial</button>
            <a href="index.php" class="btn btn-dark btn-sm fw-bold">Dashboard</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4">
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card card-metric border-success shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted fw-bold">VALOR INVENTARIO</small>
                    <h3 class="text-success mb-0">$<?= number_format($valor_inventario, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-metric border-danger shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted fw-bold">STOCK CRÍTICO</small>
                    <h3 class="text-danger mb-0"><?= $items_criticos ?> Ítems</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-bold py-1 border-bottom small text-muted">MAYOR GASTO (TOP 3)</div>
                <ul class="list-group list-group-flush small">
                    <?php foreach($top_empleados as $te): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-2 py-1">
                        <span class="text-truncate" style="max-width: 120px;"><?= $te['nombre'] ?></span>
                        <span class="badge bg-light text-dark border">$<?= number_format($te['gasto_total'], 2) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-bold py-1 border-bottom small text-muted">MÁS USADOS (TOP 3)</div>
                <ul class="list-group list-group-flush small">
                    <?php foreach($top_productos as $tp): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-2 py-1">
                        <span><?= $tp['nombre'] ?></span><span class="badge bg-info text-dark"><?= $tp['cantidad_total'] ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-4 p-3">
                <ul class="nav nav-pills nav-fill mb-3" id="pills-tab" role="tablist">
                    <li class="nav-item"><button class="nav-link active btn-sm" data-bs-toggle="pill" data-bs-target="#tab-salida">ENTREGAR</button></li>
                    <li class="nav-item"><button class="nav-link btn-sm" data-bs-toggle="pill" data-bs-target="#tab-entrada">REABASTECER</button></li>
                    <li class="nav-item"><button class="nav-link btn-sm text-danger" data-bs-toggle="pill" data-bs-target="#tab-ajuste">AJUSTES</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-salida">
                        <form method="POST">
                            <input type="hidden" name="registrar_movimiento" value="1"><input type="hidden" name="tipo_accion" value="Entregar">
                            <label class="small fw-bold">Insumo</label>
                            <select name="id_consumible" class="form-select form-select-sm mb-2" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($consumibles as $c): if($c['stock_actual']>0): ?><option value="<?= $c['id_consumible'] ?>"><?= $c['nombre'] ?> (Stock: <?= $c['stock_actual'] ?>)</option><?php endif; endforeach; ?>
                            </select>
                            <label class="small fw-bold">Empleado</label>
                            <select name="id_empleado" class="form-select form-select-sm mb-2" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($empleados as $e): ?><option value="<?= $e['id_empleado'] ?>"><?= $e['nombre'] ?></option><?php endforeach; ?>
                            </select>
                            <div class="row g-2 mb-2"><div class="col-4"><label class="small fw-bold">Cant.</label><input type="number" name="cantidad" class="form-control form-control-sm" min="1" required></div><div class="col-8"><label class="small fw-bold">Motivo</label><input type="text" name="motivo" class="form-control form-control-sm" required></div></div>
                            <input type="date" name="fecha" class="form-control form-control-sm mb-3" value="<?= date('Y-m-d') ?>">
                            <button type="submit" class="btn btn-warning w-100 fw-bold btn-sm">REGISTRAR SALIDA</button>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="tab-entrada">
                        <form method="POST">
                            <input type="hidden" name="registrar_movimiento" value="1"><input type="hidden" name="tipo_accion" value="Abastecer">
                            <label class="small fw-bold">Insumo</label>
                            <select name="id_consumible" class="form-select form-select-sm mb-2" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($consumibles as $c): ?><option value="<?= $c['id_consumible'] ?>"><?= $c['nombre'] ?></option><?php endforeach; ?>
                            </select>
                            <div class="row g-2 mb-3"><div class="col-6"><label class="small fw-bold">Cant.</label><input type="number" name="cantidad" class="form-control form-control-sm" required></div><div class="col-6"><label class="small fw-bold">Costo Unit $</label><input type="number" name="costo_unitario_abastecer" step="0.01" class="form-control form-control-sm" required></div></div>
                            <input type="date" name="fecha" class="form-control form-control-sm mb-3" value="<?= date('Y-m-d') ?>">
                            <button type="submit" class="btn btn-success w-100 fw-bold btn-sm">REGISTRAR ENTRADA</button>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="tab-ajuste">
                        <form method="POST">
                            <input type="hidden" name="registrar_movimiento" value="1">
                            <label class="small fw-bold">Insumo</label>
                            <select name="id_consumible" class="form-select form-select-sm mb-2" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($consumibles as $c): ?><option value="<?= $c['id_consumible'] ?>"><?= $c['nombre'] ?></option><?php endforeach; ?>
                            </select>
                            <div class="row g-2 mb-2"><div class="col-6"><label class="small fw-bold">Tipo</label><select name="tipo_accion" class="form-select form-select-sm"><option value="AjusteEntrada">Sumar (+)</option><option value="AjusteSalida">Restar (-)</option></select></div><div class="col-6"><label class="small fw-bold">Cant.</label><input type="number" name="cantidad" class="form-control form-control-sm" required></div></div>
                            <label class="small fw-bold">Motivo Ajuste</label><input type="text" name="motivo_ajuste" class="form-control form-control-sm mb-3" required>
                            <input type="date" name="fecha" class="form-control form-control-sm mb-3" value="<?= date('Y-m-d') ?>">
                            <button type="submit" class="btn btn-danger w-100 fw-bold btn-sm">APLICAR AJUSTE</button>
                        </form>
                    </div>
                </div>
            </div>
            <button class="btn btn-secondary w-100 btn-sm fw-bold" data-bs-toggle="collapse" data-bs-target="#newCat">CREAR NUEVO ÍTEM EN CATÁLOGO</button>
            <div class="collapse mt-2" id="newCat">
                <form method="POST" class="card p-3 border-0 shadow-sm small">
                    <input type="text" name="nombre" class="form-control form-control-sm mb-2" placeholder="Nombre ítem" required>
                    <div class="row g-1 mb-2">
                        <div class="col-6"><select name="categoria" class="form-select form-select-sm"><option>Papelería</option><option>Toner</option><option>Periféricos</option></select></div>
                        <div class="col-6"><select name="unidad" class="form-select form-select-sm"><option>Unidad</option><option>Caja</option></select></div>
                    </div>
                    <input type="number" name="stock_minimo" class="form-control form-control-sm mb-2" placeholder="Stock Mínimo">
                    <button type="submit" name="crear_item" class="btn btn-dark w-100 btn-sm">GUARDAR EN CATÁLOGO</button>
                </form>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card p-4 shadow-sm border-0">
                <h5 class="fw-bold mb-3 text-muted">Existencias Actuales</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead class="table-light"><tr><th>Insumo</th><th class="text-center">Stock</th><th class="text-end">Costo U.</th><th class="text-end">Total</th><th class="text-center">Estado</th></tr></thead>
                        <tbody>
                            <?php foreach($consumibles as $c): $alerta = $c['stock_actual'] <= $c['stock_minimo']; ?>
                            <tr class="<?= $alerta ? 'bg-low-stock' : '' ?>">
                                <td><strong><?= $c['nombre'] ?></strong></td>
                                <td class="text-center fw-bold fs-6"><?= $c['stock_actual'] ?></td>
                                <td class="text-end text-muted">$<?= number_format($c['costo_unitario'], 2) ?></td>
                                <td class="text-end fw-bold text-success">$<?= number_format($c['stock_actual'] * $c['costo_unitario'], 2) ?></td>
                                <td class="text-center"><?= $alerta ? '<span class="badge bg-danger">BAJO</span>' : '<span class="badge bg-success">OK</span>' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalHistorial" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white"><h6 class="modal-title">Auditoría de Movimientos</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body p-0">
                <table class="table table-sm table-striped mb-0 small text-center">
                    <thead class="table-light"><tr><th>Fecha</th><th>Tipo</th><th>Insumo</th><th>Detalle</th><th>Cant.</th><th>Costo Hist.</th><th>Corregir</th></tr></thead>
                    <tbody>
                        <?php foreach($historial_movs as $h): ?>
                        <tr>
                            <td><?= date('d/m/y H:i', strtotime($h['fecha_movimiento'])) ?></td>
                            <td class="fw-bold <?= $h['tipo_movimiento']=='Entrada'?'text-success':'text-danger' ?>"><?= strtoupper($h['tipo_movimiento']) ?></td>
                            <td><?= $h['insumo'] ?></td>
                            <td><?= $h['empleado'] ?: $h['motivo'] ?></td>
                            <td><?= $h['cantidad'] ?></td>
                            <td>$<?= number_format($h['costo_historico'], 2) ?></td>
                            <td>
                                <?php if($h['tipo_movimiento'] == 'Entrada'): ?>
                                    <button class="btn btn-sm btn-outline-primary py-0" onclick="abrirCorregir(<?= $h['id_movimiento'] ?>, <?= $h['costo_historico'] ?>)"><i class="bi bi-pencil"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCorregir" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form method="POST" class="modal-content border-primary">
            <div class="modal-header bg-primary text-white py-2"><h6 class="modal-title">Corregir Costo</h6></div>
            <div class="modal-body">
                <input type="hidden" name="id_movimiento_costo" id="c_id_mov">
                <input type="hidden" name="corregir_costo" value="1">
                <label class="small fw-bold">Precio Unitario Correcto ($)</label>
                <input type="number" name="nuevo_costo" id="c_nuevo_val" class="form-control" step="0.01" required>
            </div>
            <div class="modal-footer py-1"><button type="submit" class="btn btn-primary btn-sm w-100">Guardar</button></div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function abrirCorregir(id, val) {
        document.getElementById('c_id_mov').value = id;
        document.getElementById('c_nuevo_val').value = val;
        new bootstrap.Modal(document.getElementById('modalCorregir')).show();
    }
</script>
</body>
</html>