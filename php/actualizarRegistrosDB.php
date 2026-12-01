<?php 

include __DIR__. "/conexion.php";
$_POST = json_decode(file_get_contents('php://input'),true);

if(!isset($_POST['completo'])){

	foreach ($_POST['comprobantes'] as $comprobante) {

		$sqlEstado="SELECT comprobanteEmitido FROM `fact_cabecera` where idComprobante={$comprobante}	";
		$resultadoEstado=$esclavo->query($sqlEstado);
		$rowEstado=$resultadoEstado->fetch_assoc();
		if($rowEstado['comprobanteEmitido']=='2'){ //de baja
			$estado=4; //baja ya enviada
		}else{
			$estado=3;
		}

		$sql="UPDATE `facturador` SET `estado` = '{$estado}' WHERE `facturador`.`idComprobante` = {$comprobante};";
		//echo $sql;
		$resultado=$cadena->query($sql);
		
	}

}else{

	foreach ($_POST['comprobantes'] as $comprobante) {

		$sqlEstado="SELECT idComprobante, comprobanteEmitido FROM `fact_cabecera` where concat(factSerie, '-', factCorrelativo) = '{$comprobante}'	";
		$resultadoEstado=$esclavo->query($sqlEstado);
		$rowEstado=$resultadoEstado->fetch_assoc();
		if(!$rowEstado){
			continue;
		}
		$idComprobante=$rowEstado['idComprobante'];
		if($rowEstado['comprobanteEmitido']=='2'){ //de baja
			$estado=4; //baja ya enviada
		}else{
			$estado=3;
		}

		$sql="UPDATE `facturador` SET `estado` = '{$estado}' WHERE `facturador`.`idComprobante` = {$idComprobante};";
		//echo $sql;
		$resultado=$cadena->query($sql);
		
	}

}

?>