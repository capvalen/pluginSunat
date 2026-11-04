<?php
header('Content-Type: application/json');
include __DIR__ . "/conexion.php";

$id = isset($_POST['idConf']) ? intval($_POST['idConf']) : 0;

if ($id <= 0) {
	echo json_encode(['success' => false, 'message' => 'Identificador inválido']);
	exit;
}

$resVar = $cadena->query("SELECT `confVariable` FROM `configuracion` WHERE `idConf` = $id");
$rowVar = $resVar ? $resVar->fetch_assoc() : null;

if (!$rowVar) {
	echo json_encode(['success' => false, 'message' => 'La variable ya no existe']);
	exit;
}

if ($cadena->query("DELETE FROM `configuracion` WHERE `idConf` = $id")) {
	echo json_encode([
		'success'  => true,
		'message'  => 'Variable «' . $rowVar['confVariable'] . '» eliminada',
		'variable' => $rowVar['confVariable']
	]);
} else {
	echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $cadena->error]);
}
