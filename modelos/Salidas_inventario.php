<?php
ob_start();
require_once __DIR__ . '/../config/SessionControl.php'; // ✅ esto controla el inicio y expiración de sesión

//Incluímos inicialmente la conexión a la base de datos
require "../config/Conexion.php";

if (!isset($_SESSION["nombre"])) {
    die('No tienes acceso favor volver a logearte');
}

class Salidas_inventario
{
    //Implementamos nuestro constructor
    public function __construct() {}

    //Implementamos un método para insertar registros
    public function insertar($idusuario_salida, $descripcion_salida_product, $tipo_operacion, $datosArticulos)
    {
        date_default_timezone_set('America/Guatemala');
        $fechaHora = date('Y-m-d H:i:s');

        @session_start();
        $idusuario_session = $_SESSION["idusuario"];
        $sqlUsuarioK = "SELECT nombre FROM usuario WHERE idusuario='" . $idusuario_session . "'";
        $resUser = ejecutarConsultaSimpleFila($sqlUsuarioK);
        $nombreUser = $resUser ? $resUser["nombre"] : 'Sistema';

        $sql = "INSERT INTO venta_salida (idusuario,fecha_hora,observacion_credito,
        idusuario_creacion,idsucursal,tipo_operacion)
        VALUES ('$idusuario_salida',NOW(),'$descripcion_salida_product',
        '" . $_SESSION["idusuario"] . "','" . $_SESSION["idsucursal"] . "','$tipo_operacion')";
        $idtraladosucursalnew = ejecutarConsulta_retornarID($sql);

        $num_elementos = 0;
        $sw = true;

        if ($idtraladosucursalnew) {
            $articulos = $datosArticulos['articulos'];
            $numArticulos = count($articulos['idarticulo']);
            for ($i = 0; $i < $numArticulos; $i++) {
                $idarticulo = $articulos['idarticulo'][$i];
                $cantidadpresentacion = $articulos['cantidadpresentacion'][$i];
                $cantidad = $articulos['cantidad'][$i];
                $totalcantidadpresentacion = $articulos['totalcantidadpresentacion'][$i];
                $presentacion = $articulos['presentacion'][$i];
                $descripcion_detalle = $articulos['descripcion_detalle'][$i];
                $tipo_op_detalle = isset($articulos['tipo_operacion'][$i]) && !empty($articulos['tipo_operacion'][$i]) ? $articulos['tipo_operacion'][$i] : $tipo_operacion;
                $idsucursal_actual = isset($articulos['idsucursal'][$i]) && !empty($articulos['idsucursal'][$i]) ? $articulos['idsucursal'][$i] : $_SESSION["idsucursal"];

                $sql_detalle = "INSERT INTO detalle_venta_salida(idventa_salida,idarticulo,cantidad,descripcion_detalle,cantidadpresentacion,totalcantidadpresentacion,
                presen,tipo_operacion,idsucursal) 
                VALUES ('$idtraladosucursalnew','$idarticulo','$cantidad','$descripcion_detalle','$cantidadpresentacion','$totalcantidadpresentacion',
                '$presentacion','$tipo_op_detalle','$idsucursal_actual')";
                if (!ejecutarConsulta($sql_detalle)) {
                    $sql_detalle_fallback = "INSERT INTO detalle_venta_salida(idventa_salida,idarticulo,cantidad,descripcion_detalle,cantidadpresentacion,totalcantidadpresentacion,
                    presen) 
                    VALUES ('$idtraladosucursalnew','$idarticulo','$cantidad','$descripcion_detalle','$cantidadpresentacion','$totalcantidadpresentacion',
                    '$presentacion')";
                    ejecutarConsulta($sql_detalle_fallback);
                }

