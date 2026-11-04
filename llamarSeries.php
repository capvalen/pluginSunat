<?php
include "php/conexion.php";
include "generales.php";

// Local del usuario logueado (cookie ckIdLocal); si no existe se usa 1 (principal)
$idLocal = (isset($_COOKIE['ckIdLocal']) && $_COOKIE['ckIdLocal'] > 0) ? intval($_COOKIE['ckIdLocal']) : 1;

$filas = array();
$sql="SELECT * FROM `fact_series` WHERE idLocal = {$idLocal}";
$resultado=$cadena->query($sql);
$i=0;
while($row=$resultado->fetch_assoc()){ 
	$filas[$i] = $row;
	$i++;
}
echo json_encode( $filas);
?>