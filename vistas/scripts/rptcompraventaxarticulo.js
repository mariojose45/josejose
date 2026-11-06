
const { createApp, ref, onMounted } = Vue;

var tabla;

function init() {
    mostrarform(false);
}

function limpiar() { }

function mostrarform(flag) {
    limpiar();
    if (flag) {
        $("#listadoregistros").hide();
        $("#formularioregistros").show();
        $("#btnGuardar").prop("disabled", false);
        $("#btnagregar").hide();
        $("#btnTour").hide();
    } else {
        $("#listadoregistros").show();
        $("#formularioregistros").hide();
        $("#btnagregar").show();
        $("#btnTour").show();
    }
}

function cancelarform() {
    limpiar();
    mostrarform(false);
}

function listar(fecha_inicio, fecha_fin, idsucursal) {
    tabla = $('#tbllistado').DataTable({
        "processing": true,
        "serverSide": false,
        "dom": 'Bfrtip',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: 'Excel',
                attr: { id: 'btnExcel' },
                exportOptions: { columns: ':visible' }
            },
            {
                extend: 'pdfHtml5',
                text: 'Exportar PDF',
                orientation: 'landscape',
                pageSize: 'LEGAL',
                attr: { id: 'btnPdf' },
                exportOptions: { columns: ':visible' },
                customize: function (doc) {
                    doc.defaultStyle.fontSize = 7;
                    doc.styles.tableHeader.fontSize = 8;
                    let table = doc.content[1].table;
                    let columnCount = table.body[0].length;
                    table.widths = new Array(columnCount).fill('*');
                }
            },
            {
                extend: 'colvis',
                text: 'Column visibility',
                attr: { id: 'btnColvis' }
            }
        ],
        "ajax": {
            url: '../ajax/consultas.php?op=rptcompraventasxarticulo',
            type: 'GET',
            data: {
                fecha_inicio: fecha_inicio,
                fecha_fin: fecha_fin,
                idsucursal: idsucursal
            },
            dataType: 'json',
            error: function (e) {
                console.log(e.responseText);
                Swal.fire('Error', 'No se pudo cargar el reporte', 'error');
            }
        },
        "destroy": true,
        "pageLength": 20,
        "order": [[0, "desc"]],
        "footerCallback": function () {
            var api = this.api();

            [2, 3, 4].forEach(function (columna) {
                var total = api.column(columna, { search: 'applied' }).data().reduce(function (a, b) {
                    var numeroA = parseFloat(String(a).replace(/,/g, '')) || 0;
                    var numeroB = parseFloat(String(b).replace(/,/g, '')) || 0;
                    return numeroA + numeroB;
                }, 0);

                $(api.column(columna).footer()).html(
                    total.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    })
                );
            });
        },
        "language": {
            "sProcessing": "Procesando...",
            "sLengthMenu": "Mostrar _MENU_ registros",
            "sZeroRecords": "No se encontraron resultados",
            "sEmptyTable": "No hay datos disponibles",
            "sInfo": "Mostrando _START_ al _END_ de _TOTAL_ registros",
            "sInfoEmpty": "Mostrando 0 registros",
            "sInfoFiltered": "(filtrado de _MAX_ registros)",
            "sSearch": "Buscar:",
            "oPaginate": {
                "sFirst": "Primero",
                "sLast": "Último",
                "sNext": "Siguiente",
                "sPrevious": "Anterior"
            }
        }
    });
}

function load() {
    Swal.fire({
        title: 'Espere un momento . . . ',
        allowOutsideClick: false,
        timerProgressBar: true,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

// VUE 3 - TITULO
createApp({
    setup() {
        const titulo = ref('Reporte de Compras y Ventas por Artículo');

        return {
            titulo
        };
    }
}).mount('#appVue');

// VUE 3 - FILTROS
createApp({
    setup() {
        const hoy = new Date();
        const fecha = hoy.getFullYear() + '-' +
            String(hoy.getMonth() + 1).padStart(2, '0') + '-' +
            String(hoy.getDate()).padStart(2, '0');

        const fechaInicio = ref(fecha);
        const fechaFin = ref(fecha);
        const idsucursal = ref('TODOS');
        const sucursales = ref([]);

        const cargarSucursales = () => {
            $.post("../ajax/usuario.php?op=selectEmpresa", (r) => {
                const opciones = $('<select></select>').html(r);

                sucursales.value = opciones.find('option').map(function () {
                    return {
                        id: $(this).val(),
                        nombre: $(this).text()
                    };
                }).get().filter(s => s.id !== 'TODOS');

            }).fail((xhr) => {
                console.log(xhr.responseText);
                Swal.fire('Error', 'No se pudieron cargar las sucursales', 'error');
            });
        };

        const mostrarReporte = () => {
            if (!fechaInicio.value || !fechaFin.value) {
                Swal.fire('Atención', 'Seleccione las fechas', 'warning');
                return;
            }

            if (fechaInicio.value > fechaFin.value) {
                Swal.fire('Atención', 'La fecha inicial no puede ser mayor que la final', 'warning');
                return;
            }

            if (!idsucursal.value) {
                Swal.fire('Atención', 'Seleccione una sucursal', 'warning');
                return;
            }

            listar(fechaInicio.value, fechaFin.value, idsucursal.value);
        };

        onMounted(() => {
            cargarSucursales();
        });

        return {
            fechaInicio,
            fechaFin,
            idsucursal,
            sucursales,
            mostrarReporte
        };
    }
}).mount('#appVueFiltros');

init();
