<?php

namespace App\Models;

use App\Core\Config;
use PDO;

class Sale
{
    private $db;

    public function __construct()
    {
        $this->db = Config::getConnection();
    }

    public function list($startDate, $endDate, $agencyId)
    {
        $sql = "SELECT v.idventa, v.num_comprobante, v.fecha_hora as fecha, v.total_venta, v.estado,
                       p.nombre as cliente, u.nombre as usuario, v.tipo_comprobante, v.forma_pago
                FROM venta v
                INNER JOIN persona p ON v.idcliente = p.idpersona
                INNER JOIN usuario u ON v.idusuario = u.idusuario
                WHERE v.idsucursal = :agencyId 
                AND v.estado = 'Aceptado'
                AND DATE(v.fecha_hora) BETWEEN :start AND :end
                ORDER BY v.idventa DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':agencyId' => $agencyId,
            ':start' => $startDate,
            ':end' => $endDate
        ]);

        return $stmt->fetchAll();
    }

    public function getDetails($id)
    {
        $sql = "SELECT v.*, p.nombre as cliente, p.num_documento, p.direccion, p.telefono, p.email,
                       s.nombre as sucursal_nombre, s.direccion as sucursal_direccion, s.telefono as sucursal_telefono, s.email as sucursal_email, s.nombre_comercial,
                       u.nombre as usuario_nombre
                FROM venta v
                INNER JOIN persona p ON v.idcliente = p.idpersona
                INNER JOIN sucursal s ON v.idsucursal = s.idsucursal
                INNER JOIN usuario u ON v.idusuario = u.idusuario
                WHERE v.idventa = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $header = $stmt->fetch();

        if (!$header) return null;

        $sql_items = "SELECT dv.*, a.nombre as producto
                      FROM detalle_venta dv
                      INNER JOIN articulo a ON dv.idarticulo = a.idarticulo
                      WHERE dv.idventa = :id";
        $stmt_items = $this->db->prepare($sql_items);
        $stmt_items->execute([':id' => $id]);
        $header['items'] = $stmt_items->fetchAll();

        return $header;
    }

    public function create($data)
    {
        $this->db->beginTransaction();

        try {
            // Obtener el nombre del usuario para Kardex
            $sql_user = "SELECT nombre FROM usuario WHERE idusuario = :idusuario";
            $stmt_user = $this->db->prepare($sql_user);
            $stmt_user->execute([':idusuario' => $data['idusuario']]);
            $nombreUser = $stmt_user->fetchColumn() ?: 'Sistema';

            $fecha_hora_kardex = $data['fecha_hora'] ?? date('Y-m-d H:i:s');

            // 1. Get Correlativo for the specific document type (Envio or Factura)
            // Note: In the legacy system, it depends on idsucursal and the column in add_correlativo
            $type = $data['tipo_comprobante'] ?? 'Envio';
            $col = ($type === 'Factura') ? 'num_factura' : 'num_envio';

            $sql_corr_up = "UPDATE add_correlativo SET $col = $col + 1 WHERE idsucursal = :agencyId";
            $stmt_corr_up = $this->db->prepare($sql_corr_up);
            $stmt_corr_up->execute([':agencyId' => $data['idsucursal']]);

            $sql_corr_get = "SELECT $col FROM add_correlativo WHERE idsucursal = :agencyId";
            $stmt_corr_get = $this->db->prepare($sql_corr_get);
            $stmt_corr_get->execute([':agencyId' => $data['idsucursal']]);
            $num_comprobante = $stmt_corr_get->fetchColumn();

            // 2. Insert Header
            $sql = "INSERT INTO venta (
                        idcliente, idusuario, idsucursal, tipo_comprobante, num_comprobante, 
                        fecha_hora, total_venta, total_ventades, estado, forma_pago,
                        cefectivo, rescambio, ccredito, ctarjeta, ctransferencia,
                        tipo_pagoBacVisaNet, opcionesAdicionales, observacion_credito,
                        tipo_entrega, idvendedor, comentario_venta, tipo_venta_operacion,
                        fecha_creacion, saldo_venta
                    ) VALUES (
                        :idcliente, :idusuario, :idsucursal, :tipo_comprobante, :num_comprobante,
                        :fecha_hora, :total_venta, :total_ventades, 'Aceptado', :forma_pago,
                        :cefectivo, :rescambio, :ccredito, :ctarjeta, :ctransferencia,
                        :tipo_pagoBacVisaNet, :opcionesAdicionales, :observacion_credito,
                        :tipo_entrega, :idvendedor, :comentario_venta, 'VENTA NORMAL',
                        NOW(), :saldo_venta
                    )";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':idcliente' => $data['idcliente'],
                ':idusuario' => $data['idusuario'],
                ':idsucursal' => $data['idsucursal'],
                ':tipo_comprobante' => $type,
                ':num_comprobante' => $num_comprobante,
                ':fecha_hora' => $data['fecha_hora'] ?? date('Y-m-d H:i:s'),
                ':total_venta' => $data['total_venta'],
                ':total_ventades' => $data['total_ventades'] ?? 0,
                ':forma_pago' => $data['forma_pago'],
                ':cefectivo' => $data['cefectivo'] ?? 0,
                ':rescambio' => $data['rescambio'] ?? 0,
                ':ccredito' => $data['ccredito'] ?? 0,
                ':ctarjeta' => $data['ctarjeta'] ?? 0,
                ':ctransferencia' => $data['ctransferencia'] ?? 0,
                ':tipo_pagoBacVisaNet' => $data['tipo_pagoBacVisaNet'] ?? 'Seleccione Uno',
                ':opcionesAdicionales' => $data['opcionesAdicionales'] ?? '',
                ':observacion_credito' => $data['observacion_credito'] ?? '',
                ':tipo_entrega' => $data['tipo_entrega'] ?? 'Tienda',
                ':idvendedor' => $data['idvendedor'] ?? $data['idusuario'],
                ':comentario_venta' => $data['comentario_venta'] ?? '',
                ':saldo_venta' => ($data['forma_pago'] === 'Credito') ? $data['ccredito'] : 0
            ]);

            $saleId = $this->db->lastInsertId();

            // 3. Insert Details and Update Stock
            foreach ($data['items'] as $item) {
                // Get current stock and cost info
                $sql_info = "SELECT asu.precio_compra, asu.stocksucursal, a.tipo_producto 
                             FROM articuloxsucursal asu 
                             INNER JOIN articulo a ON asu.idarticulo = a.idarticulo
                             WHERE asu.idarticulo = :id AND asu.idsucursal = :agencyId";
                $stmt_info = $this->db->prepare($sql_info);
                $stmt_info->execute([':id' => $item['idarticulo'], ':agencyId' => $data['idsucursal']]);
                $info = $stmt_info->fetch();

                $totalQty = $item['totalcantidadpresentacion'] ?? ($item['cantidad'] * ($item['cantidadpresentacion'] ?? 1));

                $sql_detalle = "INSERT INTO detalle_venta (
                                    idventa, idarticulo, cantidad, precio_venta, descuento, 
                                    stockinven, subtotaldes1, precio_ventaSistema, subtotal1,
                                    cantidadpresentacion, totalcantidadpresentacion, presen, precio_compra
                                ) VALUES (
                                    :idventa, :idarticulo, :cantidad, :precio_venta, :descuento,
                                    :stockinven, :subtotaldes1, :p_sistema, :subtotal1,
                                    :cant_pres, :total_qty, :presen, :p_compra
                                )";

                $stmt_det = $this->db->prepare($sql_detalle);
                $stmt_det->execute([
                    ':idventa' => $saleId,
                    ':idarticulo' => $item['idarticulo'],
                    ':cantidad' => $item['cantidad'],
                    ':precio_venta' => $item['precio_venta'],
                    ':descuento' => $item['descuento'] ?? 0,
                    ':stockinven' => $info['stocksucursal'] ?? 0,
                    ':subtotaldes1' => $item['subtotaldes1'] ?? 0,
                    ':p_sistema' => $item['precio_ventaSistema'] ?? $item['precio_venta'],
                    ':subtotal1' => $item['subtotal1'] ?? ($item['cantidad'] * $item['precio_venta']),
                    ':cant_pres' => $item['cantidadpresentacion'] ?? 1,
                    ':total_qty' => $totalQty,
                    ':presen' => $item['presen'] ?? 'General',
                    ':p_compra' => $info['precio_compra'] ?? 0
                ]);

                // Update Stock if it's a product
                if (($info['tipo_producto'] ?? '') === 'Productos') {
                    $stock_anterior = (float)($info['stocksucursal'] ?? 0);
                    $stock_final = $stock_anterior - $totalQty;

                    $sql_stock = "UPDATE articuloxsucursal SET stocksucursal = stocksucursal - :total_qty 
                                  WHERE idarticulo = :id AND idsucursal = :agencyId";
                    $stmt_stock = $this->db->prepare($sql_stock);
                    $stmt_stock->execute([
                        ':total_qty' => $totalQty,
                        ':id' => $item['idarticulo'],
                        ':agencyId' => $data['idsucursal']
                    ]);

                    // Insert into Kardex
                    $sql_kardex = "INSERT INTO kardex_movimientos (
                                    idarticulo, idsucursal, fecha_hora, concepto, num_documento, 
                                    cantidad_existente, cantidad_modificacion, tipo_modificacion, 
                                    cantidad_final, precio, responsable
                                   ) VALUES (
                                    :idarticulo, :idsucursal, :fecha_hora, 'Salida por Venta (App)', :num_doc,
                                    :cant_exist, :cant_mod, 'Salida', :cant_final, :precio, :responsable
                                   )";
                    $stmt_kardex = $this->db->prepare($sql_kardex);
                    $stmt_kardex->execute([
                        ':idarticulo' => $item['idarticulo'],
                        ':idsucursal' => $data['idsucursal'],
                        ':fecha_hora' => $fecha_hora_kardex,
                        ':num_doc' => $saleId,
                        ':cant_exist' => $stock_anterior,
                        ':cant_mod' => $totalQty,
                        ':cant_final' => $stock_final,
                        ':precio' => $item['precio_venta'],
                        ':responsable' => $nombreUser
                    ]);

                    // Insert into operaciones_compras_ventas
                    $sql_op = "INSERT INTO operaciones_compras_ventas (
                                idingreso, idventa, idtraladosucursal, idtraladosucursal_entrada, iddevolucion,
                                cantidad_compras, cantidad_ventas, cantidad_entrada, cantidad_devolucion, cantidad_salida,
                                stock_inventario, fecha_horaCreacion, idarticulo, idusuario, idsucursal
                               ) VALUES (
                                '0', :idventa, '0', '0', '0',
                                '0', :cant_ventas, '0', '0', '0',
                                :stock_inv, :fecha, :idarticulo, :idusuario, :idsucursal
                               )";
                    $stmt_op = $this->db->prepare($sql_op);
                    $stmt_op->execute([
                        ':idventa' => $saleId,
                        ':cant_ventas' => $totalQty,
                        ':stock_inv' => $stock_anterior,
                        ':fecha' => $fecha_hora_kardex,
                        ':idarticulo' => $item['idarticulo'],
                        ':idusuario' => $data['idusuario'],
                        ':idsucursal' => $data['idsucursal']
                    ]);
                }

                // Check for Recetas (Materia Prima)
                $sql_receta = "SELECT dp.idarticulo as idarticulo_costo, dp.cantidad as cantmateriaprima 
                               FROM produccion p 
                               INNER JOIN detalle_produccion dp ON p.idproduccion = dp.idproduccion
                               WHERE p.idproducto = :idarticulo AND dp.tipo_item = 'Producto'";
                $stmt_receta = $this->db->prepare($sql_receta);
                $stmt_receta->execute([':idarticulo' => $item['idarticulo']]);
                $recetas = $stmt_receta->fetchAll();

                foreach ($recetas as $receta) {
                    $cant_descontar = $item['cantidad'] * $receta['cantmateriaprima'];

                    // Obtener stock actual de la materia prima
                    $sql_stock_mp = "SELECT stocksucursal FROM articuloxsucursal 
                                     WHERE idarticulo = :id AND idsucursal = :agencyId";
                    $stmt_stock_mp = $this->db->prepare($sql_stock_mp);
                    $stmt_stock_mp->execute([
                        ':id' => $receta['idarticulo_costo'],
                        ':agencyId' => $data['idsucursal']
                    ]);
                    $stock_ant_mp = (float)($stmt_stock_mp->fetchColumn() ?: 0);
                    $stock_fin_mp = $stock_ant_mp - $cant_descontar;

                    // Descontar
                    $sql_upd_mp = "UPDATE articuloxsucursal SET stocksucursal = stocksucursal - :cant_descontar 
                                   WHERE idarticulo = :id AND idsucursal = :agencyId";
                    $stmt_upd_mp = $this->db->prepare($sql_upd_mp);
                    $stmt_upd_mp->execute([
                        ':cant_descontar' => $cant_descontar,
                        ':id' => $receta['idarticulo_costo'],
                        ':agencyId' => $data['idsucursal']
                    ]);

                    // Kardex MP
                    // Usamos una nueva preparación para asegurar que exista (por si el if anterior no se ejecutó)
                    $sql_kardex_mp = "INSERT INTO kardex_movimientos (
                                    idarticulo, idsucursal, fecha_hora, concepto, num_documento, 
                                    cantidad_existente, cantidad_modificacion, tipo_modificacion, 
                                    cantidad_final, precio, responsable
                                   ) VALUES (
                                    :idarticulo, :idsucursal, :fecha_hora, 'Salida por Venta App (Materia Prima)', :num_doc,
                                    :cant_exist, :cant_mod, 'Salida', :cant_final, :precio, :responsable
                                   )";
                    $stmt_kardex_mp = $this->db->prepare($sql_kardex_mp);
                    $stmt_kardex_mp->execute([
                        ':idarticulo' => $receta['idarticulo_costo'],
                        ':idsucursal' => $data['idsucursal'],
                        ':fecha_hora' => $fecha_hora_kardex,
                        ':num_doc' => $saleId,
                        ':cant_exist' => $stock_ant_mp,
                        ':cant_mod' => $cant_descontar,
                        ':cant_final' => $stock_fin_mp,
                        ':precio' => 0,
                        ':responsable' => $nombreUser
                    ]);

                    // Operaciones MP
                    $sql_op_mp = "INSERT INTO operaciones_compras_ventas (
                                idingreso, idventa, idtraladosucursal, idtraladosucursal_entrada, iddevolucion,
                                cantidad_compras, cantidad_ventas, cantidad_entrada, cantidad_devolucion, cantidad_salida,
                                stock_inventario, fecha_horaCreacion, idarticulo, idusuario, idsucursal
                               ) VALUES (
                                '0', :idventa, '0', '0', '0',
                                '0', :cant_ventas, '0', '0', '0',
                                :stock_inv, :fecha, :idarticulo, :idusuario, :idsucursal
                               )";
                    $stmt_op_mp = $this->db->prepare($sql_op_mp);
                    $stmt_op_mp->execute([
                        ':idventa' => $saleId,
                        ':cant_ventas' => $cant_descontar,
                        ':stock_inv' => $stock_ant_mp,
                        ':fecha' => $fecha_hora_kardex,
                        ':idarticulo' => $receta['idarticulo_costo'],
                        ':idusuario' => $data['idusuario'],
                        ':idsucursal' => $data['idsucursal']
                    ]);
                }
            }

            $this->db->commit();
            return (int)$saleId;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }


    public function listarVentaxlote(?int $idsector = null, ?int $idruta = null): array
    {

        $sql = "SELECT
                v.idventa,
                v.tipo_comprobante,
                v.serie_comprobante,
                v.num_comprobante,
                v.total_venta,
                v.total_abono,
                v.saldo_venta,
                v.condicion,
                v.estado,
                v.idcliente,
                v.numero_pagos,
                p.nombre AS nombre_cliente,
                p.telefono AS telefono_cliente,
                v.numero_boleta,
                DATE(v.fechapago) AS fechapago,
                v.estadopago,
                DATE(v.fecha_hora) AS fecha,
                v.tipo_banco,
                v.recibo_caja_numero,
                v.numero_ecoFactura,
                u.nombre AS nomusuario,
                s.nombre AS nomSucursal,
                r.nombre AS nombRuta,
                sec.nombre AS nomSector
            FROM venta v
            INNER JOIN persona p ON v.idcliente = p.idpersona
            INNER JOIN usuario u ON u.idusuario = v.idusuario
            INNER JOIN sucursal s ON s.idsucursal = v.idsucursal
            LEFT JOIN ruta_visita r ON r.idruta = p.idruta
            LEFT JOIN sector sec ON sec.idsector = p.idsector
            WHERE v.estado <> 'Anulado'
              AND v.forma_pago = 'Credito'
              AND v.estadopago <> 'Pago Aplicado'";

        $params = [];

        if ($idsector !== null) {
            $sql .= " AND p.idsector = :idsector";
            $params[':idsector'] = $idsector;
        }

        if ($idruta !== null) {
            $sql .= " AND p.idruta = :idruta";
            $params[':idruta'] = $idruta;
        }

        $sql .= " ORDER BY v.idventa DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }



    public function guardaryeditarxlote(array $abonos, int $idusuario, int $idsucursal): array
    {
        date_default_timezone_set('America/Guatemala');
        $fechaHora = date('Y-m-d H:i:s');

        $sqlInsert = "INSERT INTO cta_cobrar (
                idventa,
                idcliente,
                total_venta,
                total_abono,
                saldo_venta,
                tipo_pago,
                fechapago,
                tipo_banco,
                numero_boleta,
                recibo_caja_numero,
                descripcion,
                idusuario,
                condicion,
                idsucursal,
                fecha_creacion
            ) VALUES (
                :idventa,
                :idcliente,
                :total_venta,
                :total_abono,
                :saldo_venta,
                :tipo_pago,
                :fechapago,
                :tipo_banco,
                :numero_boleta,
                :recibo_caja_numero,
                :descripcion,
                :idusuario,
                1,
                :idsucursal,
                :fecha_creacion
            )";

        $sqlVenta = "SELECT idcliente, total_venta, saldo_venta
                 FROM venta
                 WHERE idventa = :idventa
                   AND estado <> 'Anulado'
                   AND forma_pago = 'Credito'
                 FOR UPDATE";

        $sqlUpdate = "UPDATE venta SET
                    total_abono = COALESCE(total_abono, 0) + :total_abono,
                    saldo_venta = :saldo_venta,
                    cta_cobrar_descripcion = :descripcion,
                    estadopago = :estadopago
                  WHERE idventa = :idventa";

        $totalRegistrados = 0;
        $comprobantes = [];

        try {

            $this->db->beginTransaction();

            $stmtInsert = $this->db->prepare($sqlInsert);
            $stmtVenta = $this->db->prepare($sqlVenta);
            $stmtUpdate = $this->db->prepare($sqlUpdate);

            $ventasProcesadas = [];

            foreach ($abonos as $abono) {

                $idventa = (int)$abono['idventa'];
                $idcliente = (int)$abono['idcliente'];

                if (isset($ventasProcesadas[$idventa])) {
                    throw new \Exception(
                        "Venta duplicada en el lote: " . $idventa
                    );
                }

                $ventasProcesadas[$idventa] = true;

                $montoAbono = round(
                    (float)$abono['total_abono'],
                    2
                );

                if ($montoAbono <= 0) {
                    throw new \Exception(
                        "El abono debe ser mayor que cero"
                    );
                }

                $stmtVenta->execute([
                    ':idventa' => $idventa
                ]);

                $venta = $stmtVenta->fetch(\PDO::FETCH_ASSOC);

                $stmtVenta->closeCursor();

                if (!$venta) {
                    throw new \Exception(
                        "Venta no encontrada o no válida: " . $idventa
                    );
                }

                if ((int)$venta['idcliente'] !== $idcliente) {
                    throw new \Exception(
                        "El cliente no corresponde a la venta: " . $idventa
                    );
                }

                $saldoAnterior = round(
                    (float)$venta['saldo_venta'],
                    2
                );

                if ($montoAbono > $saldoAnterior) {
                    throw new \Exception(
                        "El abono supera el saldo de la venta: " . $idventa
                    );
                }

                $nuevoSaldo = round(
                    $saldoAnterior - $montoAbono,
                    2
                );

                $estadopago = $nuevoSaldo == 0
                    ? 'Pago Aplicado'
                    : 'Pendiente Pago';

                $stmtInsert->execute([
                    ':idventa' => $idventa,
                    ':idcliente' => $idcliente,
                    ':total_venta' => $venta['total_venta'],
                    ':total_abono' => $montoAbono,
                    ':saldo_venta' => $nuevoSaldo,
                    ':tipo_pago' => $abono['tipo_pago'],
                    ':fechapago' => $abono['fechapago'],
                    ':tipo_banco' => $abono['tipo_banco'] ?? '',
                    ':numero_boleta' => $abono['numero_boleta'] ?? '',
                    ':recibo_caja_numero' => $abono['recibo_caja_numero'] ?? '',
                    ':descripcion' => $abono['descripcion'] ?? '',
                    ':idusuario' => $idusuario,
                    ':idsucursal' => $idsucursal,
                    ':fecha_creacion' => $fechaHora
                ]);

                // Obtener el ID del abono recién registrado
                $idcta_cobrar = (int)$this->db->lastInsertId();

                $stmtUpdate->execute([
                    ':total_abono' => $montoAbono,
                    ':saldo_venta' => $nuevoSaldo,
                    ':descripcion' => $abono['descripcion'] ?? '',
                    ':estadopago' => $estadopago,
                    ':idventa' => $idventa
                ]);

                // Guardar los datos para los comprobantes
                $comprobantes[] = [
                    "idcta_cobrar" => $idcta_cobrar,
                    "idventa" => $idventa,
                    "idcliente" => $idcliente,
                    "total_abono" => $montoAbono,
                    "saldo_venta" => $nuevoSaldo,
                    "fecha" => $fechaHora
                ];

                $totalRegistrados++;
            }

            $this->db->commit();

            return [
                "status" => "success",
                "message" => "Abonos registrados correctamente",
                "total_registrados" => $totalRegistrados,
                "comprobantes" => $comprobantes
            ];
        } catch (\Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }




    public function listarAbonos($fecha_inicio, $fecha_fin, $idusuario, $idsucursal): array
    {
        $sql = "SELECT
                c.idcta_cobrar,
                c.total_venta,
                c.total_abono,
                c.saldo_venta,
                c.idventa,
                c.condicion,
                c.fecha_creacion,
                c.tipo_pago,
                c.fechapago,
                c.numero_boleta,
                c.recibo_caja_numero,
                c.descripcion,
                c.idusuario,
                c.idsucursal,
                u.nombre AS user,
                s.nombre AS sucursales,
                p.nombre AS clientes
            FROM cta_cobrar c
            INNER JOIN usuario u
                ON u.idusuario = c.idusuario
            INNER JOIN sucursal s
                ON s.idsucursal = c.idsucursal
            INNER JOIN persona p
                ON p.idpersona = c.idcliente
            WHERE c.fecha_creacion >= :fecha_inicio
              AND c.fecha_creacion < DATE_ADD(:fecha_fin, INTERVAL 1 DAY)
              AND c.idusuario = :idusuario
              AND c.idsucursal = :idsucursal
            ORDER BY c.idcta_cobrar DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':fecha_inicio' => $fecha_inicio,
            ':fecha_fin' => $fecha_fin,
            ':idusuario' => $idusuario,
            ':idsucursal' => $idsucursal
        ]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }



    public function corteAbonos($fecha_inicio, $fecha_fin, $idusuario, $idsucursal): array
    {
        $sql = "SELECT
                c.tipo_pago,
                COUNT(*) AS cantidad_abonos,
                COALESCE(SUM(c.total_abono), 0) AS total_recibido
            FROM cta_cobrar c
            WHERE c.fecha_creacion >= :fecha_inicio
              AND c.fecha_creacion < DATE_ADD(:fecha_fin, INTERVAL 1 DAY)
              AND c.idusuario = :idusuario
              AND c.idsucursal = :idsucursal
              AND c.condicion = 1
            GROUP BY c.tipo_pago
            ORDER BY c.tipo_pago ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':fecha_inicio' => $fecha_inicio,
            ':fecha_fin' => $fecha_fin,
            ':idusuario' => $idusuario,
            ':idsucursal' => $idsucursal
        ]);

        $formasPago = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $sqlUsuario = "SELECT nombre
                   FROM usuario
                   WHERE idusuario = :idusuario
                   LIMIT 1";

        $stmtUsuario = $this->db->prepare($sqlUsuario);
        $stmtUsuario->execute([
            ':idusuario' => $idusuario
        ]);

        $nombreUsuario = $stmtUsuario->fetchColumn();

        $sqlSucursal = "SELECT nombre
                    FROM sucursal
                    WHERE idsucursal = :idsucursal
                    LIMIT 1";

        $stmtSucursal = $this->db->prepare($sqlSucursal);
        $stmtSucursal->execute([
            ':idsucursal' => $idsucursal
        ]);

        $nombreSucursal = $stmtSucursal->fetchColumn();

        $totalGeneral = 0;
        $cantidadGeneral = 0;

        foreach ($formasPago as $pago) {
            $totalGeneral += (float)$pago['total_recibido'];
            $cantidadGeneral += (int)$pago['cantidad_abonos'];
        }

        return [
            "fecha_inicio" => $fecha_inicio,
            "fecha_fin" => $fecha_fin,
            "idusuario" => (int)$idusuario,
            "usuario" => $nombreUsuario ?: null,
            "idsucursal" => (int)$idsucursal,
            "sucursal" => $nombreSucursal ?: null,
            "formas_pago" => $formasPago,
            "cantidad_abonos" => $cantidadGeneral,
            "total_general" => round($totalGeneral, 2)
        ];
    }
}