                $sql_detalleoperaciones = "INSERT INTO operaciones_compras_ventas(idventa_salida,
                cantidad_ventas_salidas,fecha_horaCreacion,idarticulo,idusuario,idsucursal,nota) 
                VALUES ('$idtraladosucursalnew','$totalcantidadpresentacion','$fechaHora',
                '$idarticulo','" . $_SESSION["idusuario"] . "','$idsucursal_actual','Ajuste Inv - $tipo_op_detalle')";
                ejecutarConsulta($sql_detalleoperaciones);
                //print_r($sql_detalleoperaciones);

                // Obtener stock y precio anterior
                $sqlArticulo1 = "SELECT precio_compra, stocksucursal FROM articuloxsucursal 
                WHERE idarticulo='$idarticulo' AND idsucursal='$idsucursal_actual'";
                $Articulo1 = ejecutarConsultaSimpleFila($sqlArticulo1);
                $stocksucursal_anterior = $Articulo1 ? $Articulo1["stocksucursal"] : 0;
                $precio_compra = $Articulo1 ? $Articulo1["precio_compra"] : 0;

                if ($tipo_op_detalle == 'Salida') {
                    $sqlArticuloStock = "UPDATE articuloxsucursal SET 
                    stocksucursal = stocksucursal - " . $totalcantidadpresentacion . "
                    WHERE idarticulo ='$idarticulo'  and idsucursal='$idsucursal_actual' ";
                    ejecutarConsulta($sqlArticuloStock);

                    $kardex_stock_final = $stocksucursal_anterior - $totalcantidadpresentacion;
                    $sqlInsertKardex = "INSERT INTO kardex_movimientos 
                    (idarticulo, idsucursal, fecha_hora, concepto, num_documento, cantidad_existente, cantidad_modificacion, 
                    tipo_modificacion, cantidad_final, precio, responsable)
                    VALUES 
                    ('$idarticulo', '$idsucursal_actual', '$fechaHora', 'Ajuste Inv - Salida', '$idtraladosucursalnew', 
                    '$stocksucursal_anterior', '$totalcantidadpresentacion', 'Salida', '$kardex_stock_final', 
                    '$precio_compra', '$nombreUser')";
                    ejecutarConsulta($sqlInsertKardex);
                } else {
                    $sqlArticuloStock = "UPDATE articuloxsucursal SET 
                    stocksucursal = stocksucursal + " . $totalcantidadpresentacion . "
                    WHERE idarticulo ='$idarticulo'  and idsucursal='$idsucursal_actual' ";
                    ejecutarConsulta($sqlArticuloStock);

                    $kardex_stock_final = $stocksucursal_anterior + $totalcantidadpresentacion;
                    $sqlInsertKardex = "INSERT INTO kardex_movimientos 
                    (idarticulo, idsucursal, fecha_hora, concepto, num_documento, cantidad_existente, cantidad_modificacion, 
                    tipo_modificacion, cantidad_final, precio, responsable)
                    VALUES 
                    ('$idarticulo', '$idsucursal_actual', '$fechaHora', 'Ajuste Inv - Ingreso', '$idtraladosucursalnew', 
                    '$stocksucursal_anterior', '$totalcantidadpresentacion', 'Ingreso', '$kardex_stock_final', 
                    '$precio_compra', '$nombreUser')";
                    ejecutarConsulta($sqlInsertKardex);
                }
            }
        }

        return $idtraladosucursalnew;
    }

    public function editarSalida(
        $idtraladosucursal,
        $idsucursal,
        $fecha_hora,
        $descripcion_salida_producto,
        $idusuario,
        $idsucursalorigen,
        $datosArticulos,
        $total_venta_r
    ) {
        date_default_timezone_set('America/Guatemala');
        $fechaHora = date('Y-m-d H:i:s');
        //ACTUALIZAR EN LA TABLA PADRE
        $sqlUpdate = "UPDATE traslado_sucursal SET 
                            idsucursaldestino='$idsucursal',
                            idusuario='$idusuario',
                            idsucursalorigen='$idsucursalorigen',
                            fecha_hora = '$fecha_hora',
                            descripcion_salida_producto = '$descripcion_salida_producto',
                            total_venta = '$total_venta_r'
                        WHERE idtraladosucursal = '$idtraladosucursal'";
        ejecutarConsulta($sqlUpdate);

        //ELIMINAR EL DETALLE e INSERTAR DE NUEVO
        $sqlDetalleIngresoElimminar = "DELETE from detalle_traslado_sucursal where idtraladosucursal=" . $idtraladosucursal . "";
        ejecutarConsulta($sqlDetalleIngresoElimminar);

        $sqlDetalleIngresoElimminar = "DELETE from operaciones_compras_ventas where idtraladosucursal=" . $idtraladosucursal . "";
        ejecutarConsulta($sqlDetalleIngresoElimminar);

        //INSERTAR
        $num_elementos = 0;
        $sw = true;
        if ($idtraladosucursal) {
            $articulos = $datosArticulos['articulos'];
            $numArticulos = count($articulos['idarticulo']);
            for ($i = 0; $i < $numArticulos; $i++) {
                $idarticulo = $articulos['idarticulo'][$i];
                $cantidadpresentacion = $articulos['cantidadpresentacion'][$i];
                $cantidad = $articulos['cantidad'][$i];
                $totalcantidadpresentacion = $articulos['totalcantidadpresentacion'][$i];
                $presentacion = $articulos['presentacion'][$i];
                $descripcion_detalle = $articulos['descripcion_detalle'][$i];
                $precio_venta = $articulos['precio_venta'][$i];

                $sqlArticulo1 = "SELECT 
                            asu.precio_compra as pc_anterior, 
                            asu.stocksucursal 
                        FROM articuloxsucursal asu
                    WHERE asu.idarticulo='$idarticulo'  and asu.idsucursal='" . $_SESSION["idsucursal"] . "' ";
                $Articulo1 = ejecutarConsultaSimpleFila($sqlArticulo1);
                $stocksucursal_anterior = $Articulo1["stocksucursal"];

                $sql_detalle = "INSERT INTO detalle_traslado_sucursal(idtraladosucursal, idarticulo,cantidad,descripcion_detalle,
                idsucursalorigen,idsucursaldestino,precio_venta,cantidadpresentacion,
                totalcantidadpresentacion,presentacion) 
                VALUES ('$idtraladosucursal', '$idarticulo','$cantidad','$descripcion_detalle','$idsucursalorigen',
                '$idsucursal','$precio_venta','$cantidadpresentacion','$totalcantidadpresentacion',
                '$presentacion')";
                ejecutarConsulta($sql_detalle) or $sw = false;


                $sql_detalleoperaciones = "INSERT INTO operaciones_compras_ventas(idingreso,
                                                                                idventa,idtraladosucursal,idtraladosucursal_entrada,
                                                                                iddevolucion,cantidad_compras,cantidad_ventas,cantidad_entrada,
                                                                                cantidad_devolucion,cantidad_salida,stock_inventario,fecha_horaCreacion,
                                                                                idarticulo,idusuario,idsucursal) 
                                                                        VALUES ('0','0','$idtraladosucursal',
                                                                                '0','0','0','0','0','0',
                                                                                '$totalcantidadpresentacion',
                                                                                '$stocksucursal_anterior',
                                                                                '$fechaHora',
                                                                                '$idarticulo',
                                                                                '$idusuario',
                                                                                '" . $_SESSION["idsucursal"] . "')";
                ejecutarConsulta($sql_detalleoperaciones);
            }
        }
        return $idtraladosucursal;
    }


    //Implementamos un método para anular la venta
    public function anular($idventa_salida)
    {
        date_default_timezone_set('America/Guatemala');
        $fechaHora = date('Y-m-d H:i:s');

        @session_start();
        $idusuario_session = $_SESSION["idusuario"];
        $sqlUsuarioK = "SELECT nombre FROM usuario WHERE idusuario='" . $idusuario_session . "'";
        $resUser = ejecutarConsultaSimpleFila($sqlUsuarioK);
        $nombreUser = $resUser ? $resUser["nombre"] : 'Sistema';

        $sqlVenta = "SELECT tipo_operacion FROM venta_salida WHERE idventa_salida='$idventa_salida'";
        $ventaResult = ejecutarConsultaSimpleFila($sqlVenta);
        $tipo_operacion = isset($ventaResult['tipo_operacion']) ? $ventaResult['tipo_operacion'] : 'Salida'; // Default Salida por retrocompatibilidad

        $sql = "UPDATE venta_salida SET estado='Anulado',condicion='0' WHERE idventa_salida='$idventa_salida'";
        ejecutarConsulta($sql);

        $sqlDetalleIngresoElimminar = "UPDATE operaciones_compras_ventas SET estado='Anulado' where idventa_salida=" . $idventa_salida . "";
        ejecutarConsulta($sqlDetalleIngresoElimminar);

        $sqlDetalleingreso = "SELECT * FROM detalle_venta_salida WHERE idventa_salida='$idventa_salida'";
        $Detalle = ejecutarConsulta($sqlDetalleingreso);

        while ($reg = $Detalle->fetch_object()) {
            $idsucursal_actual = (isset($reg->idsucursal) && !empty($reg->idsucursal)) ? $reg->idsucursal : $_SESSION["idsucursal"];
            $idarticulo = $reg->idarticulo;
            $totalcantidadpresentacion = $reg->totalcantidadpresentacion;
            $tipo_op_detalle = (isset($reg->tipo_operacion) && !empty($reg->tipo_operacion)) ? $reg->tipo_operacion : $tipo_operacion;

            $sqlArticulo1 = "SELECT precio_compra, stocksucursal FROM articuloxsucursal WHERE idarticulo='$idarticulo' AND idsucursal='$idsucursal_actual'";
            $Articulo1 = ejecutarConsultaSimpleFila($sqlArticulo1);
            $stocksucursal_anterior = $Articulo1 ? $Articulo1["stocksucursal"] : 0;
            $precio_compra = $Articulo1 ? $Articulo1["precio_compra"] : 0;

            if ($tipo_op_detalle == 'Salida') {
                $updateArticuloDetalle = "UPDATE articuloxsucursal SET 
                                                stocksucursal = stocksucursal + " . $totalcantidadpresentacion . "
                                            WHERE idarticulo = " . $idarticulo . " 
                                            AND idsucursal = '" . $idsucursal_actual . "'";
                ejecutarConsulta($updateArticuloDetalle);

                $kardex_stock_final = $stocksucursal_anterior + $totalcantidadpresentacion;
                $sqlInsertKardex = "INSERT INTO kardex_movimientos 
                (idarticulo, idsucursal, fecha_hora, concepto, num_documento, cantidad_existente, cantidad_modificacion, 
                tipo_modificacion, cantidad_final, precio, responsable)
                VALUES 
                ('$idarticulo', '$idsucursal_actual', '$fechaHora', 'Ingreso por Anulación de Ajuste Inv ', '$idventa_salida', 
                '$stocksucursal_anterior', '$totalcantidadpresentacion', 'Ingreso', '$kardex_stock_final', 
                '$precio_compra', '$nombreUser')";
                ejecutarConsulta($sqlInsertKardex);
            } else {
                $updateArticuloDetalle = "UPDATE articuloxsucursal SET 
                                                stocksucursal = stocksucursal - " . $totalcantidadpresentacion . "
                                            WHERE idarticulo = " . $idarticulo . " 
                                            AND idsucursal = '" . $idsucursal_actual . "'";
                ejecutarConsulta($updateArticuloDetalle);

                $kardex_stock_final = $stocksucursal_anterior - $totalcantidadpresentacion;
                $sqlInsertKardex = "INSERT INTO kardex_movimientos 
                (idarticulo, idsucursal, fecha_hora, concepto, num_documento, cantidad_existente, cantidad_modificacion, 
                tipo_modificacion, cantidad_final, precio, responsable)
                VALUES 
                ('$idarticulo', '$idsucursal_actual', '$fechaHora', 'Salida por Anulación de Ajuste Inv ', '$idventa_salida', 
                '$stocksucursal_anterior', '$totalcantidadpresentacion', 'Salida', '$kardex_stock_final', 
                '$precio_compra', '$nombreUser')";
                ejecutarConsulta($sqlInsertKardex);
            }
        }

        return ($sql);
    }




    //Implementar un método para listar los registros
    public function listar($fecha_inicio, $fecha_fin)
    {
        $sql = "SELECT
            vs.idventa_salida,
            vs.idusuario,
            vs.idusuario_creacion,
            vs.observacion_credito,
            u1.nombre AS us_creacion,
            u2.nombre AS us_salida,
            vs.estado,
	        vs.condicion,
            vs.tipo_operacion,
            DATE(vs.fecha_hora) AS fecha
        FROM venta_salida vs
        INNER JOIN usuario u1 ON vs.idusuario = u1.idusuario
        INNER JOIN usuario u2 ON vs.idusuario_creacion = u2.idusuario
        WHERE DATE(vs.fecha_hora)>='$fecha_inicio' AND DATE(vs.fecha_hora)<='$fecha_fin' and vs.idsucursal='" . $_SESSION["idsucursal"] . "'";
        return ejecutarConsulta($sql);
    }

    public function salidaprosucursalcabecera($idventa_salida)
    {
        $sql = "SELECT 
                v.idventa_salida,
                v.idcliente,
                v.idusuario,
                u.nombre AS usuario,
                v.idusuario_creacion,
                (SELECT u1.nombre FROM usuario u1 WHERE u1.idusuario=v.idusuario_creacion limit 1) AS user_creacion,
                v.idsucursal,
                (v.fecha_hora) AS fecha,
                v.observacion_credito,
                v.condicion,
                v.estado,
                s.nombre as sucursal_nombre,
                v.tipo_operacion,
            s.imagen as sucursal_imagen,
            s.direccion as sucursal_direccion,
            s.telefono as sucursal_telefono,
            s.email as sucursal_email,
            s.nit as sucursal_nit,
            s.nombre_fel,
            c.empresadesarrollo
            FROM venta_salida v              
            INNER JOIN usuario u ON u.idusuario=v.idusuario
            INNER JOIN sucursal s ON s.idsucursal=v.idsucursal
            inner join certificador c on c.idsucursal=v.idsucursal
            WHERE v.idventa_salida='$idventa_salida' and c.condicion='1'";
        return ejecutarConsulta($sql);
    }

    public function salidaprosucursaltadetalle($idventa_salida)
    {
        $sql = "SELECT 
                d.*,
                IF(d.presen IS NULL OR d.presen = '', '.', d.presen) AS presen,
                IF(d.tipo_operacion IS NULL OR d.tipo_operacion = '', v.tipo_operacion, d.tipo_operacion) AS tipo_operacion_detalle,
                IFNULL(sd.nombre, sv.nombre) AS sucursal_detalle,
                a.codigo,
                a.nombre AS articulo
            FROM detalle_venta_salida d
            INNER JOIN venta_salida v ON v.idventa_salida=d.idventa_salida
            INNER JOIN articulo a ON a.idarticulo=d.idarticulo
            LEFT JOIN sucursal sd ON sd.idsucursal=d.idsucursal
            LEFT JOIN sucursal sv ON sv.idsucursal=v.idsucursal
            WHERE v.idventa_salida='$idventa_salida'";
        return ejecutarConsulta($sql);
    }

    public function selectSucursal()
    {
        $sql = "SELECT * FROM sucursal WHERE condicion='1'";
        return ejecutarConsulta($sql);
    }



    public function listarxfechasucursal($fecha_inicio, $fecha_fin, $idsucursal)
    {
        $sql = "SELECT 
                ts.idtraladosucursal,
                ts.idsucursaldestino,
                (select s1.nombre from sucursal s1 where s1.idsucursal=ts.idsucursaldestino limit 0,1 ) as nombresucursaldestino,
                ts.idusuario,
                u.nombre as usuario,
                ts.idsucursalorigen,
                (select s1.nombre from sucursal s1 where s1.idsucursal=ts.idsucursalorigen limit 0,1 ) as nombresucursalorigen,
                DATE(ts.fecha_hora) as fecha,
                ts.estado,
                ts.descripcion_salida_producto,
                ts.total_venta
                FROM traslado_sucursal ts 
                INNER JOIN usuario u on u.idusuario=ts.idusuario 
                where  DATE(ts.fecha_hora)>='$fecha_inicio' AND DATE(ts.fecha_hora)<='$fecha_fin' and ts.idsucursalorigen='$idsucursal'
                ORDER by ts.idtraladosucursal desc ";
        return ejecutarConsulta($sql);
    }

    public function listarxfechasucursalDetalle($fecha_inicio, $fecha_fin, $idsucursal)
    {
        $sql = "SELECT 
                d.id_detalle_traslado_sucursal,
                d.idtraladosucursal,
                d.idarticulo,
                d.cantidad,
                d.descripcion_detalle,
                d.idsucursalorigen,
                d.idsucursaldestino,
                d.precio_venta,
                a.codigo,
                a.nombre AS articulo,
                ts.estado,
                date(ts.fecha_hora) AS fecha
                FROM traslado_sucursal ts 
                INNER JOIN detalle_traslado_sucursal d ON d.idtraladosucursal=ts.idtraladosucursal
                INNER JOIN articulo a ON a.idarticulo=d.idarticulo
                where  DATE(ts.fecha_hora)>='$fecha_inicio' 
                     AND DATE(ts.fecha_hora)<='$fecha_fin' 
                     and ts.idsucursalorigen='$idsucursal'
                ORDER by ts.idtraladosucursal desc ";
        return ejecutarConsulta($sql);
    }

    public function mostrar($idtraladosucursal)
    {
        $sql = "SELECT 
            t.idtraladosucursal,
            t.idsucursaldestino,
            t.idusuario,
            t.idsucursalorigen,
            DATE(t.fecha_hora) AS fecha,
            t.estado,
            t.descripcion_salida_producto,
            t.total_venta
        FROM traslado_sucursal t 	
        WHERE t.idtraladosucursal = '$idtraladosucursal'";
        return ejecutarConsultaSimpleFila($sql);
    }

    public function detallecotizacionparaventa($idtraladosucursal)
    {

        $sqldetalle = "SELECT 
            d.*,
            CONCAT(a.nombre, ' ', aa.descripcion_2) AS nombre,
            aa.precio_venta AS pv,
            aa.stock_unidad,
            aa.precio_unidad,
            aa.stock_blister,
            aa.precio_blister,
            aa.stock_caja,
            aa.precio_caja,
            aa.stock_fardo,
            aa.precio_fardo,
            aa.stock_sacos,
            aa.precio_sacos,
            aa.stock_paquete,
            aa.precio_paquete,
            aa.stocksucursal
        FROM detalle_traslado_sucursal d 
        INNER JOIN articulo a ON d.idarticulo = a.idarticulo
        inner JOIN articuloxsucursal aa ON d.idarticulo = aa.idarticulo
        WHERE d.idtraladosucursal = '$idtraladosucursal' 
        AND aa.idsucursal = '" . $_SESSION["idsucursal"] . "'";

        $rspta = ejecutarConsulta($sqldetalle);
        $rows = array();
        while ($reg = $rspta->fetch_object()) {
            $rows[] = $reg;
        }
        return $rows;
    }

    public function selecUsuarioSalida($idusuario_excluir)
    {
        $sql = "SELECT * FROM usuario WHERE condicion = 1 ";
        return ejecutarConsulta($sql);
    }
}
