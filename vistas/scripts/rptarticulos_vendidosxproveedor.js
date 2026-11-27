var tabla;
var tablaAgrupada;

//Función que se ejecuta al inicio
function init(){
    $('#MenuReportes').addClass("treeview active");
    $('#AmasCProveedor').addClass("active");

    $.post("../ajax/consultas.php?op=selectProveedor", function(r){
        $("#idproveedor").html('<option value="">-- TODOS LOS PROVEEDORES --</option>' + r);
        $('#idproveedor').selectpicker('refresh');
    });

    $.post("../ajax/usuario.php?op=selectEmpresa", function(r){
        $("#idsucursal").html('<option value="TODOS">-- TODAS LAS SUCURSALES --</option>' + r);
        $('#idsucursal').selectpicker('refresh');
        listar();
    });  
}

//Función Listar
function listar()
{
    var fecha_inicio = $("#fecha_inicio").val();
    var fecha_fin = $("#fecha_fin").val();
    var idsucursal = $("#idsucursal").val();
    var idproveedor = $("#idproveedor").val();

    tabla=$('#tbllistado').dataTable(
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
            url: '../ajax/consultas.php?op=rptarticulosvendidosxproveedor', 
            data:{fecha_inicio: fecha_inicio,fecha_fin: fecha_fin,idsucursal: idsucursal,idproveedor: idproveedor},
            type : "get",
            dataType : "json",                      
            error: function(e){
                console.log(e.responseText);    
            }
        },
        "footerCallback": function ( row, data, start, end, display ) 
        {
            var api = this.api();

            var intVal = function ( i ) {
                return typeof i === 'string' ?
                i.replace(/[\$,Q]/g, '')*1 :
                typeof i === 'number' ?
                i : 0;
            };

            // Total Cantidad (columna 3)
            var totalCant = api
                .column( 3, { search: 'applied' } )
                .data()
                .reduce( function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0 );

            // Total Compra Q (columna 4)
            var totalCompra = api
                .column( 4, { search: 'applied' } )
                .data()
                .reduce( function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0 );

            // Update footer
            $( api.column(3).footer() ).html(
                totalCant.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
            );
            $( api.column(4).footer() ).html(
                'Q ' + totalCompra.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
            );

            // Actualizar Cards
            $("#card_total_compras").text(totalCompra.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,'));
            $("#card_total_cantidad").text(totalCant.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,'));
        },                 
        "bDestroy": true,
        "iDisplayLength": 20,//Paginación
        "order": [[ 4, "desc" ]]//Ordenar por Total Compra descendente
    }).DataTable();

    listarAgrupado(fecha_inicio, fecha_fin, idsucursal, idproveedor);
}

function listarAgrupado(fecha_inicio, fecha_fin, idsucursal, idproveedor)
{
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
            url: '../ajax/consultas.php?op=rptcomprasagrupadasxproveedor', 
            data:{fecha_inicio: fecha_inicio, fecha_fin: fecha_fin, idsucursal: idsucursal, idproveedor: idproveedor},
            type : "get",
            dataType : "json",                      
            error: function(e){
                console.log(e.responseText);    
            }
        },
        "footerCallback": function ( row, data, start, end, display ) 
        {
            var api = this.api();

            var intVal = function ( i ) {
                return typeof i === 'string' ?
                i.replace(/[\$,Q]/g, '')*1 :
                typeof i === 'number' ?
                i : 0;
            };

            var totalCant = api
                .column( 2, { search: 'applied' } )
                .data()
                .reduce( function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0 );

            var totalCompra = api
                .column( 3, { search: 'applied' } )
                .data()
                .reduce( function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0 );

            $( api.column(2).footer() ).html(
                totalCant.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
            );
            $( api.column(3).footer() ).html(
                'Q ' + totalCompra.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
            );

            // Actualizar Card de Total Proveedores
            $("#card_total_proveedores").text(api.rows({ search: 'applied' }).count());
        },
        "bDestroy": true,
        "iDisplayLength": 20,
        "order": [[ 3, "desc" ]]
    }).DataTable();
}

init();