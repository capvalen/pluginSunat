<?php
include "fpdf/fpdf.php";
include('phpqrcode/qrlib.php');

include 'php/conexion.php';
include 'generales.php';
include 'php/localActual.php';
require "NumeroALetras.php";

/**
 * Escribe una línea centrada con la ETIQUETA en negrita y el valor en normal.
 * Si el texto no cabe a lo ancho del ticket, se reparte en varias líneas.
 */
if (!function_exists('textoEtiquetaCentrada')) {
	function textoEtiquetaCentrada($pdf, $etiqueta, $valor, $alto = 3, $tamano = 8) {
		$pdf->Ln(0); // conserva la posición vertical y reinicia X al margen izquierdo
		$margen = $pdf->GetX();
		$anchoDisponible = $pdf->GetPageWidth() - 2 * $margen;

		// Palabras con su estilo (etiqueta = negrita, valor = normal)
		$tokens = array();
		foreach (preg_split('/\s+/', trim($etiqueta)) as $p) {
			if ($p !== '') $tokens[] = array('t' => $p, 'b' => true);
		}
		foreach (preg_split('/\s+/', trim($valor)) as $p) {
			if ($p !== '') $tokens[] = array('t' => $p, 'b' => false);
		}
		if (!$tokens) return;

		// Ancho de cada palabra según su estilo
		$anchos = array();
		foreach ($tokens as $i => $tk) {
			$pdf->SetFont('Arial', $tk['b'] ? 'B' : '', $tamano);
			$anchos[$i] = $pdf->GetStringWidth($tk['t']);
		}
		$pdf->SetFont('Arial', '', $tamano);
		$anchoEspacio = $pdf->GetStringWidth(' ');

		// Repartir las palabras en líneas que quepan en el ancho disponible
		$lineas = array();
		$linea = array();
		$anchoLinea = 0;
		foreach ($tokens as $i => $tk) {
			$suma = $anchos[$i] + ($linea ? $anchoEspacio : 0);
			if ($linea && ($anchoLinea + $suma) > $anchoDisponible) {
				$lineas[] = $linea;
				$linea = array();
				$anchoLinea = 0;
				$suma = $anchos[$i];
			}
			$linea[] = $i;
			$anchoLinea += $suma;
		}
		if ($linea) $lineas[] = $linea;

		// Imprimir cada línea centrada, combinando negrita y normal
		foreach ($lineas as $lf) {
			$total = 0;
			$n = count($lf);
			foreach ($lf as $k => $i) {
				$total += $anchos[$i] + ($k < $n - 1 ? $anchoEspacio : 0);
			}
			$pdf->SetX(($pdf->GetPageWidth() - $total) / 2);
			foreach ($lf as $k => $i) {
				$pdf->SetFont('Arial', $tokens[$i]['b'] ? 'B' : '', $tamano);
				$texto = $tokens[$i]['t'] . ($k < $n - 1 ? ' ' : '');
				$pdf->Cell($anchos[$i] + ($k < $n - 1 ? $anchoEspacio : 0), $alto, utf8_decode($texto), 0, 0, '');
			}
			$pdf->Ln($alto);
		}
	}
}

$serieParam = isset($_GET['serie']) ? trim($_GET['serie']) : '';
$correlativoParam = isset($_GET['correlativo']) ? trim($_GET['correlativo']) : '';

if ($serieParam === '' || $correlativoParam === '') {
?>
	<h3>Comprobante inválido</h3>
	<p>No se encontró ningún comprobante</p>
<?php
	die();
}

$token = base64_encode($serieParam . '-' . $correlativoParam);
if ($token <> ($_GET['token'] ?? '')) {
?>
	<h3>Token inválido</h3>
	<p>No se encontró ningún comprobante</p>
<?php
	die();
}

$serieParamEsc = $esclavo->real_escape_string($serieParam);
$correlativoParamEsc = $esclavo->real_escape_string($correlativoParam);
$esServicio = true;

