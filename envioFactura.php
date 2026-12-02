<?php
include "generales.php";
include 'php/conexion.php';
if( !isset($_COOKIE['ckUsuario']) ){ 
	header("Location: index.html");
	die();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
	<title>Facturador electrónico -Infocat Soluciones</title>
	<?php include 'headers.php'; ?>
	<script src="https://cdn.jsdelivr.net/npm/vue@2/dist/vue.js"></script>
	<script src="https://unpkg.com/axios/dist/axios.min.js"></script>

</head>
<body>
<style>
	
</style>
<?php include 'menu-wrapper.php'; ?>
<div class="container" id="app">
	<h1>Enviar facturas</h1>
	<p>Todas las facturas que no han sido enviadas aún a SUNAT. </p>
	<div class="row">
		<button class="btn btn-outline-primary mb-3" @click="enviarComprobantes()"><i class="bi bi-file-earmark-zip"></i> Generar comprobantes TXT</button>
		<button class="btn btn-outline-success ml-2 mb-3" @click="actualizarDB()"><i class="bi bi-arrow-repeat"></i> Actualizar DB</button>
	</div>
	<table class="table table-hover">
		<thead>
			<tr>
				<th>#</th>
				<th>ID</th>
				<th>Comprobante</th>
				<th>Fecha Comprobante</th>
				<th>Ocurencia</th>
				<th>Estado</th>
				<th><i class="bi bi-check-all"></i> <input type="checkbox" id="chkTodo" checked @change="incluirTodo()"></th>
			</tr>
		</thead>
		<tbody>
			
				<tr v-for="(comprobante, index) in comprobantes">
					<td>{{index+1}}</td>
					<td>{{comprobante.idComprobante}}</td>
					<td>{{comprobante.factSerie}} {{comprobante.factCorrelativo}}</td>
					<td>{{comprobante.factFecha}}</td>
					<td>{{comprobante.fechaOcurrencia}}</td>
					<td>{{comprobante.estado}}</td>
					<td><label @click="enlistar($event.target.checked, comprobante.idComprobante)"><input type="checkbox" class="checkbox" > </label></td>
				</tr>
				<?php
			
			?>
		</tbody>
	</table>	
</div>

<script>
	var app = new Vue({
  el: '#app',
  data: {
    comprobantes:[],
		seleccionados:[]
  },
	methods:{
		todaData(){
			axios.get('php/listarComprobantesRestantesSUNAT.php')
      .then(function (response) { //console.log( response );
				app.comprobantes = response.data;
				app.$nextTick(() => app.incluirTodo());
      })
      .catch(function (error) {
         console.log(error);
      });
			
		},
		enlistar( estado, idComprobante ){ //console.log( 'estado ' + estado );
			if (estado){
				this.seleccionados.push(idComprobante)
			}else{
				/* console.log( 'borrando '+ idComprobante );
				console.log( this.seleccionados ); */
				const posicion = this.seleccionados.indexOf(idComprobante);
				//console.log( posicion );
				if(posicion >-1){
					this.seleccionados.splice(posicion, 1)
				}
			}
		},
		enviarComprobantes(){
			axios('php/limpiarServidorSunat.php')
			.then((response)=> { console.log(response.data);
				axios.post('php/crearArchivosFacturacion.php', {
					comprobantes: app.seleccionados
				})
				.then( function (response) {
					console.log( response.data );
					if(response.data[0] == 'Archivo Zip creado'){
						let filename = `datosSunat_${response.data[1]}.zip`
						fetch(`comprobantes/datosSunat_${response.data[1]}.zip`).then(function(t) {
							return t.blob().then((b)=>{
								var a = document.createElement("a");
								a.href = URL.createObjectURL(b);
								a.setAttribute("download", filename);
								a.click();
								a.remove();
							});
						});
					}
				})
				.catch(function (error) {
					console.log( error );
				})
			})
			.catch( (error) =>{console.log( error );})
		},
		soloLimpiar(){
			axios('php/limpiarServidorSunat.php')
			.then((response)=> {console.log( console.log(response.data));
			})
			.catch( (error) =>{console.log( error );})
		},
		actualizarDB(){
			axios.post('php/actualizarRegistrosDB.php', {comprobantes: app.seleccionados})
			.then((response)=>{ console.log( response.data );})
			.catch((error)=>{ console.log( error );});
		},
		incluirTodo(){
			var chkTodo = document.getElementById('chkTodo');
			if (chkTodo.checked) {
				this.comprobantes.forEach(caso => this.enlistar(true, caso.idComprobante));
				document.querySelectorAll('tbody .checkbox').forEach(chk => chk.checked = true);
			} else {
				this.seleccionados = [];
				document.querySelectorAll('tbody .checkbox').forEach(chk => chk.checked = false);
			}
		}
		
	}
});
app.todaData();
</script>

<?php include 'modals-emision.php'; ?>
<?php include "footer.php"; ?>
<script>
	$.decimalSuper = <?= json_encode($decimalesSuper) ?>;
	$.porcentajeIGV1 = <?= json_encode($porcentajeIGV1) ?>;
	$.casaHost = <?= json_encode($casaHost) ?>;
</script>
<script src="js/emision.js"></script>
</body>
</html>