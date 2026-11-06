<?php

namespace App\Controllers;

use App\Models\Sale;

class SaleController
{
    public function list()
    {
        header('Content-Type: application/json');

        $agencyId = $_GET['agency_id'] ?? null;
        $startDate = $_GET['start_date'] ?? date('Y-m-d');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');

        if (!$agencyId) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Agency ID is required"]);
            return;
        }

        try {
            $model = new Sale();
            $list = $model->list($startDate, $endDate, $agencyId);

            echo json_encode([
                "status" => "success",
                "data" => $list
            ]);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
        }
    }

    public function show()
    {
        header('Content-Type: application/json');
        $id = $_GET['id'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "ID is required"]);
            return;
        }

        try {
            $model = new Sale();
            $data = $model->getDetails($id);

            if ($data) {
                echo json_encode(["status" => "success", "data" => $data]);
            } else {
                http_response_code(404);
                echo json_encode(["status" => "error", "message" => "Sale not found"]);
            }
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }

    public function create()
    {
        header('Content-Type: application/json');

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid JSON"]);
            return;
        }

        try {
            $model = new Sale();
            $id = $model->create($input);

            echo json_encode([
                "status" => "success",
                "message" => "Sale created successfully",
                "data" => ["id" => $id]
            ]);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }


    public function listarVentaxlote()
    {

        header('Content-Type: application/json');

        $idsector = $_GET['idsector'] ?? null;
        $idruta = $_GET['idruta'] ?? null;

        if ($idsector === '') $idsector = null;
        if ($idruta === '') $idruta = null;

        if (
            ($idsector !== null && (!filter_var($idsector, FILTER_VALIDATE_INT) || (int)$idsector < 1)) ||
            ($idruta !== null && (!filter_var($idruta, FILTER_VALIDATE_INT) || (int)$idruta < 1))
        ) {
            http_response_code(400);

            echo json_encode([
                "status" => "error",
                "message" => "Sector o ruta inválidos"
            ]);

            return;
        }

        try {

            $model = new \App\Models\Sale();

            $list = $model->listarVentaxlote(
                $idsector !== null ? (int)$idsector : null,
                $idruta !== null ? (int)$idruta : null
            );

            echo json_encode([
                "status" => "success",
                "data" => $list
            ]);
        } catch (\Throwable $e) {

            http_response_code(500);

            echo json_encode([
                "status" => "error",
                "message" => "Error al consultar ventas a crédito"
            ]);
        }
    }



    public function guardaryeditarxlote()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {

            $json = file_get_contents("php://input");
            $datos = json_decode($json, true);

            if (!is_array($datos)) {
                http_response_code(400);

                echo json_encode([
                    "status" => "error",
                    "message" => "JSON inválido"
                ]);

                return;
            }

            $idusuario = filter_var(
                $datos['idusuario'] ?? null,
                FILTER_VALIDATE_INT
            );

            $idsucursal = filter_var(
                $datos['idsucursal'] ?? null,
                FILTER_VALIDATE_INT
            );

            $abonos = $datos['abonos'] ?? [];

            if (
                !$idusuario || !$idsucursal ||
                $idusuario < 1 || $idsucursal < 1
            ) {

                http_response_code(400);

                echo json_encode([
                    "status" => "error",
                    "message" => "Debe enviar idusuario e idsucursal válidos"
                ]);

                return;
            }

            if (!is_array($abonos) || count($abonos) === 0) {

                http_response_code(400);

                echo json_encode([
                    "status" => "error",
                    "message" => "No se recibieron abonos"
                ]);

                return;
            }

            foreach ($abonos as $abono) {

                if (
                    !is_array($abono) ||
                    !isset(
                        $abono['idventa'],
                        $abono['idcliente'],
                        $abono['total_abono'],
                        $abono['tipo_pago'],
                        $abono['fechapago']
                    ) ||
                    filter_var($abono['idventa'], FILTER_VALIDATE_INT) === false ||
                    (int)$abono['idventa'] <= 0 ||
                    filter_var($abono['idcliente'], FILTER_VALIDATE_INT) === false ||
                    (int)$abono['idcliente'] <= 0 ||
                    !is_numeric($abono['total_abono']) ||
                    !is_finite((float)$abono['total_abono']) ||
                    (float)$abono['total_abono'] <= 0 ||
                    !is_string($abono['tipo_pago']) ||
                    trim($abono['tipo_pago']) === '' ||
                    !is_string($abono['fechapago']) ||
                    trim($abono['fechapago']) === ''
                ) {

                    http_response_code(400);

                    echo json_encode([
                        "status" => "error",
                        "message" => "Datos incompletos o inválidos en uno de los abonos"
                    ]);

                    return;
                }
            }

            $model = new \App\Models\Sale();

            $resultado = $model->guardaryeditarxlote(
                $abonos,
                (int)$idusuario,
                (int)$idsucursal
            );

            echo json_encode($resultado);
        } catch (\Throwable $e) {

            http_response_code(500);

            echo json_encode([
                "status" => "error",
                "message" => "No se pudieron registrar los abonos"
            ]);
        }
    }


    public function listarAbonos()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {

            date_default_timezone_set('America/Guatemala');

            $hoy = date('Y-m-d');

            $fecha_inicio = $_GET['fecha_inicio'] ?? $hoy;
            $fecha_fin = $_GET['fecha_fin'] ?? $hoy;

            $idusuario = filter_var(
                $_GET['idusuario'] ?? null,
                FILTER_VALIDATE_INT
            );

            $idsucursal = filter_var(
                $_GET['idsucursal'] ?? null,
                FILTER_VALIDATE_INT
            );

            $inicio = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_inicio);
            $fin = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_fin);

            if (
                !$inicio ||
                !$fin ||
                $inicio->format('Y-m-d') !== $fecha_inicio ||
                $fin->format('Y-m-d') !== $fecha_fin ||
                $fecha_inicio > $fecha_fin
            ) {
                http_response_code(400);

                echo json_encode([
                    "status" => "error",
                    "message" => "Rango de fechas inválido"
                ]);

                return;
            }

            if (
                !$idusuario || !$idsucursal ||
                $idusuario < 1 || $idsucursal < 1
            ) {

                http_response_code(400);

                echo json_encode([
                    "status" => "error",
                    "message" => "Debe enviar idusuario e idsucursal válidos"
                ]);

                return;
            }

            $model = new \App\Models\Sale();

            $list = $model->listarAbonos(
                $fecha_inicio,
                $fecha_fin,
                (int)$idusuario,
                (int)$idsucursal
            );

            echo json_encode([
                "status" => "success",
                "data" => $list
            ]);
        } catch (\Throwable $e) {

            http_response_code(500);

            echo json_encode([
                "status" => "error",
                "message" => "Error al consultar los abonos"
            ]);
        }
    }


    public function corteAbonos()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {

            date_default_timezone_set('America/Guatemala');

            $hoy = date('Y-m-d');

            $fecha_inicio = $_GET['fecha_inicio'] ?? $hoy;
            $fecha_fin = $_GET['fecha_fin'] ?? $hoy;

            $idusuario = filter_var(
                $_GET['idusuario'] ?? null,
                FILTER_VALIDATE_INT
            );

            $idsucursal = filter_var(
                $_GET['idsucursal'] ?? null,
                FILTER_VALIDATE_INT
            );

            $inicio = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_inicio);
            $fin = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_fin);

            if (
                !$inicio ||
                !$fin ||
                $inicio->format('Y-m-d') !== $fecha_inicio ||
                $fin->format('Y-m-d') !== $fecha_fin ||
                $fecha_inicio > $fecha_fin
            ) {
                http_response_code(400);

                echo json_encode([
                    "status" => "error",
                    "message" => "Rango de fechas inválido"
                ]);

                return;
            }

            if (
                !$idusuario || !$idsucursal ||
                $idusuario < 1 || $idsucursal < 1
            ) {

                http_response_code(400);

                echo json_encode([
                    "status" => "error",
                    "message" => "Debe enviar idusuario e idsucursal válidos"
                ]);

                return;
            }

            $model = new \App\Models\Sale();

            $resultado = $model->corteAbonos(
                $fecha_inicio,
                $fecha_fin,
                (int)$idusuario,
                (int)$idsucursal
            );

            echo json_encode([
                "status" => "success",
                "data" => $resultado
            ]);
        } catch (\Throwable $e) {

            http_response_code(500);

            echo json_encode([
                "status" => "error",
                "message" => "Error al generar el corte de abonos"
            ]);
        }
    }
}
