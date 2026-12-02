<?php
include 'php/conexion.php';
include "generales.php";
include 'php/localActual.php';

if( !isset($_COOKIE['ckidUsuario']) ){ header("Location: index.html");
	die(); }
include "generales.php"; ?>
<!DOCTYPE html>
<html lang="es">
<head>
	<?php include 'headers.php'; ?>
</head>
<body>

<?php include 'menu-wrapper.php'; ?>

<section class="mt-3" id="app">
	<div class="container-fluid  px-5">
		<div class="row">
		<div class="col-md-3">
			<center><img src="<?= $_COOKIE['logo'];?>" class='img-fluid mt-3 w-75'></center>
		</div>
		<div class="col ml-4">
			<h3 class="display-4">Reportes</h3>
			<small class="text-muted"><i class="bi bi-person"></i> Usuario: <?= strtoupper($_COOKIE['ckAtiende']); ?></small>
			<small class="text-muted ml-3"><i class="bi bi-shop"></i> Local: <?= htmlspecialchars(obtenerNombreLocal($cadena) ?: 'Principal'); ?></small>
		</div></div>

		<div class="row">
			<div class="col">
				<div class="card">
					<div class="card-body">
						<label class="pt-2"><strong>Filtros:</strong></label>

						<div class="row">
							<div class="col">
								<label for="">Reporte:</label>
								<select class="selectpicker" data-live-search="false" id="sltFiltroReporte" title="Tipo de reporte">
									<option value="0">Resumido</option>
									<option value="1">Contable</option>
									<!-- <option value="2">Kardex</option> -->
									<option value="3">Detallado</option>
									<option value="5">Por Producto</option>
									<option value="4">Archivos Verificacion SUNAT</option>
								</select>
							</div>
							<div class="col d-none" id="colFiltroProducto">
								<label for="">Productos/Servicios:</label>
								<select class="selectpicker" data-live-search="false" id="sltFiltroProducto" title="Productos">
									<?php 
									$sqlProd="SELECT `idProductos`, `prodDescripcion`, p.`idUnidad`, `prodPrecio`, `prodActivo`, u.undDescipcion
									FROM `productos` p inner join unidades u on u.idUnidad = p.idUnidad 
									WHERE `prodActivo`=1 and idProductos<>0";
									$resultadoProd=$cadena->query($sqlProd);
									while($rowProd=$resultadoProd->fetch_assoc()): ?>
										<option value="<?= $rowProd['idProductos'];?>"><?= $rowProd['prodDescripcion'];?></option>
									<?php endwhile	?>
								</select>
							</div>
							<div class="col">
								<label for="">Desde:</label>
								<input type="date" class="form-control" v-model="inicio"  id="txtFechaInicio">
							</div>
							<div class="col">
								<label for="">Hasta:</label>
								<input type="date" class="form-control" v-model="fin" :min="inicio" id="txtFechaFin">
							</div>
							<div class="col d-flex justify-content-center align-items-center">
								<div>
									<button class="btn btn-outline-primary ml-3" id="btnBuscarReporte"> <i class="bi bi-search"></i> Filtrar</button>
									<button class="btn btn-outline-success ml-3 d-none" id="btnGuardarReporte"><i class="bi bi-file-earmark-excel"></i> Guardar reporte</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	
		

		<!-- <table class="table table-hover mt-3" id="tablaCabeceras" >
			<thead>
				<tr>
					<th data-sort="int"><i class="icofont-expand-alt"></i> N°</th>
					<th data-sort="string"><i class="icofont-expand-alt"></i> Tipo</th>
					<th data-sort="string"><i class="icofont-expand-alt"></i> Código</th>
					<th data-sort="int"><i class="icofont-expand-alt"></i> Fecha y Hora</th>
					<th data-sort="string"><i class="icofont-expand-alt"></i> Cliente</th>
					<th data-sort="float"><i class="icofont-expand-alt"></i> I.G.V.</th>
					<th data-sort="float"><i class="icofont-expand-alt"></i> Monto</th>
					<th data-sort="string"><i class="icofont-expand-alt"></i> Estado</th>
					<th>@</th>
				</tr>
			</thead>
			<tbody>
			
			</tbody>
		</table> -->
		<div class="" id="padreTablaPrincipal"></div>
		<div class="d-none" id="divTablaSysCont"></div>

	</div>
</section>











<?php include "php/modal.php"; ?>
<?php include "modals-emision.php"; ?>
<?php include "footer.php"; ?>
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<script src="js/bootstrap-datepicker.js?version=1.0.1"></script>
<script src="js/xlsx.core.min.js"></script>
<script src="js/FileSaver.min.js"></script>
<script src="js/tableexport.js?version=1.1"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script>
	const { createApp, ref } = Vue

	 window.app = createApp({
		setup() {
			const inicio = ref(moment().startOf('month').format('YYYY-MM-DD'))
			const fin = ref(moment().format('YYYY-MM-DD'))
			return {
				inicio, fin
			}
		}
	}).mount('#app')
</script>

