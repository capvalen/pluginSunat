<?php
header('Content-Type: application/json');
include __DIR__ . "/conexion.php";

$accion = isset($_POST['accion']) ? $_POST['accion'] : 'actualizar';

/* ============================================================
   Agregar una nueva variable de configuración
   ============================================================ */
if ($accion === 'agregar') {
	$variable = isset($_POST['confVariable']) ? trim($_POST['confVariable']) : '';
	$valor    = isset($_POST['confValor'])    ? trim($_POST['confValor'])    : '';

	if ($variable === '') {
		echo json_encode(['success' => false, 'message' => 'El nombre de la variable es obligatorio']);
		exit;
	}

	$variableEsc = $cadena->real_escape_string($variable);
	$valorEsc    = $cadena->real_escape_string($valor);

	$existe = $cadena->query("SELECT idConf FROM `configuracion` WHERE `confVariable` = '$variableEsc'");
	if ($existe && $existe->num_rows > 0) {
		echo json_encode(['success' => false, 'message' => 'Ya existe una variable con el nombre «' . $variable . '»']);
		exit;
	}

	$sql = "INSERT INTO `configuracion` (`confVariable`, `confValor`) VALUES ('$variableEsc', '$valorEsc')";
	if ($cadena->query($sql)) {
		echo json_encode([
			'success'   => true,
			'message'   => 'Variable agregada correctamente',
			'idConf'    => $cadena->insert_id,
			'variable'  => $variable,
			'valor'     => $valor
		]);
	} else {
		echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $cadena->error]);
	}
	exit;
}

/* ============================================================
   Guardar la lista de locales como JSON en 'locales-json'
   El confValor es un arreglo JSON con los datos de cada local
   ============================================================ */
if ($accion === 'guardarLocales') {
	$json = isset($_POST['locales']) ? $_POST['locales'] : '[]';
	$decoded = json_decode($json, true);

	if (!is_array($decoded)) {
		echo json_encode(['success' => false, 'message' => 'El formato de locales no es válido']);
		exit;
	}

	// Se normalizan los campos de cada local
	$limpios = [];
	foreach ($decoded as $loc) {
		if (!is_array($loc)) continue;
		$limpios[] = [
			'idLocal'   => isset($loc['idLocal']) ? intval($loc['idLocal']) : 0,
			'codigo'    => isset($loc['codigo'])    ? trim($loc['codigo'])    : '',
			'nombre'    => isset($loc['nombre'])    ? trim($loc['nombre'])    : '',
			'direccion' => isset($loc['direccion']) ? trim($loc['direccion']) : '',
			'activo'    => (isset($loc['activo']) && ($loc['activo'] == 1 || $loc['activo'] === '1' || $loc['activo'] === true)) ? 1 : 0
		];
	}

	$jsonLimpio = json_encode($limpios, JSON_UNESCAPED_UNICODE);
	$valorEsc   = $cadena->real_escape_string($jsonLimpio);

	$resVar = $cadena->query("SELECT `idConf` FROM `configuracion` WHERE `confVariable` = 'locales-json' LIMIT 1");
	$rowVar = $resVar ? $resVar->fetch_assoc() : null;

	if ($rowVar) {
		$sql = "UPDATE `configuracion` SET `confValor` = '$valorEsc' WHERE `idConf` = " . intval($rowVar['idConf']);
	} else {
		$sql = "INSERT INTO `configuracion` (`confVariable`, `confValor`) VALUES ('locales-json', '$valorEsc')";
	}

	if ($cadena->query($sql)) {
		echo json_encode([
			'success' => true,
			'message' => 'Se guardaron ' . count($limpios) . ' local(es)',
			'locales' => $limpios
		]);
	} else {
		echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $cadena->error]);
	}
	exit;
}

/* ============================================================
   Actualizar en lote los valores existentes
   ============================================================ */
$idConf  = isset($_POST['idConf'])  ? $_POST['idConf']  : [];
$valores = isset($_POST['confValor']) ? $_POST['confValor'] : [];

if (!is_array($idConf) || count($idConf) === 0) {
	echo json_encode(['success' => false, 'message' => 'No hay valores para actualizar']);
	exit;
}

$ok = 0;
$errores = 0;
$cambios = [];

foreach ($idConf as $k => $id) {
	$id = intval($id);
	if ($id <= 0) continue;

	$valor = isset($valores[$k]) ? $cadena->real_escape_string($valores[$k]) : '';

	/* Se obtiene la variable para poder actualizar la cookie en el navegador */
	$resVar = $cadena->query("SELECT `confVariable` FROM `configuracion` WHERE `idConf` = $id");
	$rowVar = $resVar ? $resVar->fetch_assoc() : null;
	if (!$rowVar) { $errores++; continue; }

	if ($cadena->query("UPDATE `configuracion` SET `confValor` = '$valor' WHERE `idConf` = $id")) {
		$ok++;
		$cambios[] = ['variable' => $rowVar['confVariable'], 'valor' => $valor];
	} else {
		$errores++;
	}
}

echo json_encode([
	'success'  => ($errores === 0),
	'message'  => 'Se actualizaron ' . $ok . ' variable(s)' . ($errores > 0 ? ', ' . $errores . ' con error' : ''),
	'actualizados' => $ok,
	'errores'  => $errores,
	'cambios'  => $cambios
]);