$sqlSeries = "SELECT fc.`idLocal`, fc.`idComprobante`, `factTipoDocumento`, case `factTipoDocumento` when 1 then 'FACTURA ELECTRÓNICA' when 3 then 'BOLETA ELECTRÓNICA' when -1 then 'PROFORMA' when 0 then 'TICKET' end as 'queDoc', `factSerie`, `factCorrelativo`, `tipOperacion`, fc.`fechaEmision`, `fechaVencimiento`, `codLocalEmisor`, `tipDocUsuario`, `dniRUC`, `razonSocial`, `tipoMoneda`, `costoFinal`, `IGVFinal`, `totalFinal`, `sumDescTotal`, `sumOtrosCargos`, `sumTotalAnticipos`, `sumImpVenta`, `ublVersionId`, `customizationId`, `ideTributo`, `nomTributo`, `codTipTributo`, `mtoBaseImponible`, `mtoTributo`, `codLeyenda`, `desLeyenda`, `comprobanteEmitido`, `comprobanteFechado`, count(fd.codItem) as cantFilas, esContado, observaciones
FROM `fact_cabecera` fc
inner join fact_detalle fd on concat(fc.factSerie, '-', fc.factCorrelativo) = fd.facSerieCorre
WHERE fc.factSerie = '{$serieParamEsc}' and fc.factCorrelativo='{$correlativoParamEsc}' and factTipoDocumento in (1,3);"; //group by fd.idCabecera
//echo $sqlSeries; 
$resultadoSeries = $esclavo->query($sqlSeries);
$rowSeries = ($resultadoSeries) ? $resultadoSeries->fetch_assoc() : null;

// El count() de la consulta devuelve siempre 1 fila, por eso se valida el idComprobante
if (!$rowSeries || empty($rowSeries['idComprobante'])) {
?>
	<h3>Comprobante inválido</h3>
	<p>No se encontró ningún comprobante</p>
<?php
	die();
}

$sqlCreditos = "SELECT * from fechasCreditos where idCabecera = {$rowSeries['idComprobante']};";
$respCreditos = $esclavo->query($sqlCreditos);

$caso = "-0{$rowSeries['factTipoDocumento']}-"; // 01 para factura, 03 para boleta

$serie = $rowSeries['factSerie'];
$soy = $rowSeries['queDoc'];
$correlativo = $rowSeries['factCorrelativo'];

if (in_array($rowSeries['queDoc'], ['PROFORMA', 'TICKET INTERNO'])) {
	$factura =  $correlativo;
} else {
	$factura =  $serie . '-' . $correlativo;
}
$nombreArchivo = $rucEmisor . $caso . $factura;


/* $sqlBase="SELECT totalFinal from `fact_cabecera` where factSerie = '{$_GET['serie']}' and factCorrelativo='{$_GET['correlativo']}' and factTipoDocumento = '{$_GET['tipo']}';";
$resultadoBase=$cadena->query($sqlBase);
$rowBase=$resultadoBase->fetch_assoc(); */


$sqlCabeza = "SELECT * from `fact_cabecera` where factSerie = '{$serieParamEsc}' and factCorrelativo='{$correlativoParamEsc}' and factTipoDocumento in (1,3);";

$resultadoCabeza = $cadena->query($sqlCabeza);
$filasCabeza = $resultadoCabeza->num_rows;
$rowC = $resultadoCabeza->fetch_assoc();

$idCabecera = $rowC['idComprobante'];

$parteEntera = intval($rowC['totalFinal']);
$parteDecimal = ($rowC['totalFinal'] - $parteEntera) * 100;
if ($parteDecimal == '0') {
	$parteDecimal = '00';
}
//Pedir las letras del monto facturado

$letras = trim(NumeroALetras::convertir($parteEntera)) . ' SOLES ' . $parteDecimal . '/100 MN';

if ($filasCabeza == 1) {

	if (strlen($rowC['dniRUC']) == 11) {
		$tipoDoc = '6';
	} else if (strlen($rowC['dniRUC']) == 8) {
		$tipoDoc = '1';
	} else if (strlen($rowC['dniRUC']) == 0) {
		$tipoDoc = '0';
	}
	$descuento = $rowC['sumDescTotal'];
	$costo = str_replace(',', '', number_format($rowC['costoFinal'], 2));
	$igvFin = str_replace(',', '', number_format($rowC['IGVFinal'], 2));
	$totFin = str_replace(',', '', number_format($rowC['totalFinal'], 2));
}

$fecha = new DateTime($rowC['fechaEmision']);

$tempDir = './';
$filename = "qrtemp";
$body =  $rucEmisor . $separador . $rowSeries['factTipoDocumento'] . $separador . $serie . $separador . $correlativo . $separador . $rowC['IGVFinal'] . $separador . $rowC['totalFinal'] . $separador . $fecha->format('d/m/Y') . $separador . $tipoDoc . $separador . $rowC['dniRUC'] . $separador . $rowC['factPlaca'] . $separador;
$codeContents = $body;
QRcode::png($codeContents, $tempDir . '' . $filename . '.png', QR_ECLEVEL_L, 5);

