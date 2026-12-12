<?php
ob_start();
require_once __DIR__ . '/../config/SessionControl.php';

if (!isset($_SESSION["nombre"])) exit("Debe iniciar sesión");
if ($_SESSION["salidaproducto"] != 1) exit("Sin permisos");

require('FormatoMuchoshojasBlanco.php');
require_once "../modelos/Salidas_inventario.php";

$salida = new Salidas_inventario();
$id = $_GET["id"];

$rspta = $salida->salidaprosucursalcabecera($id);
$reg = $rspta->fetch_object();

$pdf = new PDF_Invoice('P', 'mm', 'A4');
$pdf->AddPage();

$y = 10;

/* ===========================================================
   FUNCIÓN: CABECERA (SE REPITE EN CADA PÁGINA)
=========================================================== */
function imprimirCabecera($pdf, $reg)
{
    global $y;

    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetXY(10, $y);
    $pdf->Cell(190, 8, utf8_decode("AJUSTE DE INVENTARIO - SUCURSAL"), 0, 1, "C");

    $pdf->SetFont('Arial', '', 10);
    $pdf->SetXY(10, $y + 10);
    $pdf->Cell(190, 6, utf8_decode("Ajuste No: " . $reg->idventa_salida), 0, 1, "C");

    $pdf->SetXY(10, $y + 16);
    $pdf->Cell(190, 6, "Fecha: " . $reg->fecha, 0, 1, "C");
    $pdf->SetXY(10, $y + 21);
    $pdf->Cell(190, 6, utf8_decode("Usuario Creacion: " . $reg->user_creacion), 0, 1, "C");

    // Logo
    $logo = "../files/articulos/" . $reg->sucursal_imagen;
    if (empty($reg->sucursal_imagen) || $reg->sucursal_imagen == "0" || !file_exists($logo)) {
        $logo = "../files/articulos/1590204245.jpg";
    }
    $pdf->Image($logo, 15, 10, 30);

    // Datos sucursal
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetXY(50, 32);
    $pdf->MultiCell(
        150,
        5,
        utf8_decode(
            $reg->sucursal_nombre . "\n" .
                "Nit: " . $reg->sucursal_nit . "\n" .
                "Dirección: " . $reg->sucursal_direccion . "\n" .
                "Tel: " . $reg->sucursal_telefono . "    " . $reg->sucursal_email
        ),
        0,
        "L"
    );

    $pdf->Ln(4);
    $pdf->SetX(10);
    $pdf->Cell(190, 0, "", "B", 1);

    // Segunda sección
    $pdf->Ln(3);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(190, 5, utf8_decode("Usuario Asignado: " . $reg->usuario), 0, 1);
    $pdf->MultiCell(190, 5, utf8_decode("Descripción: " . $reg->observacion_credito), 0, "L");

    $pdf->Ln(3);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(190, 7, "DATOS DE PRODUCTOS", 0, 1, "C");

    $pdf->SetFont('Arial', 'B', 9);

    $pdf->Cell(20, 7, "CANT", 1, 0, 'C');
    $pdf->Cell(25, 7, "CODIGO", 1, 0, 'C');
    $pdf->Cell(85, 7, "DESCRIPCION", 1, 0, 'C');
    $pdf->Cell(25, 7, "OPERACION", 1, 0, 'C');
    $pdf->Cell(35, 7, "SUCURSAL", 1, 1, 'C');
}

/* ===========================================================
   IMPRIMIR PRIMERA CABECERA
=========================================================== */
imprimirCabecera($pdf, $reg);

/* ===========================================================
   DETALLES CON CONTROL DE SALTO DE PÁGINA
=========================================================== */

$y = $pdf->GetY();
$rsptad = $salida->salidaprosucursaltadetalle($id);
$totalCant = 0;

