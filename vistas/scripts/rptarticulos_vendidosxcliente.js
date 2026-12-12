var tabla;
var tablaAgrupada;

//Función que se ejecuta al inicio
function init() {
    $('#MenuReportes').addClass("treeview active");
    $('#AVedidosxCliente').addClass("active");

    $.post("../ajax/persona.php?op=selectCliente", function (r) {
        $("#idcliente").html('<option value="">-- TODOS LOS CLIENTES --</option>' + r);
        $('#idcliente').selectpicker('refresh');
    });

    $.post("../ajax/usuario.php?op=selectEmpresa", function (r) {
        $("#idsucursal").html('<option value="TODOS">-- TODAS LAS SUCURSALES --</option>' + r);
        $('#idsucursal').selectpicker('refresh');
    });

    $.post("../ajax/persona.php?op=selectRuta", function (r) {
        $("#idruta").html(r);
        $("#idruta option[value='']").val("TODOS").text("-- NO APLICA --");
        $("#idruta").val("TODOS");
        $('#idruta').selectpicker('refresh');
    });

    $.post("../ajax/persona.php?op=selectSector", function (r) {
        $("#idsector").html(r);
        $("#idsector option[value='']").val("TODOS").text("-- NO APLICA --");
        $("#idsector").val("TODOS");
        $('#idsector').selectpicker('refresh');
    });
}

//Función Listar
function listar() {
    var fecha_inicio = $("#fecha_inicio").val();
    var fecha_fin = $("#fecha_fin").val();
    var idsucursal = $("#idsucursal").val();
    var idcliente = $("#idcliente").val();
    var idruta = $("#idruta").val();
    var idsector = $("#idsector").val();

    tabla = $('#tbllistado').dataTable(
        {
            "aProcessing": true,//Activamos el procesamiento del datatables
            "aServerSide": true,//Paginación y filtrado realizados por el servidor
            dom: 'Bfrtip',//Definimos los elementos del control de tabla
            buttons: [
                'copyHtml5',
                'excelHtml5',
                'csvHtml5',
                'pdf'
            ],
            "ajax":
            {
                url: '../ajax/consultas.php?op=rptarticulosvendidosxcliente',
                data: { fecha_inicio: fecha_inicio, fecha_fin: fecha_fin, idsucursal: idsucursal, idcliente: idcliente, idruta: idruta, idsector: idsector },
                type: "get",
                dataType: "json",
                error: function (e) {
                    console.log(e.responseText);
                }
            },
            "footerCallback": function (row, data, start, end, display) {
                var api = this.api();

                var intVal = function (i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,Q]/g, '') * 1 :
                        typeof i === 'number' ?
                            i : 0;
                };

                // Total Cantidad (columna 3)
                var totalCant = api
                    .column(3, { search: 'applied' })
                    .data()
                    .reduce(function (a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Total Venta Q (columna 4)
                var totalVenta = api
                    .column(4, { search: 'applied' })
                    .data()
                    .reduce(function (a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Update footer
                $(api.column(3).footer()).html(
                    totalCant.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
                );
                $(api.column(4).footer()).html(
                    'Q ' + totalVenta.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
                );

                // Actualizar Cards
                $("#card_total_ventas").text(totalVenta.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,'));
                $("#card_total_cantidad").text(totalCant.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,'));
            },
            "bDestroy": true,
            "iDisplayLength": 20,//Paginación
            "order": [[4, "desc"]]//Ordenar por Total Venta descendente
        }).DataTable();

    listarAgrupado(fecha_inicio, fecha_fin, idsucursal, idcliente, idruta, idsector);
}

function listarAgrupado(fecha_inicio, fecha_fin, idsucursal, idcliente, idruta, idsector) {
    tablaAgrupada = $('#tbllistado_agrupado').dataTable(
        {
            "aProcessing": true,
            "aServerSide": true,
            dom: 'Bfrtip',
            buttons: [
                'copyHtml5',
                'excelHtml5',
                'csvHtml5',
                'pdf'
            ],
            "ajax":
            {
                url: '../ajax/consultas.php?op=rptventasagrupadasxcliente',
                data: { fecha_inicio: fecha_inicio, fecha_fin: fecha_fin, idsucursal: idsucursal, idcliente: idcliente, idruta: idruta, idsector: idsector },
                type: "get",
                dataType: "json",
                error: function (e) {
                    console.log(e.responseText);
                }
            },
            "footerCallback": function (row, data, start, end, display) {
                var api = this.api();

                var intVal = function (i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,Q]/g, '') * 1 :
                        typeof i === 'number' ?
                            i : 0;
                };

                var totalCant = api
                    .column(2, { search: 'applied' })
                    .data()
                    .reduce(function (a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                var totalVenta = api
                    .column(3, { search: 'applied' })
                    .data()
                    .reduce(function (a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                $(api.column(2).footer()).html(
                    totalCant.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
                );
                $(api.column(3).footer()).html(
                    'Q ' + totalVenta.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
                );

                // Actualizar Card de Total Clientes
                $("#card_total_clientes").text(api.rows({ search: 'applied' }).count());
            },
            "bDestroy": true,
            "iDisplayLength": 20,
            "order": [[3, "desc"]]
        }).DataTable();
}

init();