// Si el comprobante pertenece a una sucursal (idLocal > 1), se busca su dirección.
// Solo se consulta la BD en ese caso, ya que la mayoría de comprobantes van al local principal (idLocal = 1).
$sucursalDireccion = '';
if (isset($rowC['idLocal']) && intval($rowC['idLocal']) > 1) {
	$sucursalDireccion = obtenerDireccionLocal($cadena, intval($rowC['idLocal']));
}


//Extraido de https://evilnapsis.com/2018/04/26/php-formato-de-ticket-basico-para-impresoras-de-tickets-con-fpdf/
$altoExtra = ($sucursalDireccion !== '') ? 10 : 0; //espacio para la línea adicional "Sucursal:"
$pdf = new FPDF($orientation = 'P', $unit = 'mm', array(75, (20 * (5 + $rowSeries['cantFilas']) + (5 + $respCreditos->num_rows)) + 50 + $altoExtra)); //N° lineas * 6 + 60 espacio minimo //75 es los mm de ancho
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 9);    //Letra Arial, negrita (Bold), tam. 20
$textypos = 4;
$pdf->setY(2);
$pdf->setX(0);
$anchoImg = 60;
$x = ($pdf->GetPageWidth() - $anchoImg) / 2;
$pdf->Image('bitmap.jpg', $x, 0, $anchoImg, 0);
$pdf->setY(18);

$pdf->Cell(0, $textypos, utf8_decode($soy), 0, 0, 'C');
$pdf->Ln();
$pdf->Cell(0, $textypos, $factura, 0, 0, 'C');
$pdf->Ln();
$pdf->Cell(0, $textypos, "R.U.C. " . $rucEmisor, 0, 0, 'C');
$pdf->Ln();
$pdf->Cell(0, $textypos, $nombreEmisor, 0, 0, 'C');
$pdf->SetFont('Arial', '', 8);
$pdf->Ln();
textoEtiquetaCentrada($pdf, 'Dirección Fiscal:', $direccionEmisor, 3, 8);
if ($sucursalDireccion !== '') {
	textoEtiquetaCentrada($pdf, 'Sucursal:', $sucursalDireccion, 3, 8);
}
$pdf->SetFont('Arial', '', 8);
if (trim($celularEmisor) !== '') {
	$pdf->Cell(0, $textypos, 'Celular: ' . $celularEmisor, 0, 0, 'C');
	$pdf->Ln();
}
$pdf->Cell(0, $textypos, '-------------', 0, 0, 'C');
$pdf->Ln();
$pdf->setX(2);

$pdf->Cell(0, 3, 'RUC: ' . $rowC['dniRUC'], 0, 0);

$pdf->Ln(3);
$pdf->setX(2);
$pdf->MultiCell(70, 4, utf8_decode('Razón Social: ' . ucwords(strtolower($rowC['razonSocial']))));
$pdf->setX(2);
$pdf->MultiCell(70, 4, utf8_decode('Dirección: ' . ucwords(strtolower($rowC['cliDireccion']))));
//$pdf->Cell( 0, 3, utf8_decode('Razón Social: '. ucwords(strtolower($rowC['razonSocial']))), 0, 0);
$pdf->Ln(2);
$pdf->setX(2);
$pdf->Cell(0, 3, utf8_decode('Fecha emisión: ' . $fecha->format('d/m/Y')), 0, 0);
$pdf->Ln();
$pdf->setX(2);
$pdf->Cell(0, 3, utf8_decode('Moneda: Soles'), 0, 0);
$pdf->Ln();
$pdf->setX(2);
$pdf->Cell(0, 3, utf8_decode('Pago: '  . ($rowC['esContado'] == '1' ? 'Al contado' : 'A crédito')), 0, 0);
$pdf->Ln();
$pdf->Ln();

$pdf->setX(2);
$pdf->SetFont('Arial', 'B', 9);
if (!$esServicio)
	$pdf->Cell(5, $textypos, 'Cant.     Producto                 SubTotal');
else
	$pdf->Cell(5, $textypos, 'Servicio                                          SubTotal');

$pdf->SetFont('Arial', '', 8);

$i = 1;
$rowProductos = array();

