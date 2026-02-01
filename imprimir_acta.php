<?php
// imprimir_acta.php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) { header("Location: index.php"); exit; }

// 1. DATOS EMPRESA
$stmt_conf = $pdo->query("SELECT * FROM configuracion LIMIT 1");
$empresa = $stmt_conf->fetch(PDO::FETCH_ASSOC);
if (!$empresa) { $empresa = ['nombre_empresa' => 'NOMBRE EMPRESA', 'rif' => 'J-00000000', 'direccion' => 'Dirección Fiscal']; }

// 2. DATOS ACTA
$id_asig = $_GET['id'];
$sql = "SELECT 
            asig.id_asignacion, asig.fecha_entrega, asig.observaciones,
            a.nombre as equipo_nombre, a.categoria, a.marca, a.modelo, a.serial, a.qr_code, a.ubicacion_fisica,
            e.nombre as persona, e.cedula, e.cargo, e.departamento
        FROM asignaciones asig 
        JOIN activos a ON asig.id_activo = a.id_activo 
        JOIN empleados e ON asig.id_empleado = e.id_empleado 
        WHERE asig.id_asignacion = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id_asig]);
$d = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$d) { die("❌ Error: Documento no encontrado."); }

function mayus($str) { return mb_strtoupper($str, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta_<?= $d['qr_code'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        /* --- CONFIGURACIÓN DE PÁGINA (CARTA) --- */
        :root {
            --ancho-carta: 216mm;
            --alto-carta: 279mm;
        }
        body { background: #525659; font-family: 'Times New Roman', serif; margin: 0; }
        
        .page { 
            background: white; 
            width: var(--ancho-carta); 
            height: var(--alto-carta); 
            padding: 15mm 20mm; /* Márgenes seguros */
            margin: 20px auto; 
            box-shadow: 0 0 10px rgba(0,0,0,0.5); 
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
        }

        @media print {
            @page { size: letter; margin: 0; }
            body { background: white; }
            .no-print { display: none !important; }
            .page { margin: 0; border: none; box-shadow: none; width: 100%; height: 100%; page-break-after: always; }
        }

        /* --- ENCABEZADO FLEXIBLE (SOLUCIÓN AL SOLAPAMIENTO) --- */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header-info {
            flex: 1; /* Ocupa todo el espacio posible */
            padding-right: 20px;
        }
        .header-qr {
            width: 90px; /* Espacio fijo para el QR */
            text-align: right;
            display: flex;
            justify-content: flex-end;
        }

        .titulo-empresa { font-size: 14pt; font-weight: bold; text-transform: uppercase; margin: 0; line-height: 1.2; }
        .sub-empresa { font-size: 9pt; margin: 2px 0; color: #444; }

        /* --- TÍTULO Y TEXTO --- */
        .titulo-doc { 
            text-align: center; 
            font-weight: bold; 
            font-size: 14pt; 
            text-transform: uppercase; 
            background: #e9ecef; 
            border: 1px solid #000; 
            padding: 5px; 
            margin-bottom: 15px;
        }
        .texto-legal { font-size: 10pt; text-align: justify; line-height: 1.4; margin-bottom: 15px; }

        /* --- TABLAS DE DATOS (ORGANIZADAS) --- */
        .section-title { 
            font-weight: bold; 
            font-size: 10pt; 
            text-transform: uppercase; 
            border-bottom: 1px solid #000; 
            margin-bottom: 5px; 
            margin-top: 10px;
        }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10pt; }
        td { border: 1px solid #000; padding: 6px 8px; vertical-align: middle; }
        
        .label-col { 
            background-color: #f8f9fa; 
            font-weight: bold; 
            width: 20%; 
            white-space: nowrap; /* Evita que la etiqueta se rompa feo */
        }
        .data-col { width: 30%; }

        /* --- FIRMAS (AL FINAL DE LA PÁGINA) --- */
        .spacer { flex-grow: 1; } /* Empuja el footer hacia abajo */
        
        .firmas-row { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 10mm;
        }
        .firma-box { 
            width: 40%; 
            text-align: center; 
            border-top: 1px solid #000; 
            padding-top: 5px; 
            font-size: 10pt; 
        }
        
        .footer-info { font-size: 8pt; text-align: center; color: #666; border-top: 1px dotted #ccc; padding-top: 5px; }
    </style>
</head>
<body>

<div class="container py-3 no-print text-center">
    <div class="card shadow p-2 d-inline-block bg-white">
        <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold px-4">🖨️ IMPRIMIR</button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-sm ms-2">Cerrar</button>
    </div>
</div>

<div class="page">
    
    <div class="header-container">
        <div class="header-info">
            <div class="titulo-empresa"><?= mayus($empresa['nombre_empresa']) ?></div>
            <div class="sub-empresa">RIF: <?= $empresa['rif'] ?></div>
            <div class="sub-empresa"><?= $empresa['direccion'] ?></div>
            <div class="sub-empresa fw-bold mt-1">DEPARTAMENTO DE TECNOLOGÍA E INFORMÁTICA</div>
        </div>
        <div class="header-qr">
            <div id="qrcode"></div>
        </div>
    </div>

    <div class="titulo-doc">ACTA DE ENTREGA Y RESPONSABILIDAD</div>

    <div class="texto-legal">
        Por medio del presente, se hace entrega formal del activo tecnológico descrito a continuación al colaborador identificado, quien lo recibe en calidad de <strong>CUSTODIO</strong>, asumiendo la responsabilidad total de su cuidado, custodia y uso exclusivo para fines laborales.
        <br><br>
        <strong>Fecha Entrega:</strong> <?= date('d/m/Y', strtotime($d['fecha_entrega'])) ?> &nbsp;|&nbsp; 
        <strong>Control N°:</strong> <?= str_pad($d['id_asignacion'], 6, '0', STR_PAD_LEFT) ?>
    </div>

    <div class="section-title">1. DATOS DEL CUSTODIO</div>
    <table>
        <tr>
            <td class="label-col">Nombre:</td>
            <td colspan="3"><?= mayus($d['persona']) ?></td>
        </tr>
        <tr>
            <td class="label-col">Cédula:</td>
            <td class="data-col"><?= $d['cedula'] ?></td>
            <td class="label-col">Cargo:</td>
            <td class="data-col"><?= mayus($d['cargo']) ?></td>
        </tr>
        <tr>
            <td class="label-col">Departamento:</td>
            <td colspan="3"><?= mayus($d['departamento']) ?></td>
        </tr>
    </table>

    <div class="section-title">2. DATOS DEL EQUIPO</div>
    <table>
        <tr>
            <td class="label-col">Código QR:</td>
            <td class="data-col fw-bold"><?= $d['qr_code'] ?></td>
            <td class="label-col">Categoría:</td>
            <td class="data-col"><?= mayus($d['categoria']) ?></td>
        </tr>
        <tr>
            <td class="label-col">Nombre Red:</td>
            <td class="data-col"><?= mayus($d['equipo_nombre']) ?></td>
            <td class="label-col">Marca:</td>
            <td class="data-col"><?= mayus($d['marca']) ?></td>
        </tr>
        <tr>
            <td class="label-col">Modelo:</td>
            <td class="data-col"><?= mayus($d['modelo']) ?></td>
            <td class="label-col">Serial (S/N):</td>
            <td class="data-col"><?= mayus($d['serial']) ?></td>
        </tr>
        <tr>
            <td class="label-col">Ubicación:</td>
            <td colspan="3"><?= mayus($d['ubicacion_fisica'] ?: 'No definida') ?></td>
        </tr>
        <tr>
            <td class="label-col">Observaciones:</td>
            <td colspan="3" style="height: 40px; vertical-align: top; font-style: italic;">
                <?= $d['observaciones'] ?: 'Entrega de equipo operativo.' ?>
            </td>
        </tr>
    </table>

    <div class="section-title">3. TÉRMINOS Y CONDICIONES</div>
    <div style="border: 1px solid #000; padding: 10px; font-size: 9pt;">
        <ol style="margin: 0; padding-left: 20px; text-align: justify;">
            <li>El activo es propiedad de <strong><?= mayus($empresa['nombre_empresa']) ?></strong> y se asigna para uso estrictamente profesional.</li>
            <li>Está prohibida la instalación de software no autorizado o modificaciones de hardware.</li>
            <li>En caso de robo, pérdida o daño, el CUSTODIO debe notificar de inmediato a Soporte Técnico.</li>
            <li>El equipo deberá ser devuelto al finalizar la relación laboral o cuando la empresa lo requiera.</li>
        </ol>
    </div>

    <div class="spacer"></div>

    <div class="firmas-row">
        <div class="firma-box">
            <strong>ENTREGADO POR</strong><br>
            <br><br>
            Dpto. Tecnología e Informática
        </div>
        <div class="firma-box">
            <strong>RECIBIDO CONFORME</strong><br>
            <br><br>
            <?= mayus($d['persona']) ?><br>
            C.I: <?= $d['cedula'] ?>
        </div>
    </div>

    <div class="footer-info">
        Generado por Sistema de Gestión TIC | <?= date('d/m/Y h:i A') ?>
    </div>

</div>

<script>
    // Generar el QR visual
    new QRCode(document.getElementById("qrcode"), {
        text: "<?= $d['qr_code'] ?>",
        width: 85,
        height: 85,
        colorDark : "#000000",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });
</script>

</body>
</html>