function calcularLineas($pdf, $ancho, $texto)
{
    $anchoUtil = $ancho - 2;
    $texto = str_replace("\r", "", (string)$texto);
    $parrafos = explode("\n", $texto);
    $totalLineas = 0;

    foreach ($parrafos as $parrafo) {
        if ($parrafo === '') {
            $totalLineas++;
            continue;
        }
        $palabras = explode(' ', $parrafo);
        $lineaActual = '';
        $lineasParrafo = 1;

        foreach ($palabras as $palabra) {
            $prueba = ($lineaActual === '') ? $palabra : $lineaActual . ' ' . $palabra;
            if ($pdf->GetStringWidth($prueba) <= $anchoUtil) {
                $lineaActual = $prueba;
            } else {
                if ($lineaActual !== '') {
                    $lineasParrafo++;
                    $lineaActual = '';
                }
                if ($pdf->GetStringWidth($palabra) > $anchoUtil) {
                    $len = strlen($palabra);
                    for ($i = 0; $i < $len; $i++) {
                        $char = $palabra[$i];
                        if ($pdf->GetStringWidth($lineaActual . $char) <= $anchoUtil) {
                            $lineaActual .= $char;
                        } else {
                            $lineasParrafo++;
                            $lineaActual = $char;
                        }
                    }
                } else {
                    $lineaActual = $palabra;
                }
            }
        }
        $totalLineas += $lineasParrafo;
    }

    return max(1, $totalLineas);
}

while ($d = $rsptad->fetch_object()) {

    $pdf->SetFont('Arial', '', 8);

    $tipo_op = !empty($d->tipo_operacion_detalle) ? $d->tipo_operacion_detalle : "Salida";
    $sucursal_det = !empty($d->sucursal_detalle) ? $d->sucursal_detalle : $reg->sucursal_nombre;
    $descripcion = utf8_decode($d->articulo . " " . $d->presen . " " . $d->descripcion_detalle);

    $altoLinea = 5;
    $altoEstimado = max(6, calcularLineas($pdf, 85, $descripcion) * $altoLinea);

    // Validar espacio restante antes de agregar otra línea
    if ($pdf->GetY() + $altoEstimado > 240) {
        $pdf->AddPage();
        $y = 10;
        imprimirCabecera($pdf, $reg);
        $pdf->SetFont('Arial', '', 8);
    }

    $xInicio = $pdf->GetX();
    $yInicio = $pdf->GetY();

    // Imprimir descripción con salto de línea automático
    $pdf->SetXY($xInicio + 45, $yInicio);
    $pdf->MultiCell(85, $altoLinea, $descripcion, 0, 'L');
    $yFin = $pdf->GetY();
    $altoFila = max(6, $yFin - $yInicio);

    // Dibujar celdas con la misma altura de fila
    $pdf->SetXY($xInicio, $yInicio);
    $pdf->Cell(20, $altoFila, number_format($d->cantidad, 2), 1, 0, 'C');
    $pdf->Cell(25, $altoFila, $d->codigo, 1, 0, 'C');
    $pdf->Rect($xInicio + 45, $yInicio, 85, $altoFila);
    $pdf->SetXY($xInicio + 130, $yInicio);
    $pdf->Cell(25, $altoFila, utf8_decode($tipo_op), 1, 0, 'C');
    $pdf->Cell(35, $altoFila, utf8_decode($sucursal_det), 1, 0, 'C');

    $pdf->SetXY($xInicio, $yInicio + $altoFila);

    $totalCant += $d->cantidad;
}

/* ===========================================================
   FOOTER SIEMPRE DINÁMICO DEBAJO DE LA TABLA
=========================================================== */
$pdf->Ln(5);

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(190, 6, "Total Cantidad: " . number_format($totalCant, 2), 0, 1, "R");

$pdf->Ln(10);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(190, 8, "Firma Salida: ___________________________", 0, 1);
$pdf->Cell(190, 8, "Firma Recibido: ___________________________", 0, 1);

$pdf->Ln(10);
$pdf->SetFont('Arial', 'I', 9);
$pdf->Cell(190, 6, utf8_decode($reg->empresadesarrollo), 0, 1, "C");

$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(190, 8, ".:: ULTIMA LINEA ::.", 1, 1, "C");

$pdf->Output("Salida_Inventario_" . $reg->idventa_salida . ".pdf", "I");

ob_end_flush();