$lineaDetalle = '';
$sqlDetalle = "SELECT fd.*, u.undCorto FROM `fact_detalle` fd inner join unidades u on u.undSunat = codUnidadMedida WHERE idCabecera = {$idCabecera};";
$resultadoDetalle = $cadena->query($sqlDetalle);
$pdf->Ln();
while ($rowD = $resultadoDetalle->fetch_assoc()) {

	$unidad = 'NIU';

	$valorFin = str_replace(',', '', number_format($rowD['valorUnitario'], 2));
	$igvSubFin = str_replace(',', '', number_format($rowD['igvUnitario'], 2));
	$valorSubFin = str_replace(',', '', number_format($rowD['valorItem'], 2));
	$precProducto = number_format($rowD['valorUnitario'] + $rowD['igvUnitario'], $decimalesSuper);

	$queSerie = $rowD['serie'] == '' ? '' : "(SN: {$rowD['serie']}) ";

	
	$pdf->setX(2);

	if ($rowD['codUnidadMedida'] == 'ZZ') {
		$pdf->Cell(0, 4, utf8_decode(ucwords(strtolower($rowD['descripcionItem'] . $queSerie))), 0, 1, '');
		$pdf->Cell(0, 4, 'S/ ' . number_format(floatval($precProducto), 2), 0, 1, 'R');
	} else {
		$cantidadProd = $rowD['cantidadItem'];
		$pdf->Cell(0, 4, utf8_decode("{$cantidadProd} [UND] " . ucwords(strtolower($rowD['descripcionItem'] . $queSerie))), 0, 1, '');
		$pdf->setX(2);
		$pdf->Cell(50, 4, "S/ " . $precProducto, 0, 0, '');
		$pdf->Cell(0, 4, 'S/ ' . number_format(floatval($precProducto) * floatval($cantidadProd), 2), 0, 1, '');
	}
	$i++;
}
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 8);
$x = $pdf->GetX() + 25;
$y = $pdf->GetY() - 2;
$pdf->Line($x, $y, $x + 30, $y);
$pdf->Cell(0, $textypos, 'Sub total: S/ ' . number_format($rowC['costoFinal'], 2), 0, 0, 'R');
$pdf->Ln();
$pdf->Cell(0, $textypos, 'IGV: S/ ' . number_format($rowC['IGVFinal'], 2), 0, 0, 'R');
$pdf->Ln();
$pdf->Cell(0, $textypos, 'Total: S/ ' . number_format($rowC['totalFinal'], 2), 0, 0, 'R');
$pdf->Ln();
$pdf->setX(2);

$pdf->SetFont('Arial', 'B', 9);
$c = 1;

if ($respCreditos->num_rows > 0) $pdf->Cell(0, $textypos, utf8_decode('Créditos: '), 0, 0, 'B');
$pdf->Ln();
$pdf->SetFont('Arial', '', 8);

while ($rowCreditos = $respCreditos->fetch_assoc()) {
	$pdf->Cell(0, $textypos, utf8_decode("{$c}° {$rowCreditos['fecha']}. Monto: S/ " . number_format($rowCreditos['monto'], 2)), 0, 0);
	$pdf->Ln();
	$c++;
}
$pdf->setX(2);
$pdf->Cell(0, $textypos, 'Son: ' . $letras);
$pdf->Ln();
$pdf->setX(2);
if ($rowC['observaciones']) {
	$pdf->Cell(73, 3, 'Obs.: ' . utf8_decode($rowC['observaciones']));
	$pdf->Ln();
}
$posY = $pdf->GetY();
$qrInfo = @getimagesize('qrtemp.png');
if ($qrInfo) {
	// Mismo escalado que -170 dpi, pero calculado para poder centrar el QR
	$qrAncho = $qrInfo[0] * 25.4 / 170;
	$qrAlto  = $qrInfo[1] * 25.4 / 170;
	$qrX = ($pdf->GetPageWidth() - $qrAncho) / 2;
	$pdf->Image('qrtemp.png', $qrX, $posY, $qrAncho, $qrAlto);
	$pdf->SetY($posY + $qrAlto);
}
$pdf->Ln();
$pdf->setX(2);
$pdf->SetFont('Arial', '', 7);
$pdf->MultiCell(0, 3, utf8_decode('Visble en Sunat a partir de 24-48 horas de la emisión mediante Resolución de Superintendencia N° 0150-2021/SUNAT.'), 0, 'C');

$pdf->output(utf8_decode('Comprobante Electrónico ') . $serie . '-' . $correlativo, 'I');
