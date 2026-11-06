<?php
ob_start();
require_once __DIR__ . '/../config/SessionControl.php';
if (!isset($_SESSION["nombre"])) {
    header("Location: login.html");
    exit;
} else {
    require 'header.php';
    if ($_SESSION['reportes'] == 1) {
?>
        <div class="content-wrapper">
            <section class="content">
                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <section class="content-header">
                                    <h1>Compra Venta x Articulo <small>Reportes</small></h1>
                                    <ol class="breadcrumb">
                                        <li><a href="escritorio.php"><i class="fa fa-dashboard"></i> Inicio</a></li>
                                        <li class="active">Reportes</li>
                                    </ol>
                                </section>
                            </div>
                            <div class="box-body">
                                <div class="panel-body table-responsive" id="listadoregistros">
                                    <div id="appVueFiltros" v-cloak>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label>Fecha Inicio</label>
                                                <input type="date" class="form-control" v-model="fechaInicio">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Fecha Fin</label>
                                                <input type="date" class="form-control" v-model="fechaFin">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Sucursal</label>
                                                <select id="idsucursal" class="form-control" v-model="idsucursal">
                                                    <option value="TODOS">TODOS</option>
                                                    <option v-for="sucursal in sucursales" :key="sucursal.id" :value="sucursal.id">{{ sucursal.nombre }}</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label>&nbsp;</label>
                                                <button type="button" class="btn btn-primary btn-block" @click="mostrarReporte">
                                                    <i class="fa fa-search"></i> Mostrar
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <table id="tbllistado" class="table table-striped table-bordered table-condensed table-hover">
                                        <thead>
                                            <tr>
                                                <th>Codigo</th>
                                                <th>Nombre</th>
                                                <th>Cant Compra</th>
                                                <th>Cant Venta</th>
                                                <th>Diferencia</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                        <tfoot>
                                            <tr>
                                                <th>TOTALES:</th>
                                                <th></th>
                                                <th>0.00</th>
                                                <th>0.00</th>
                                                <th>0.00</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <div class="panel-body" style="height:400px;" id="formularioregistros">
                                    <form name="formulario" id="formulario" method="POST"></form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    <?php
    } else {
        require 'noacceso.php';
    }
    require 'footer.php';
    ?>
    <style>
        [v-cloak] {
            display: none;
        }
    </style>
    <script src="scripts/sweatlert.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vue@3.5.13/dist/vue.global.prod.js"></script>
    <script src="scripts/rptcompraventaxarticulo.js"></script>
<?php
}
ob_end_flush();
?>