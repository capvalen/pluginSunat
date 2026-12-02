<table class="table table-light" id="tablaSysConta">
	<thead class="thead-dark">
		<tr>
			<th>#</th>
			<th>Comprobante</th>
			<th>Serie-Correlativo</th>
			<th>Fecha Emis.</th>
			<th>R.U.C.</th>
			<th>Razón social</th>
			<th>Producto</th>
			<th>Cantidad</th>
			<th>Valor Unit.</th>
			<th>Igv Unit.</th>
			<th>Sub Total</th>
			<th>Estado</th>
		</tr>
	</thead>
	<tbody>
<?php
date_default_timezone_set('America/Lima');
include "conexion.php";

if( isset($_POST['fecha']) && isset($_POST['producto'])){
	$fecha = $_POST['fecha'];
	$fecha2 = isset($_POST['fecha2']) ? $_POST['fecha2'] : $_POST['fecha'];
	$idProducto = intval($_POST['producto']);

	$sql="SELECT fc.dniRUC, fc.factTipoDocumento, c.compDescripcion, fc.razonSocial, fc.comprobanteEmitido, fc.fechaEmision,
	`descripcionItem`, `facSerieCorre`, `cantidadItem`, `valorUnitario`, `igvUnitario`, `mtoPrecioVenta`, `mtoValorVenta`
	FROM `fact_detalle` fd
	inner join fact_cabecera fc on fd.facSerieCorre = concat(fc.factSerie, '-', fc.factCorrelativo)
	inner join comprobante c on c.idComprobante = fc.factTipoDocumento
	WHERE fc.`fechaEmision` between '{$fecha}' and '{$fecha2}' and fd.`idProducto` = {$idProducto}
	ORDER BY fc.`fechaEmision` asc, fc.`factSerie` asc, fc.`factCorrelativo` asc;";

	$resultado=$cadena->query($sql);
	$numero = $resultado->num_rows;
	if($numero==0){ ?>
<tr>
	<td colspan="12">No hay comprobantes con ese producto entre <?= htmlspecialchars($fecha) ?> y <?= htmlspecialchars($fecha2) ?>.</td>
</tr>
<?php }
	$i=1;
	while($row=$resultado->fetch_assoc()){
		$fEmision1 = new DateTime($row['fechaEmision']);
	?>
	<tr>
		<td><?= $i; ?></td>

		<td><?= $row['compDescripcion']; ?></td>
		<td class="tdCorrelativo"><?= $row['facSerieCorre']; ?></td>
		<td data-sort-value="<?php echo $fEmision1->format('ymd'); ?>"><?php echo $fEmision1->format('d/m/Y'); ?></td>

		<td class="tableexport-string"><?= $row['dniRUC']; ?></td>
		<td class="text-capitalize"><?= $row['razonSocial']; ?></td>
		<td class="text-capitalize"><?= $row['descripcionItem']; ?></td>
		<td class="text-capitalize"><?= $row['cantidadItem']; ?></td>
		<td class="text-capitalize"><?= $row['valorUnitario']; ?></td>
		<td class="text-capitalize"><?= $row['igvUnitario']; ?></td>
		<td class="text-capitalize"><?= $row['mtoPrecioVenta']; ?></td>
		<td class="text-capitalize" style="white-space: nowrap;"><?= ['1' => 'Emitido', '2' => 'De Baja', '3' => 'Enviado a SUNAT', '4' => 'Borrado'][$row['comprobanteEmitido']] ?? 'Sin emitir'; ?></td>

	</tr>
<?php 	$i++;
	}
}else{ ?>
<tr><td colspan="12">Faltan parámetros para generar el reporte.</td></tr>
<?php } ?>
	</tbody>
</table>
