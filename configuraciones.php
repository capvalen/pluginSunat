<?php
include 'php/conexion.php';
include 'generales.php';

if( !isset($_COOKIE['ckidUsuario']) ){ header("Location: index.html"); die(); }
if( ($_COOKIE['ckPower'] ?? '') != 1 ){ header("Location: facturador.php"); die(); }

/* Locales: se guardan en la tabla configuracion con confVariable = 'locales-json' */
$localesArray = [];
$resLocales = $cadena->query("SELECT `confValor` FROM `configuracion` WHERE `confVariable` = 'locales-json' LIMIT 1");
if ($resLocales && $rowLocales = $resLocales->fetch_assoc()) {
	$decoded = json_decode($rowLocales['confValor'], true);
	if (is_array($decoded)) { $localesArray = $decoded; }
}

/* Local actual (cookie ckIdLocal del usuario); si no existe se usa 1 (principal) */
$idLocalActual = (isset($_COOKIE['ckIdLocal']) && $_COOKIE['ckIdLocal'] > 0) ? intval($_COOKIE['ckIdLocal']) : 1;

/* Variables de configuración (fuera de locales-json) para agruparlas en la vista */
$configRows = [];
$resConfAll = $cadena->query("SELECT `idConf`, `confVariable`, `confValor` FROM `configuracion` WHERE `confVariable` <> 'locales-json' ORDER BY `confVariable` ASC;");
if ($resConfAll) {
	while ($rConf = $resConfAll->fetch_assoc()) { $configRows[] = $rConf; }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<title>Configuraciones - Facturador electrónico</title>
	<?php include ('headers.php');?>
	<style>
		.bg-dark { background-color: #7030a0!important; }
		.close{color: #ff0202}
		.close:hover, .close:not(:disabled):not(.disabled):hover{color: #fd0000;opacity:1;}
		#imgLogo{max-width:250px;}
		.tdVariable code{ font-size: 0.95rem; color: #7030a0; }
		.inputValor{ min-width: 180px; }
		tr.filaOculta{ display: none; }
		.alertify-notifier .ajs-message.ajs-error { background: rgb(239 4 4 / 95%); color: white; border-radius: 2rem; }
		.alertify-notifier .ajs-message.ajs-success { background: rgb(9 155 60 / 95%); color: white; border-radius: 2rem; }
		.alertify-notifier .ajs-message.ajs-warning { background: rgb(255 143 29 / 95%); color: white; border-radius: 2rem; }
		.alertify-notifier .ajs-message { background: rgb(29 57 255 / 95%); color: white; border-radius: 2rem; }
		.alertify-notifier .ajs-message{ width: 360px!important; right: 390px!important; }
	</style>
</head>
<body>

<?php include 'menu-wrapper.php'; ?>

<section>
	<div class="container mt-5">
		<div class="row">
			<div class="col-md-3">
				<img src="<?= $_COOKIE['logo'] ?>" class='img-fluid mt-3' id="imgLogo">
			</div>
			<div class="col ml-4">
				<h3 class="display-4">Configuraciones</h3>
				<small class="text-muted">Usuario: <?= strtoupper($_COOKIE['ckAtiende']); ?></small>
			</div>
		</div>

		<ul class="nav nav-tabs mt-4" id="tabsConfiguracion" role="tablist">
			<li class="nav-item">
				<a class="nav-link active" id="linkTabVariables" data-toggle="tab" href="#tabVariables" role="tab"><i class="bi bi-sliders"></i> Variables del sistema</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" id="linkTabLocales" data-toggle="tab" href="#tabLocales" role="tab"><i class="bi bi-shop"></i> Locales</a>
			</li>
		</ul>

		<div class="tab-content pt-3" id="tabsConfiguracionContent">

			<!-- ===================== Tab: Variables del sistema ===================== -->
			<div class="tab-pane fade show active" id="tabVariables" role="tabpanel">
				<div class="alert alert-warning mb-0" role="alert">
					<i class="bi bi-info-circle"></i>
					Aquí puedes alimentar y editar los valores de la tabla <strong>configuracion</strong>.
					La <strong>variable</strong> (<code>confVariable</code>) es el nombre que usan los procesos del sistema y el <strong>valor</strong> (<code>confValor</code>) es su contenido.
					Si cambias una variable que usa el sistema (por ejemplo <code>igvGlobal</code>, <code>logo</code>, <code>version</code>), los nuevos valores se aplicarán al instante en este navegador y para todos tras volver a iniciar sesión.
				</div>

				<div class="card mt-3">
					<div class="card-body row">
						<div class="col-12 col-md-6 form-inline my-2">
							<label class="my-1 mr-2" for="txtBuscarConfiguracion"><i class="bi bi-funnel"></i> Buscar variable: </label>
							<input type="search" class="form-control" id="txtBuscarConfiguracion" placeholder='Buscar variable' autocomplete="nope">
						</div>
						<div class="col-12 col-md-6 d-flex justify-content-end my-2">
							<button class="btn btn-outline-primary mx-1" id="btnAgregarConfiguracion"><i class="bi bi-plus-circle"></i> Agregar variable</button>
							<button class="btn btn-success mx-1" id="btnGuardarConfiguraciones"><i class="bi bi-save"></i> Guardar cambios</button>
						</div>
					</div>
				</div>

				<div class="table-responsive">
					<div id="contenedorConfig"></div>
				</div>
			</div>

			<!-- ===================== Tab: Locales ===================== -->
			<div class="tab-pane fade" id="tabLocales" role="tabpanel">
				<div class="alert alert-info" role="alert">
					<i class="bi bi-info-circle"></i>
					Los locales se almacenan en la tabla <strong>configuracion</strong> con la variable <code>locales-json</code>.
					Su valor (<code>confValor</code>) es un arreglo <strong>JSON</strong> con los datos de cada local.
					Usa el botón <i class="bi bi-box-arrow-in-right"></i> de cada fila para <strong>cambiar la vista</strong> de los comprobantes al local seleccionado (actualiza la cookie <code>ckIdLocal</code>).
				</div>

				<div class="card">
					<div class="card-body d-flex justify-content-between align-items-center flex-wrap">
						<span class="text-muted"><i class="bi bi-shop-window"></i> Locales registrados: <strong id="spanNumLocales">0</strong></span>
						<div>
							<button class="btn btn-outline-primary mx-1" id="btnAgregarLocal"><i class="bi bi-plus-circle"></i> Agregar local</button>
						</div>
					</div>
				</div>

				<div class="table-responsive">
					<table class="table table-hover mt-3" id="tlbLocales">
						<thead>
							<tr>
								<th style="width:60px;" class="text-center">N°</th>
								<th style="width:110px;">idLocal</th>
								<th style="width:140px;">Código</th>
								<th>Nombre</th>
								<th>Dirección</th>
								<th style="width:100px;" class="text-center">Estado</th>
								<th style="width:140px;" class="text-center">@</th>
							</tr>
						</thead>
						<tbody id="tbodyLocales"></tbody>
					</table>
				</div>
			</div>

		</div>
	</div>
</section>

<!-- Modal para agregar una nueva variable de configuración -->
<div class="modal fade" id="modalNuevaConfiguracion" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Agregar variable de configuración</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="form-group">
					<label for="txtNuevaVariable">Variable (confVariable):</label>
					<input type="text" class="form-control" id="txtNuevaVariable" placeholder="Ej.: igvGlobal" autocomplete="nope">
					<small class="text-muted">Nombre exacto que usarán los procesos del sistema.</small>
				</div>
				<div class="form-group mb-0">
					<label for="txtNuevoValor">Valor (confValor):</label>
					<input type="text" class="form-control" id="txtNuevoValor" placeholder="Ej.: 18" autocomplete="nope">
				</div>
				<p class="text-danger mt-2 mb-0 d-none" id="pErrorConfig"></p>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
				<button type="button" class="btn btn-primary" id="btnGuardarNuevaConfiguracion">Agregar</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal para agregar / editar un local -->
<div class="modal fade" id="modalLocal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="tituloModalLocal">Agregar local</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="form-row">
					<div class="form-group col-md-4">
						<label for="txtLocalId">idLocal:</label>
						<input type="number" class="form-control" id="txtLocalId" min="1" placeholder="1" autocomplete="nope">
						<small class="text-muted">1 = principal</small>
					</div>
					<div class="form-group col-md-8">
						<label for="txtLocalCodigo">Código de local:</label>
						<input type="text" class="form-control text-uppercase" id="txtLocalCodigo" placeholder="Ej.: 000 / nus" autocomplete="nope">
					</div>
				</div>
				<div class="form-group">
					<label for="txtLocalNombre">Nombre del local:</label>
					<input type="text" class="form-control" id="txtLocalNombre" placeholder="Ej.: Local principal" autocomplete="nope">
				</div>
				<div class="form-group">
					<label for="txtLocalDireccion">Dirección:</label>
					<input type="text" class="form-control" id="txtLocalDireccion" placeholder="Ej.: Av. Industrial S/N" autocomplete="nope">
				</div>
				<div class="form-group mb-0">
					<label for="selLocalActivo">Estado:</label>
					<select class="form-control" id="selLocalActivo">
						<option value="1">Activo</option>
						<option value="0">Inactivo</option>
					</select>
				</div>
				<p class="text-danger mt-3 mb-0 d-none" id="pErrorLocal"></p>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
				<button type="button" class="btn btn-primary" id="btnGuardarLocalForm">Aceptar</button>
			</div>
		</div>
	</div>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/alertify.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>

<script>
/* Locales cargados desde la fila 'locales-json' de la tabla configuracion */
var locales = <?= json_encode($localesArray, JSON_UNESCAPED_UNICODE) ?>;
var idLocalActual = <?= (int)$idLocalActual ?>; // local de la cookie ckIdLocal
var editandoLocal = -1; // -1 = nuevo local

/* Variables de configuración cargadas de la BD */
var configRows = <?= json_encode($configRows, JSON_UNESCAPED_UNICODE) ?>;

$(document).ready(function(){
	$('[data-toggle="tooltip"]').tooltip();
	renderConfig();
	renderLocales();
});

/* ---------- Utilidades ---------- */
function escHtml(s) {
	return String(s === null || s === undefined ? '' : s)
		.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function actualizarCookie(variable, valor) {
	// Mantiene sincronizadas las cookies que se crean al iniciar sesión
	if (!variable) return;
	document.cookie = variable + '=' + encodeURIComponent(valor) + '; path=/';
}

/* =========================================================
   VARIABLES DEL SISTEMA (agrupadas)
   ========================================================= */
function configSchema() {
	return [
		{ grupo: 'empresa', titulo: 'Empresa', icono: 'bi-building', variables: [
			{ v: 'logo',         label: 'Logo',             tipo: 'text' },
			{ v: 'ruc',          label: 'RUC',              tipo: 'text' },
			{ v: 'razonSocial',  label: 'Razón social',     tipo: 'text' },
			{ v: 'nomComercial', label: 'Nombre comercial', tipo: 'text' },
			{ v: 'celular',      label: 'Celular',          tipo: 'text' },
			{ v: 'direccion',    label: 'Dirección',        tipo: 'text' }
		]},
		{ grupo: 'facturador', titulo: 'Facturador', icono: 'bi-receipt', variables: [
			{ v: 'decimalesSuper',    label: 'Decimales',            tipo: 'numero', min: 0, step: 1, comentario: 'Cantidad de decimales que saldrán en la factura' },
			{ v: 'demoFacturador',    label: 'Modo demo',            tipo: 'select', opciones: [{v:'true',t:'true'},{v:'false',t:'false'}] },
			{ v: 'facCambiarGravado', label: 'Cambiar gravado',      tipo: 'select', opciones: [{v:'0',t:'Desactivado'},{v:'1',t:'Activado'}] },
			{ v: 'facCambiarUnidad',  label: 'Cambiar unidad',       tipo: 'select', opciones: [{v:'0',t:'No'},{v:'1',t:'Sí'}] },
			{ v: 'facturador',        label: 'Ruta del facturador',  tipo: 'text',   comentario: 'Carpeta de comprobantes' },
			{ v: 'igvGlobal',         label: 'IGV global',           tipo: 'numero', step: 'any', comentario: 'Porcentaje de IGV' },
			{ v: 'limiteFacurado',    label: 'Límite facturado',     tipo: 'text',   comentario: 'Límite para el aviso de facturación' },
			{ v: 'verCantidad',       label: 'Ver cantidad',         tipo: 'select', opciones: [{v:'0',t:'Ocultar'},{v:'1',t:'Ver'}] },
			{ v: 'precioDescuento',   label: 'Precio con descuento', tipo: 'select', opciones: [{v:'0',t:'Ocultar'},{v:'1',t:'Ver'}] },
			{ v: 'precioLibre',       label: 'Precio libre',         tipo: 'select', opciones: [{v:'0',t:'Ocultar'},{v:'1',t:'Ver'}] },
			{ v: 'precioMayorista',   label: 'Precio mayorista',     tipo: 'select', opciones: [{v:'0',t:'Ocultar'},{v:'1',t:'Ver'}] },
			{ v: 'precioPublico',     label: 'Precio público',       tipo: 'select', opciones: [{v:'0',t:'Ocultar'},{v:'1',t:'Ver'}] },
			{ v: 'precioSiempreEditable', label: 'Precio siempre editable', tipo: 'select', opciones: [{v:'1',t:'Visible'},{v:'0',t:'Oculto'}], comentario: 'Muestra el selector de precios en cada fila del facturador' }
		]},
		{ grupo: 'sistema', titulo: 'Sistema', icono: 'bi-cpu', variables: [
			{ v: 'carpeta',       label: 'Carpeta',            tipo: 'text' },
			{ v: 'crearArchivo',  label: 'Crear archivo',      tipo: 'select', opciones: [{v:'0',t:'No'},{v:'1',t:'Sí'}] },
			{ v: 'servidorCasa',  label: 'Servidor local',     tipo: 'text' },
			{ v: 'ticket',        label: 'Ticket',             tipo: 'select', opciones: [{v:'automatico',t:'Impresión en ticketera'},{v:'pdf',t:'Ver PDF'}] },
			{ v: 'ticketera',     label: 'Ticketera',          tipo: 'text' },
			{ v: 'ticketera2',    label: 'Ticketera secundaria', tipo: 'text' },
			{ v: 'version',       label: 'Versión',            tipo: 'text' }
		]}
	];
}

function controlConfig(def, id, valor) {
	if (def.tipo === 'select') {
		var opts = '';
		var encontrado = false;
		$.each(def.opciones, function(i, o) {
			var sel = (String(o.v) === String(valor)) ? ' selected' : '';
			if (String(o.v) === String(valor)) encontrado = true;
			opts += '<option value="' + escHtml(o.v) + '"' + sel + '>' + escHtml(o.t) + '</option>';
		});
		if (!encontrado && valor !== '') {
			opts += '<option value="' + escHtml(valor) + '" selected>' + escHtml(valor) + ' (actual)</option>';
		}
		return '<select class="form-control form-control-sm inputValor" data-id="' + id + '">' + opts + '</select>';
	}
	if (def.tipo === 'numero') {
		var extra = (def.min !== undefined ? ' min="' + def.min + '"' : '');
		extra += ' step="' + (def.step !== undefined ? def.step : 1) + '"';
		return '<input type="number"' + extra + ' class="form-control form-control-sm inputValor" data-id="' + id + '" value="' + escHtml(valor) + '">';
	}
	return '<input type="text" class="form-control form-control-sm inputValor" data-id="' + id + '" value="' + escHtml(valor) + '" autocomplete="nope">';
}

function filaConfig(def, row) {
	var comentario = def.comentario ? '<div class="small text-muted">' + escHtml(def.comentario) + '</div>' : '';
	return '<tr data-id="' + row.idConf + '" data-variable="' + escHtml(row.confVariable) + '">' +
		'<td style="width:45%;" class="pl-4"><code>' + escHtml(row.confVariable) + '</code>' + comentario + '</td>' +
		'<td>' + controlConfig(def, row.idConf, row.confValor) + '</td>' +
		'<td style="width:70px;" class="text-center"><button class="btn btn-outline-danger btn-sm border border-light btnBorrarConfiguracion" data-toggle="tooltip" data-placement="top" title="Eliminar variable"><i class="bi bi-trash"></i></button></td>' +
	'</tr>';
}

function tarjetaGrupo(grupo, filas) {
	var cuerpo = (filas !== '') ? filas : '<tr class="filaVacia"><td colspan="3" class="text-center text-muted">Sin variables.</td></tr>';
	return '<div class="card mt-3 card-grupo" data-grupo="' + grupo.grupo + '">' +
		'<div class="card-header bg-white py-2"><i class="bi ' + grupo.icono + '"></i> <strong>' + grupo.titulo + '</strong></div>' +
		'<div class="table-responsive"><table class="table table-sm table-hover mb-0">' +
			'<tbody id="tbConfig-' + grupo.grupo + '">' + cuerpo + '</tbody>' +
		'</table></div>' +
	'</div>';
}

function renderConfig() {
	var mapa = {};
	$.each(configRows, function(i, r) { mapa[r.confVariable] = r; });

	var usados = {};
	var html = '';

	$.each(configSchema(), function(gi, g) {
		var filas = '';
		$.each(g.variables, function(vi, def) {
			var row = mapa[def.v];
			if (!row) return;
			usados[def.v] = true;
			filas += filaConfig(def, row);
		});
		if (filas !== '') { html += tarjetaGrupo(g, filas); }
	});

	// Variables no contempladas en el esquema -> grupo "Otros"
	var filasOtros = '';
	$.each(configRows, function(i, r) {
		if (usados[r.confVariable]) return;
		filasOtros += filaConfig({ v: r.confVariable, label: r.confVariable, tipo: 'text' }, r);
	});
	html += tarjetaGrupo({ grupo: 'otros', titulo: 'Otros', icono: 'bi-three-dots' }, filasOtros);

	$('#contenedorConfig').html(html);
	$('[data-toggle="tooltip"]').tooltip();
}

/* ---------- Buscar ---------- */
$('#txtBuscarConfiguracion').on('keyup change', function(){
	var q = $(this).val().toLowerCase().trim();
	$('#contenedorConfig tr[data-variable]').each(function(){
		var variable = String($(this).data('variable')).toLowerCase();
		var valor = String($(this).find('.inputValor').val()).toLowerCase();
		if (variable.indexOf(q) > -1 || valor.indexOf(q) > -1) {
			$(this).removeClass('filaOculta');
		} else {
			$(this).addClass('filaOculta');
		}
	});
	$('#contenedorConfig .card-grupo').each(function(){
		var visibles = $(this).find('tr[data-variable]:not(.filaOculta)').length;
		$(this).toggle(visibles > 0);
	});
});

/* ---------- Guardar todos los cambios ---------- */
$('#btnGuardarConfiguraciones').click(function(){
	var idConf = [];
	var confValor = [];

	$('#contenedorConfig .inputValor').each(function(){
		idConf.push($(this).data('id'));
		confValor.push($(this).val());
	});

	if (idConf.length === 0) {
		Swal.fire({ icon: 'warning', title: 'Sin datos', text: 'No hay variables para guardar', confirmButtonColor: '#7030a0' });
		return;
	}

	$.ajax({
		url: 'php/guardarConfiguraciones.php',
		type: 'POST',
		dataType: 'json',
		data: { accion: 'actualizar', idConf: idConf, confValor: confValor }
	}).done(function(resp){
		if (resp && resp.success) {
			if (resp.cambios) {
				$.each(resp.cambios, function(i, c){ actualizarCookie(c.variable, c.valor); });
			}
			alertify.success('<i class="bi bi-check-circle"></i> ' + resp.message).delay(6);
		} else {
			alertify.error('<i class="bi bi-exclamation-diamond"></i> ' + ((resp && resp.message) ? resp.message : 'Error interno')).delay(8);
		}
	}).fail(function(){
		alertify.error('<i class="bi bi-exclamation-diamond"></i> No se pudo conectar con el servidor.').delay(8);
	});
});

/* ---------- Abrir modal para agregar ---------- */
$('#btnAgregarConfiguracion').click(function(){
	$('#txtNuevaVariable').val('');
	$('#txtNuevoValor').val('');
	$('#pErrorConfig').addClass('d-none').text('');
	$('#modalNuevaConfiguracion').modal('show');
});

/* ---------- Agregar una nueva variable ---------- */
$('#btnGuardarNuevaConfiguracion').click(function(){
	var variable = $('#txtNuevaVariable').val().trim();
	var valor = $('#txtNuevoValor').val();

	if (variable === '') {
		$('#pErrorConfig').removeClass('d-none').text('El nombre de la variable es obligatorio');
		return;
	}
	if (variable.indexOf(' ') > -1) {
		$('#pErrorConfig').removeClass('d-none').text('El nombre de la variable no debe contener espacios');
		return;
	}

	$.ajax({
		url: 'php/guardarConfiguraciones.php',
		type: 'POST',
		dataType: 'json',
		data: { accion: 'agregar', confVariable: variable, confValor: valor }
	}).done(function(resp){
		if (resp && resp.success) {
			actualizarCookie(resp.variable, resp.valor);
			agregarFilaConfiguracion(resp.idConf, resp.variable, resp.valor);
			$('#modalNuevaConfiguracion').modal('hide');
			alertify.success('<i class="bi bi-check-circle"></i> ' + resp.message).delay(6);
		} else {
			$('#pErrorConfig').removeClass('d-none').text((resp && resp.message) ? resp.message : 'Error interno al guardar');
		}
	}).fail(function(){
		$('#pErrorConfig').removeClass('d-none').text('No se pudo conectar con el servidor');
	});
});

function agregarFilaConfiguracion(idConf, variable, valor) {
	var $tb = $('#tbConfig-otros');
	if ($tb.length === 0) { renderConfig(); $tb = $('#tbConfig-otros'); }
	$tb.find('.filaVacia').remove();
	$tb.append(filaConfig({ v: variable, label: variable, tipo: 'text' }, { idConf: idConf, confVariable: variable, confValor: valor }));
	$('[data-toggle="tooltip"]').tooltip();
}

/* ---------- Eliminar una variable ---------- */
$('#contenedorConfig').on('click', '.btnBorrarConfiguracion', function(){
	var fila = $(this).closest('tr');
	var idConf = fila.data('id');
	var variable = fila.data('variable');

	Swal.fire({
		icon: 'warning',
		title: '¿Eliminar variable?',
		html: 'Se eliminará <strong>' + variable + '</strong> de la configuración.',
		showCancelButton: true,
		confirmButtonText: 'Sí, eliminar',
		cancelButtonText: 'Cancelar',
		confirmButtonColor: '#d33',
		cancelButtonColor: '#6c757d'
	}).then(function(result){
		if (!result.isConfirmed) return;

		$.ajax({
			url: 'php/borrarConfiguracion.php',
			type: 'POST',
			dataType: 'json',
			data: { idConf: idConf }
		}).done(function(resp){
			if (resp && resp.success) {
				// Se elimina también la cookie asociada para que no quede un valor obsoleto
				document.cookie = variable + '=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT';
				var $tb = fila.closest('tbody');
				fila.remove();
				if ($tb.find('tr[data-variable]').length === 0) {
					$tb.append('<tr class="filaVacia"><td colspan="3" class="text-center text-muted">Sin variables.</td></tr>');
				}
				alertify.success('<i class="bi bi-check-circle"></i> ' + resp.message).delay(6);
			} else {
				alertify.error('<i class="bi bi-exclamation-diamond"></i> ' + ((resp && resp.message) ? resp.message : 'Error interno')).delay(8);
			}
		}).fail(function(){
			alertify.error('<i class="bi bi-exclamation-diamond"></i> No se pudo conectar con el servidor.').delay(8);
		});
	});
});

/* =========================================================
   LOCALES
   ========================================================= */
/* ---------- Persistir el arreglo JSON de locales en el servidor ---------- */
function persistirLocales(callback) {
	$.ajax({
		url: 'php/guardarConfiguraciones.php',
		type: 'POST',
		dataType: 'json',
		data: { accion: 'guardarLocales', locales: JSON.stringify(locales) }
	}).done(function(resp){
		if (resp && resp.success) {
			if (resp.locales) { locales = resp.locales; }
			renderLocales();
			alertify.success('<i class="bi bi-check-circle"></i> ' + resp.message).delay(5);
			if (typeof callback === 'function') callback(true, resp);
		} else {
			alertify.error('<i class="bi bi-exclamation-diamond"></i> ' + ((resp && resp.message) ? resp.message : 'Error interno')).delay(8);
			if (typeof callback === 'function') callback(false, resp);
		}
	}).fail(function(){
		alertify.error('<i class="bi bi-exclamation-diamond"></i> No se pudo conectar con el servidor.').delay(8);
		if (typeof callback === 'function') callback(false, null);
	});
}

function renderLocales() {
	var $tb = $('#tbodyLocales');
	$tb.empty();
	$('#spanNumLocales').text(locales.length);

	if (locales.length === 0) {
		$tb.html('<tr><td colspan="7" class="text-center">No existen locales registrados.</td></tr>');
		return;
	}

	$.each(locales, function(i, l) {
		var esActual = (Number(l.idLocal) === Number(idLocalActual));
		var estado = (Number(l.activo) === 1)
			? '<span class="badge badge-success">Activo</span>'
			: '<span class="badge badge-secondary">Inactivo</span>';

		var btnUsar = esActual
			? '<button class="btn btn-success btn-sm border border-light" disabled data-toggle="tooltip" data-placement="top" title="Local actual"><i class="bi bi-check-circle"></i></button> '
			: '<button class="btn btn-outline-success btn-sm border border-light btnUsarLocal" data-idlocal="' + (l.idLocal || '') + '" data-nombre="' + String(l.nombre || '').replace(/"/g, '&quot;') + '" data-toggle="tooltip" data-placement="top" title="Usar este local"><i class="bi bi-box-arrow-in-right"></i></button> ';

		var fila = '<tr data-indice="' + i + '"' + (esActual ? ' class="table-success"' : '') + '>' +
			'<td class="text-center">' + (i + 1) + '</td>' +
			'<td>' + (l.idLocal || '') + '</td>' +
			'<td><code>' + (l.codigo || '') + '</code></td>' +
			'<td>' + (l.nombre || '') + (esActual ? ' <span class="badge badge-success">Actual</span>' : '') + '</td>' +
			'<td>' + (l.direccion || '') + '</td>' +
			'<td class="text-center">' + estado + '</td>' +
			'<td class="text-center">' +
				btnUsar +
				'<button class="btn btn-outline-primary btn-sm border border-light btnEditLocal" data-toggle="tooltip" data-placement="top" title="Editar local"><i class="bi bi-pencil-square"></i></button> ' +
				'<button class="btn btn-outline-danger btn-sm border border-light btnBorrarLocal" data-toggle="tooltip" data-placement="top" title="Eliminar local"><i class="bi bi-trash"></i></button>' +
			'</td>' +
		'</tr>';
		$tb.append(fila);
	});
	$('[data-toggle="tooltip"]').tooltip();
}

/* ---------- Usar un local: refresca la cookie ckIdLocal y recarga ---------- */
$('#tbodyLocales').on('click', '.btnUsarLocal', function(){
	var idLocal = $(this).data('idlocal');
	var nombre = $(this).data('nombre') || ('Local ' + idLocal);
	if (!idLocal) return;
	Swal.fire({
		icon: 'question',
		title: 'Cambiar de local',
		html: 'Se cambiará la vista al local <strong>' + nombre + '</strong>.',
		showCancelButton: true,
		confirmButtonText: 'Sí, cambiar',
		cancelButtonText: 'Cancelar',
		confirmButtonColor: '#7030a0',
		cancelButtonColor: '#6c757d'
	}).then(function(result){
		if (!result.isConfirmed) return;
		cambiarLocal(idLocal);
	});
});

/* ---------- Establece la cookie del local activo y recarga la vista ---------- */
function cambiarLocal(idLocal) {
	// 3 horas, igual que la cookie de sesión
	document.cookie = 'ckIdLocal=' + idLocal + '; path=/; max-age=' + (60 * 60 * 3);
	window.location.href = 'facturador.php';
}

function siguienteIdLocal() {
	var max = 0;
	$.each(locales, function(i, l){
		if (Number(l.idLocal) > max) max = Number(l.idLocal);
	});
	return max + 1;
}

/* ---------- Abrir modal: nuevo local ---------- */
$('#btnAgregarLocal').click(function(){
	editandoLocal = -1;
	$('#tituloModalLocal').text('Agregar local');
	$('#txtLocalId').val(siguienteIdLocal());
	$('#txtLocalCodigo').val('');
	$('#txtLocalNombre').val('');
	$('#txtLocalDireccion').val('');
	$('#selLocalActivo').val('1');
	$('#pErrorLocal').addClass('d-none').text('');
	$('#modalLocal').modal('show');
});

/* ---------- Abrir modal: editar local ---------- */
$('#tbodyLocales').on('click', '.btnEditLocal', function(){
	var i = $(this).closest('tr').data('indice');
	var l = locales[i] || {};
	editandoLocal = i;
	$('#tituloModalLocal').text('Editar local');
	$('#txtLocalId').val(l.idLocal);
	$('#txtLocalCodigo').val(l.codigo);
	$('#txtLocalNombre').val(l.nombre);
	$('#txtLocalDireccion').val(l.direccion);
	$('#selLocalActivo').val(String(l.activo));
	$('#pErrorLocal').addClass('d-none').text('');
	$('#modalLocal').modal('show');
});

/* ---------- Aceptar el formulario del local ---------- */
$('#btnGuardarLocalForm').click(function(){
	var idLocal = parseInt($('#txtLocalId').val(), 10);
	var codigo = $('#txtLocalCodigo').val().trim();
	var nombre = $('#txtLocalNombre').val().trim();
	var direccion = $('#txtLocalDireccion').val().trim();
	var activo = parseInt($('#selLocalActivo').val(), 10);

	if (!idLocal || idLocal < 1) {
		$('#pErrorLocal').removeClass('d-none').text('El idLocal debe ser un número mayor a 0');
		return;
	}
	if (nombre === '') {
		$('#pErrorLocal').removeClass('d-none').text('El nombre del local es obligatorio');
		return;
	}

	var duplicado = false;
	$.each(locales, function(i, l){
		if (i !== editandoLocal && Number(l.idLocal) === idLocal) duplicado = true;
	});
	if (duplicado) {
		$('#pErrorLocal').removeClass('d-none').text('Ya existe un local con el idLocal ' + idLocal);
		return;
	}

	var registro = { idLocal: idLocal, codigo: codigo, nombre: nombre, direccion: direccion, activo: activo };

	var anterior = (editandoLocal === -1) ? null : locales[editandoLocal];
	if (editandoLocal === -1) {
		locales.push(registro);
	} else {
		locales[editandoLocal] = registro;
	}
	renderLocales();

	// Se guarda de inmediato en la base de datos (sin esperar a "Guardar locales")
	$('#btnGuardarLocalForm').prop('disabled', true);
	persistirLocales(function(ok){
		$('#btnGuardarLocalForm').prop('disabled', false);
		if (ok) {
			$('#modalLocal').modal('hide');
		} else {
			// Si falla, se revierte el cambio en memoria
			if (anterior === null) {
				locales.pop();
			} else {
				locales[editandoLocal] = anterior;
			}
			renderLocales();
			$('#pErrorLocal').removeClass('d-none').text('No se pudo guardar el local en el servidor');
		}
	});
});

/* ---------- Eliminar local ---------- */
$('#tbodyLocales').on('click', '.btnBorrarLocal', function(){
	var i = $(this).closest('tr').data('indice');
	var l = locales[i] || {};
	Swal.fire({
		icon: 'warning',
		title: '¿Eliminar local?',
		html: 'Se quitará <strong>' + (l.nombre || ('Local ' + l.idLocal)) + '</strong> de la lista.',
		showCancelButton: true,
		confirmButtonText: 'Sí, eliminar',
		cancelButtonText: 'Cancelar',
		confirmButtonColor: '#d33',
		cancelButtonColor: '#6c757d'
	}).then(function(result){
		if (!result.isConfirmed) return;
		var eliminado = locales.splice(i, 1)[0];
		renderLocales();

		// Se guarda de inmediato en la base de datos
		persistirLocales(function(ok){
			if (!ok) {
				// Si falla, se restaura el local eliminado
				locales.splice(i, 0, eliminado);
				renderLocales();
			}
		});
	});
});
</script>
</body>
</html>
