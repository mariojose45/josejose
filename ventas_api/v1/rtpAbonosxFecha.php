<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

date_default_timezone_set('America/Guatemala');

// Autoloader para las clases de la API
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Parámetros recibidos
$hoy = date('Y-m-d');
$fecha_inicio = $_GET['fecha_inicio'] ?? $hoy;
$fecha_fin = $_GET['fecha_fin'] ?? $hoy;
$idusuario = filter_var($_GET['idusuario'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$idsucursal = filter_var($_GET['idsucursal'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$format = $_GET['format'] ?? '';

// Obtener datos del corte
try {
    $model = new \App\Models\Sale();
    $resultado = $model->corteAbonos($fecha_inicio, $fecha_fin, (int)$idusuario, (int)$idsucursal);
} catch (\Throwable $e) {
    $resultado = [
        "fecha_inicio" => $fecha_inicio,
        "fecha_fin" => $fecha_fin,
        "idusuario" => (int)$idusuario,
        "usuario" => "Usuario #" . $idusuario,
        "idsucursal" => (int)$idsucursal,
        "sucursal" => "Sucursal #" . $idsucursal,
        "formas_pago" => [],
        "cantidad_abonos" => 0,
        "total_general" => 0.00
    ];
}

// Si la app móvil solicita JSON
if ($format === 'json' || isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        "status" => "success",
        "data" => $resultado
    ]);
    exit;
}

// Datos formateados
$usuario = $resultado['usuario'] ?? ("Usuario #" . $idusuario);
$sucursal = $resultado['sucursal'] ?? ("Sucursal #" . $idsucursal);
$formas_pago = $resultado['formas_pago'] ?? [];
$cantidad_abonos = (int)($resultado['cantidad_abonos'] ?? 0);
$total_general = (float)($resultado['total_general'] ?? 0);

$fInicioFmt = date('d/m/Y', strtotime($fecha_inicio));
$fFinFmt = date('d/m/Y', strtotime($fecha_fin));
$fechaImpresion = date('d/m/Y h:i A');

$logoPath = "../../reportes/logo1.jpg";
$hasLogo = file_exists(__DIR__ . '/' . $logoPath);
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Ticket Corte Diario</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
        }

        html, body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            width: 100%;
        }

        .ticket {
            width: 78mm;
            max-width: 78mm;
            margin: 0 auto;
            padding: 3mm 2mm;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .left {
            text-align: left;
        }

        .bold {
            font-weight: bold;
        }

        .title {
            font-size: 13px;
            font-weight: bold;
            margin: 2px 0;
        }

        .subtitle {
            font-size: 10px;
            margin-bottom: 3px;
        }

        .line {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }

        .double-line {
            border-top: 2px solid #000;
            margin: 5px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        td, th {
            padding: 2px 1px;
            font-size: 11px;
        }

        .info-table td {
            font-size: 11px;
            padding: 1px 0;
        }

        .items-table th {
            font-size: 11px;
            border-bottom: 1px dashed #000;
            padding-bottom: 2px;
        }

        .items-table td {
            font-size: 11px;
            padding: 3px 0;
        }

        .total-box {
            font-size: 12px;
            font-weight: bold;
            padding: 2px 0;
        }

        .signatures {
            margin-top: 20px;
            text-align: center;
        }

        .sig-space {
            margin-top: 25px;
        }

        .sig-line {
            border-top: 1px solid #000;
            width: 80%;
            margin: 0 auto 3px auto;
        }

        .sig-text {
            font-size: 10px;
        }

        .footer {
            margin-top: 15px;
            font-size: 10px;
            text-align: center;
        }

        .no-print {
            text-align: center;
            padding: 8px;
            background: #f0f0f0;
            border-bottom: 1px solid #ccc;
            margin-bottom: 6px;
        }

        .btn-print {
            background-color: #0288D1;
            color: #fff;
            border: none;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #fff;
                padding: 0;
            }
            .ticket {
                width: 78mm;
                max-width: 78mm;
                padding: 1mm;
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimir Ticket</button>
    </div>

    <div class="ticket">

        <?php if ($hasLogo): ?>
        <div class="center" style="margin-bottom: 4px;">
            <img src="<?php echo $logoPath; ?>" style="max-width: 90px; height: auto;" />
        </div>
        <?php endif; ?>

        <!-- ENCABEZADO -->
        <div class="center title">CORTE DIARIO DE ABONOS</div>
        <div class="center subtitle">LIQUIDACION DE COBROS</div>
        <div class="line"></div>

        <!-- DATOS DEL CORTE -->
        <table class="info-table">
            <tr>
                <td style="width: 32%;" class="bold">Sucursal:</td>
                <td style="width: 68%;"><?php echo htmlspecialchars($sucursal); ?></td>
            </tr>
            <tr>
                <td class="bold">Cobrador:</td>
                <td><?php echo htmlspecialchars($usuario); ?> (ID:<?php echo $idusuario; ?>)</td>
            </tr>
            <tr>
                <td class="bold">Periodo:</td>
                <td><?php echo $fInicioFmt . ($fInicioFmt !== $fFinFmt ? " al $fFinFmt" : ""); ?></td>
            </tr>
            <tr>
                <td class="bold">Emision:</td>
                <td><?php echo $fechaImpresion; ?></td>
            </tr>
        </table>

        <div class="line"></div>

        <!-- DETALLE DE FORMAS DE PAGO -->
        <table class="items-table">
            <thead>
                <tr>
                    <th class="left" style="width: 46%;">FORMA PAGO</th>
                    <th class="center" style="width: 18%;">CANT</th>
                    <th class="right" style="width: 36%;">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($formas_pago)): ?>
                <tr>
                    <td colspan="3" class="center" style="padding: 8px 0;">Sin abonos registrados</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($formas_pago as $row): 
                        $monto = (float)($row['total_recibido'] ?? 0);
                        $cant = (int)($row['cantidad_abonos'] ?? 0);
                    ?>
                    <tr>
                        <td class="left bold"><?php echo strtoupper(htmlspecialchars($row['tipo_pago'])); ?></td>
                        <td class="center"><?php echo $cant; ?></td>
                        <td class="right bold">Q <?php echo number_format($monto, 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="double-line"></div>

        <!-- TOTALES -->
        <table class="total-box">
            <tr>
                <td class="left bold" style="width: 60%;">TOTAL ABONOS:</td>
                <td class="right bold" style="width: 40%;"><?php echo $cantidad_abonos; ?></td>
            </tr>
            <tr>
                <td class="left bold" style="font-size: 13px;">TOTAL GENERAL:</td>
                <td class="right bold" style="font-size: 13px;">Q <?php echo number_format($total_general, 2); ?></td>
            </tr>
        </table>

        <div class="line"></div>

        <!-- FIRMAS DE ENTREGA -->
        <div class="signatures">
            <div style="font-size: 10px; margin-bottom: 15px;">
                Entrega de cobranza en oficinas centrales:
            </div>

            <div class="sig-space">
                <div class="sig-line"></div>
                <div class="bold sig-text"><?php echo htmlspecialchars($usuario); ?></div>
                <div class="sig-text">Cobrador / Responsable</div>
            </div>

            <div class="sig-space">
                <div class="sig-line"></div>
                <div class="bold sig-text">Recibido Conforme</div>
                <div class="sig-text">Caja General / Oficinas</div>
            </div>
        </div>

        <div class="line"></div>

        <div class="footer">
            *** CORTE DIARIO DE COBROS ***<br>
            AppSol Movil
        </div>

    </div>

</body>
</html>
