<?php
//Activamos el almacenamiento en el buffer
ob_start();
require_once __DIR__ . '/../config/SessionControl.php'; // ✅ esto controla el inicio y expiración de sesión

if (!isset($_SESSION["nombre"]))
{
  header("Location: login.html");
}
else
{
require 'header.php';
 
if ($_SESSION['reportes']==1)
{
?>
<!--Contenido-->
      <!-- Content Wrapper. Contains page content -->
      <div class="content-wrapper">        
        <!-- Main content -->
        <section class="content">
            <div class="row">
              <div class="col-md-12">
                  <div class="box">
                        <div class=" with-border box box-primary">
                          <section class="content-header">
                          <h1>
                          Articulos mas Comprados x Proveedor
                          <small>Compras</small>
                          </h1>
                          <ol class="breadcrumb">
                          <li><a href="escritorio.php"><i class="fa fa-dashboard"></i> Inicio</a></li>
                          <li class="active">Articulos mas Comprados x Proveedor</li>
                          </ol>

                          </section>                                                
                        </div> 
                    <!-- /.col -->                    

                    <!-- /.box-header -->
                    <!-- centro -->
                    <div class="panel-body table-responsive" id="listadoregistros">
                        <div class="row">
                          <div class="form-group col-lg-3 col-md-3 col-sm-6 col-xs-12">
                            <label>Fecha Inicio</label>
                            <input type="date" class="form-control" name="fecha_inicio" id="fecha_inicio" value="<?php echo date("Y-m-d"); ?>">
                          </div>
                          <div class="form-group col-lg-3 col-md-3 col-sm-6 col-xs-12">
                            <label>Fecha Fin</label>
                            <input type="date" class="form-control" name="fecha_fin" id="fecha_fin" value="<?php echo date("Y-m-d"); ?>">
                          </div>
                          <div class="form-group col-lg-3 col-md-3 col-sm-6 col-xs-12">
                              <label>Proveedor:</label>
                              <select id="idproveedor" name="idproveedor" class="form-control selectpicker" data-live-search="true" required>
                              </select>
                          </div>
                          <div class="form-group col-lg-3 col-md-3 col-sm-6 col-xs-12">
                              <label>Empresa(*):</label>
                              <select id="idsucursal" name="idsucursal" class="form-control selectpicker" data-live-search="true" required>
                              </select>
                              <button class="btn btn-success btn-block" onclick="listar()" style="margin-top: 5px;">Mostrar x sucursal</button>   
                          </div>
                        </div>

                        <!-- Cards Superiores -->
                        <div class="row" style="margin-top: 10px; margin-bottom: 15px;">
                          <div class="col-lg-4 col-md-4 col-sm-6 col-xs-12">
                            <div class="small-box bg-green" style="border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); overflow: hidden; position: relative;">
                              <div class="inner" style="padding: 15px;">
                                <h3 style="font-size: 24px; margin: 0 0 5px 0;">Q <span id="card_total_compras">0.00</span></h3>
                                <p style="margin: 0;">Total Compras (Q)</p>
                              </div>
                              <div class="icon" style="top: 10px; right: 15px; font-size: 55px;">
                                <i class="fa fa-money"></i>
                              </div>
                            </div>
                          </div>
                          <div class="col-lg-4 col-md-4 col-sm-6 col-xs-12">
                            <div class="small-box bg-aqua" style="border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); overflow: hidden; position: relative;">
                              <div class="inner" style="padding: 15px;">
                                <h3 style="font-size: 24px; margin: 0 0 5px 0;"><span id="card_total_cantidad">0.00</span></h3>
                                <p style="margin: 0;">Total Artículos Comprados (Cant.)</p>
                              </div>
                              <div class="icon" style="top: 10px; right: 15px; font-size: 55px;">
                                <i class="fa fa-shopping-cart"></i>
                              </div>
                            </div>
                          </div>
                          <div class="col-lg-4 col-md-4 col-sm-12 col-xs-12">
                            <div class="small-box bg-yellow" style="border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); overflow: hidden; position: relative;">
                              <div class="inner" style="padding: 15px;">
                                <h3 style="font-size: 24px; margin: 0 0 5px 0;"><span id="card_total_proveedores">0</span></h3>
                                <p style="margin: 0;">Total Proveedores con Compras</p>
                              </div>
                              <div class="icon" style="top: 10px; right: 15px; font-size: 55px;">
                                <i class="fa fa-users"></i>
                              </div>
                            </div>
                          </div>
                        </div>

                        <!-- Tabla Detalle por Proveedor y Producto -->
                        <div class="box box-info">
                          <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-cubes"></i> Total de Compras por Proveedor y Producto</h3>
                          </div>
                          <div class="box-body table-responsive">
                            <table id="tbllistado" class="table table-striped table-bordered table-condensed table-hover">
                              <thead>
                                <th>Categoria</th> 
                                <th>Codigo</th> 
                                <th>Articulo</th> 
                                <th>Cantidad</th>
                                <th>Total Compra (Q)</th>
                                <th>Proveedor</th> 
                              </thead>
                              <tbody>                            
                              </tbody>
                              <tfoot>
                                <th>TOTALES</th> 
                                <th></th> 
                                <th></th> 
                                <th></th> 
                                <th></th>
                                <th></th>
                              </tfoot>
                            </table>
                          </div>
                        </div>

                        <!-- Tabla Agrupada por Proveedor -->
                        <div class="box box-success" style="margin-top: 20px;">
                          <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-truck"></i> Resumen Agrupado por Proveedor</h3>
                          </div>
                          <div class="box-body table-responsive">
                            <table id="tbllistado_agrupado" class="table table-striped table-bordered table-condensed table-hover">
                              <thead>
                                <th>Proveedor</th>
                                <th>Productos Distintos</th>
                                <th>Total Cantidad</th>
                                <th>Total Compra (Q)</th>
                              </thead>
                              <tbody>
                              </tbody>
                              <tfoot>
                                <th>TOTALES</th>
                                <th></th>
                                <th></th>
                                <th></th>
                              </tfoot>
                            </table>
                          </div>
                        </div>
                    </div>
                     
                    <!--Fin centro -->
                  </div><!-- /.box -->
              </div><!-- /.col -->
          </div><!-- /.row -->
      </section><!-- /.content -->
 
    </div><!-- /.content-wrapper -->
  <!--Fin-Contenido-->
<?php
}
else
{
  require 'noacceso.php';
}
 
require 'footer.php';
?>
<script type="text/javascript" src="scripts/rptarticulos_vendidosxproveedor.js"></script>  
<?php 
}
ob_end_flush();
?>