<script>
$(document).ready(function(){
	$('.selectpicker').selectpicker('render');
	$('.selectpicker').selectpicker('val', -1);
	$('#sltFiltroReporte').selectpicker('val',"0");
	$('table').stupidtable();
	/* $.ajax({url: 'php/getPreciosProductos.php', type: 'POST' }).done(function(resp) {
		//console.log(resp)
		$.precios = JSON.parse(resp);
		console.log( $.precios );
	}); */
	
	$('[data-toggle="tooltip"]').tooltip();
	$('.input-daterange').datepicker({
		format: "dd/mm/yyyy",
		todayBtn: "linked",
		language: "es",
		autoclose: true
	});
	$('.input-daterange input').val(moment().format('DD/MM/YYYY'));
});
$('.input-daterange input').change(function(){
	$('#btnGuardarReporte').addClass('d-none');
})
/* $('#btnEmitirBoleta').click(function() {
	$.ajax({url: 'emision.php', type: 'POST', data: { emitir: 3, factura: $('#txtCodigoFact').val() }}).done(function(resp) {
		console.log(resp)
		if(resp=='fin'){
			$('#modalArchivoBien').modal('show');
		}
	});
}); */
$('#sltFiltroReporte').on('changed.bs.select', function (e) {
	var esPorProducto = ($('#sltFiltroReporte').selectpicker('val') == '5');
	$('#colFiltroProducto').toggleClass('d-none', !esPorProducto);
	$('#sltFiltroProducto').selectpicker('val', 1);
});
$('#btnBuscarReporte').click(function() {
	$('#padreTablaPrincipal').html('');
	$('#padreTablaPrincipal').removeClass('d-none');
	$('#divTablaSysCont').addClass('d-none');
	if( $('#txtFecha1').val()!='' &&  $('#txtFecha2').val()!=''){
		

		switch ($('#sltFiltroReporte').selectpicker('val')) {
			case "0":
				filtrarReporteBase();
				break;
			case "1":
				$('#divTablaSysCont').removeClass('d-none');
				$('#tablaCabeceras').addClass('d-none');
				$.ajax({url: 'php/reporteSysConta.php', type: 'POST', data:{fecha1: app.inicio, fecha2: app.fin } }).done(function(resp) {
					$('#divTablaSysCont').children().remove();
					$('#divTablaSysCont').append(resp).anotherJqueryMethod;
				});
				break;
			case "2":
				$('#divTablaSysCont').removeClass('d-none');
				$('#tablaCabeceras').addClass('d-none');
				$.ajax({url: 'php/reporteKardex.php', type: 'POST', data: { }}).done(function(resp) { console.log( resp );
					$('#divTablaSysCont').children().remove();
					$('#divTablaSysCont').append(resp).anotherJqueryMethod;
				});
			break;
			case '3':
				$('#divTablaSysCont').removeClass('d-none');
				$('#tablaCabeceras').addClass('d-none');
				$.ajax({url: 'php/reporteC34.php', type: 'POST', data: {fecha: app.inicio, fecha2: app.fin }}).done(function(resp) { console.log( resp );
					$('#divTablaSysCont').children().remove();
					$('#divTablaSysCont').append(resp).anotherJqueryMethod;
				});
			break;
			case '4':
				generarArchivosPlanos();
				break;
			case '5':
				$('#divTablaSysCont').removeClass('d-none');
				$('#tablaCabeceras').addClass('d-none');
				$.ajax({url: 'php/reportePorProducto.php', type: 'POST', data: {fecha: app.inicio, fecha2: app.fin, producto: $('#sltFiltroProducto').selectpicker('val') }}).done(function(resp) { console.log( resp );
					$('#divTablaSysCont').children().remove();
					$('#divTablaSysCont').append(resp).anotherJqueryMethod;
				});
			break;
			default:
				break;
		}
		$('[data-toggle="tooltip"]').tooltip();
		$('#btnGuardarReporte').removeClass('d-none');

	}
});


