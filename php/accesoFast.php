<?php
require __DIR__. '/conexion.php';

$token = $_GET['token'] ?? null;

if (!$token) {
    die("Token no proporcionado");
}

// Buscar token en BD
$stmt = $datab->prepare("SELECT * FROM usuario WHERE token = ?");
$stmt->execute([$token]);
$data = $stmt->fetch();

if (!$data) {
    die("Token inválido");
}

/*// Validar expiración      <----- Implementar a futuro
if (strtotime($data['expires_at']) < time()) {
    die("Token expirado");
}*/

// Iniciar sesión
$_POST['user'] = $data['usuNick'];
$_POST['token'] = $token;
$_POST['entrada'] = 'token';
ob_start();
include "validarSesion.php";
$response = ob_get_clean();

// Si el acceso fue concedido, se refresca la cookie del local/sede.
// La sede puede venir por GET como idSede (distinta a la del usuario); si no viene, se usa 1 (principal).
if (trim($response) === "concedido") {
	$expira = time() + 60 * 60 * 3; // igual que la cookie de sesión
	$idLocal = (isset($_GET['idSede']) && intval($_GET['idSede']) > 0) ? intval($_GET['idSede']) : 1;
	setcookie('ckIdLocal', $idLocal, $expira, '/');
}

// Redirigir
if( trim($response) === "concedido" &&  in_array($_POST['user'], ['operario', 'cpariona']) ){
  header("Location: ../envioFactura.php");
	exit;
}

// Evaluar respuesta
if (trim($response) === "concedido") {
    header("Location: ../facturador.php");
    exit;
} else {
    echo "Acceso denegado";
}
exit;