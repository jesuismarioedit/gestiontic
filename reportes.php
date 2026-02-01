<?php
// reportes.php - Dashboard con Visor de PDF y Descarga de Excel Dinámica
require 'config.php';

$nombre_usuario = $_SESSION['user_nombre'] ?? 'Administrador';

// --- CONSULTAS PARA GRÁFICOS (Se mantienen para estabilidad visual) ---
$data_inv = $pdo->query("SELECT categoria, COUNT(*) as total FROM activos GROUP BY categoria")->fetchAll(PDO::FETCH_ASSOC);
$data_mant = $pdo->query("SELECT tipo, SUM(costo) as total FROM mantenimientos GROUP BY tipo")->fetchAll(PDO::FETCH_ASSOC);
$data_vida = $pdo->query("SELECT 
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) <= 2 THEN 1 ELSE 0 END) as nuevos,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) > 2 AND TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) <= 4 THEN 1 ELSE 0 END) as medios,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) > 4 THEN 1 ELSE 0 END) as obsoletos
    FROM activos WHERE fecha_ingreso IS NOT NULL")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes | Gestión TIC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); background: white; }
        .chart-wrapper { position: relative; height: 300px; width: 100%; }
        .btn-report { border-radius: 10px; font-weight: bold; transition: 0.2s; margin-bottom: 5px; }
        .preview-pdf-container { 
            display: none; 
            background: white; 
            border-radius: 15px; 
            padding: 20px; 
            margin-top: 20px; 
            border-top: 5px solid #198754; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        #pdfViewer { width: 100%; height: 600px; border: 1px solid #ddd; border-radius: 8px; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark p-3 mb-4 shadow">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold text-uppercase"><i class="bi bi-file-earmark-pdf-fill me-2 text-danger"></i> Consola de Auditoría</span>
        <a href="index.php" class="btn btn-outline-light btn-sm fw-bold">Dashboard</a>
    </div>
</nav>

<div class="container-fluid px-5 pb-5">

    <div class="card card-custom p-4 mb-4">
        <h6 class="fw-bold text-muted mb-3 text-uppercase small text-center">Seleccione el módulo para analizar</h6>
        <div class="row g-2 text-center">
            <div class="col-md-2"><button onclick="verPdf('inventario')" class="btn btn-primary btn-report w-100 shadow-sm"><i class="bi bi-box-seam me-2"></i>Inventario</button></div>
            <div class="col-md-2"><button onclick="verPdf('personal')" class="btn btn-success btn-report w-100 shadow-sm"><i class="bi bi-people me-2"></i>Personal</button></div>
            <div class="col-md-2"><button onclick="verPdf('mantenimiento')" class="btn btn-danger btn-report w-100 shadow-sm"><i class="bi bi-tools me-2"></i>Mantenimiento</button></div>
            <div class="col-md-2"><button onclick="verPdf('consumibles')" class="btn btn-warning btn-report w-100 shadow-sm"><i class="bi bi-cart4 me-2"></i>Consumibles</button></div>
            <div class="col-md-2"><button onclick="verPdf('obsolescencia')" class="btn btn-dark btn-report w-100 shadow-sm text-warning"><i class="bi bi-clock-history me-2"></i>Obsolescencia</button></div>
            <div class="col-md-2">
                <a href="exportar.php?type=inventario" id="btnExcelDinamico" class="btn btn-outline-success btn-report w-100 shadow-sm">
                    <i class="bi bi-file-earmark-excel-fill me-2"></i>Descargar Excel
                </a>
            </div>
        </div>
    </div>

    <div id="pdfPreviewBox" class="preview-pdf-container mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0 text-success" id="pdfTitle">Previsualización del Reporte</h5>
            <div class="d-flex gap-2">
                <button onclick="document.getElementById('pdfPreviewBox').style.display='none'" class="btn btn-sm btn-secondary">Cerrar</button>
                <a href="#" id="linkDescargarPdf" target="_blank" class="btn btn-sm btn-danger fw-bold"><i class="bi bi-printer me-1"></i>Imprimir PDF</a>
            </div>
        </div>
        <iframe id="pdfViewer" src=""></iframe>
    </div>

    <div class="row g-4 mb-4 text-center">
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h6 class="fw-bold text-primary mb-3">Inventario por Categoría</h6>
                <div class="chart-wrapper"><canvas id="chartInv"></canvas></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h6 class="fw-bold text-success mb-3">Gastos Mantenimiento ($)</h6>
                <div class="chart-wrapper"><canvas id="chartMant"></canvas></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h6 class="fw-bold text-danger mb-3">Ciclo de Vida Útil</h6>
                <div class="chart-wrapper"><canvas id="chartVida"></canvas></div>
            </div>
        </div>
    </div>
</div>

<script>
    // Configuración de Gráficos
    const chartOpts = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };

    new Chart(document.getElementById('chartInv'), {
        type: 'pie',
        data: {
            labels: <?= json_encode(array_column($data_inv, 'categoria')) ?>,
            datasets: [{ data: <?= json_encode(array_column($data_inv, 'total')) ?>, backgroundColor: ['#0d6efd', '#6610f2', '#6f42c1', '#d63384', '#fd7e14', '#ffc107'] }]
        },
        options: chartOpts
    });

    new Chart(document.getElementById('chartMant'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($data_mant, 'tipo')) ?>,
            datasets: [{ label: 'Gasto $', data: <?= json_encode(array_column($data_mant, 'total')) ?>, backgroundColor: '#198754' }]
        },
        options: chartOpts
    });

    new Chart(document.getElementById('chartVida'), {
        type: 'doughnut',
        data: {
            labels: ['Nuevos', 'Medios', 'Obsoletos'],
            datasets: [{ data: [<?= $data_vida['nuevos'] ?? 0 ?>, <?= $data_vida['medios'] ?? 0 ?>, <?= $data_vida['obsoletos'] ?? 0 ?>], backgroundColor: ['#0dcaf0', '#ffc107', '#dc3545'] }]
        },
        options: chartOpts
    });

    // LÓGICA DE PREVIA Y EXCEL DINÁMICO
    function verPdf(tipo) {
        const box = document.getElementById('pdfPreviewBox');
        const viewer = document.getElementById('pdfViewer');
        const title = document.getElementById('pdfTitle');
        const linkPrint = document.getElementById('linkDescargarPdf');
        const btnExcel = document.getElementById('btnExcelDinamico');

        box.style.display = 'block';
        title.innerText = "Vista Previa: Reporte de " + tipo.toUpperCase();
        
        // Actualizar el visor PDF
        const urlPdf = "generar_reporte_pdf.php?type=" + tipo;
        viewer.src = urlPdf;
        linkPrint.href = urlPdf + "&download=1";
        
        // --- AQUÍ LA MEJORA DEL EXCEL DINÁMICO ---
        btnExcel.href = "exportar.php?type=" + tipo;
        btnExcel.innerHTML = `<i class="bi bi-file-earmark-excel-fill me-2"></i>Excel ${tipo.charAt(0).toUpperCase() + tipo.slice(1)}`;
        
        window.scrollTo({ top: box.offsetTop - 20, behavior: 'smooth' });
    }
</script>
</body>
</html>