$('#btnGuardarReporte').click(function() {
	console.log( $('#sltFiltroReporte').selectpicker('val') );
	switch ($('#sltFiltroReporte').selectpicker('val')) {
		case "0":
		case "4":
			var instance = new TableExport(document.getElementById('tablaPrincipal'), {
				formats: ['xlsx'],
				exportButtons: false,
				sheetname: "Reporte resumido"
			});
			var exportData = instance.getExportData()['tablaPrincipal']['xlsx'];
			instance.export2file(exportData.data, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Reporte resumido', exportData.fileExtension);
		break;
		case "1":
		case '3':
		case "5":
			console.log( 'pido' );
			var instance = new TableExport(document.getElementById('tablaSysConta'), {
				formats: ['xlsx'],
				exportButtons: false,
				sheetname: "Reporte contable"
			});
			var exportData = instance.getExportData()['tablaSysConta']['xlsx'];
			instance.export2file(exportData.data, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Reporte contable', exportData.fileExtension);
		break;
		default:
		break;
	}
});

function filtrarReporteBase(){
	return $.ajax({url: 'php/listarTodoPorFecha.php', type: 'POST', data:{fecha: app.inicio, fecha2: app.fin, esReporte:1 } }).done(function(resp) {
		$('#padreTablaPrincipal').html(resp)
		$('#resumenTable').insertBefore('#tablaPrincipal');					
	});
}
 async function generarArchivosPlanos(){
	await filtrarReporteBase();
	let lineas = '';
	let ruc = $('#tablaPrincipal').data('ruc')
	$('#tablaPrincipal tbody tr').each(function() {
		let tipo = $(this).find('.tdCorrelativo').data('tipo');
		if( [1,3,4,5].includes(tipo) ){ //si es boleta o fact
			let serie = $(this).find('.tdCorrelativo').data('serie');
			let correlativo = $(this).find('.tdCorrelativo').data('correlativo');
			let fecha = $(this).find('.fechaLatam').text()
			let monto = $(this).find('.spTotalPac').text()
			lineas += ruc +'|0'+ tipo +'|'+ serie +'|'+ correlativo +'|'+ fecha +'|'+ monto + '\n'
		}
	});
	if(lineas.length>0) descargarLineas(lineas)
}
function descargarLineas(variasLineas) {
    var grupo = 100;
    
    // Obtener fechas de los inputs
    let fecha1 = document.querySelector('#txtFechaInicio').value;
    let fecha2 = document.querySelector('#txtFechaFin').value;
    
    // Formatear fechas: de "2026-05-01" a "01_may"
    function formatearFecha(fechaISO) {
        if (!fechaISO) return '';
        var meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        var partes = fechaISO.split('-');
        var dia = partes[2];
        var mes = meses[parseInt(partes[1]) - 1];
        return dia + '-' + mes;
    }
    
    var fechaInicioFormateada = formatearFecha(fecha1);
    var fechaFinFormateada = formatearFecha(fecha2);
    var rangoFechas = fechaInicioFormateada + '-' + fechaFinFormateada;
    
    // Dividir las líneas en un array
    var lineas = variasLineas.split('\n');
    
    // Función auxiliar para descargar un archivo
    function descargarArchivo(contenido, nombreArchivo, tipo) {
        var blob = new Blob([contenido], { type: tipo });
        var enlace = document.createElement('a');
        enlace.href = URL.createObjectURL(blob);
        enlace.download = nombreArchivo;
        document.body.appendChild(enlace);
        enlace.click();
        document.body.removeChild(enlace);
        URL.revokeObjectURL(enlace.href);
    }
    
    // Si las líneas son menos que el grupo, descargar solo el TXT
    if (lineas.length < grupo) {
        var nombreTxt = 'comprobantes_' + rangoFechas + '.txt';
        descargarArchivo(variasLineas, nombreTxt, 'text/plain');
        return;
    }
    
    // Si hay más o igual líneas que el grupo, crear ZIP con la división
    var zip = new JSZip();
    var totalArchivos = Math.ceil(lineas.length / grupo);
    
    for (var i = 0; i < totalArchivos; i++) {
			var inicio = i * grupo;
			var fin = Math.min(inicio + grupo, lineas.length);
			var lineasGrupo = lineas.slice(inicio, fin);
			var contenido = lineasGrupo.join('\n');
			var nombreArchivo = 'comprobantes_bloque_' + (i + 1) + '.txt';
			zip.file(nombreArchivo, contenido);
    }
    
    // Generar y descargar el ZIP
    zip.generateAsync({ type: "blob" })
		.then(function(content) {
				var enlace = document.createElement('a');
				enlace.href = URL.createObjectURL(content);
				enlace.download = 'boletas_divididas_' + rangoFechas + '.zip';
				document.body.appendChild(enlace);
				enlace.click();
				document.body.removeChild(enlace);
				URL.revokeObjectURL(enlace.href);
		});
	}


</script>
<style>
.bg-dark {
	background-color: #7030a0!important;
}
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
		/* display: none; <- Crashes Chrome on hover */
		-webkit-appearance: none;
		margin: 0; /* <-- Apparently some margin are still there even though it's hidden */
}
input[type=number] {
		-moz-appearance:textfield; /* Firefox */
}
/* .bootstrap-select .dropdown-toggle .filter-option{font-family:'Segoe UI';} */
.close{color: #ff0202}
.close:hover, .close:not(:disabled):not(.disabled):hover{color: #fd0000;opacity:1;}
#imgLogo{max-width:250px;}
.bootstrap-select .btn-light{background-color: #ffffff;}
.bootstrap-select .dropdown-toggle .filter-option{    border: 1px solid #ced4da;
		border-radius: .25rem;}
thead tr th{cursor: pointer;}
.dropdown-item .text, .bootstrap-select button{text-transform: capitalize;}
.bootstrap-select{display: block;
width: 100%!important;}
.bg-success th{color:white!important}
</style>
<script>
	$.decimalSuper = <?= json_encode($decimalesSuper) ?>;
	$.porcentajeIGV1 = <?= json_encode($porcentajeIGV1) ?>;
	$.casaHost = <?= json_encode($casaHost) ?>;
</script>
<script src="js/emision.js"></script>
</body>
</html>