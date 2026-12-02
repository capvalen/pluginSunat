<?php
//Rellenar por cada Cliente:
$dirBaseSunat = 'E:\SFS_v2.1\sunat_archivos\sfs';
$dirLinux = '/home/wfvrkfap/apps/excelentemente/eltambo';
$directorio = $dirBaseSunat. '\DATA/';
$dirRespuestas = $dirBaseSunat. '\RPTA/';
$rucEmisor ='10425580481';
$nombreEmisor = "De: BARJA SAMANIEGO PAOLA DENISSE";
$direccionEmisor = "Av. Industrial S/N  (Esquina Av. Industrial y Av. España) San Martin de Pangoa - Satipo - Junín";
$celularEmisor = "985 946 052";
$nombrePrint = 'HP1102W'; //TM-T20II
$casaHost = "pluginSunat";
$webHost = "http://localhost/pluginSunat/";

$generarArchivo = false;
$esServicio = true;

$separador ='|';

//De la cabecera:
$tipoOperacion = '0101';
$fechaVencimiento = '-';
$domicilioFiscal = '0000'; ; //cambiar a 1 si es sucursal
$descuento = '0.00';
$sumaCargos ='0.00';
$anticipos ='0.00';
$versionUbl ='2.1';
$customizacion ='2.0';


//Del detalle:
$codSunat = '-';
$tipoTributo='1000';
$nombreTributo = 'IGV';
$tributoExtranjero = 'VAT';
$afectacion = '10';
$porcentajeIGV = $_COOKIE['igvGlobal'] ?? 10.5; //IGV: 10.5 en restaurantes, otros 18
$porcentajeIGV1 = 1+($porcentajeIGV)/100;
$tributoISC = '-';
$codigoISC = '0.00';
$montoISC = '0.00';
$baseISC = '';
$nombreISC = '';
$codeISC = '';
$tipoISC = '';
$porcentajeISC = '15.00';
$tributo99 = '-';
$tributoOtro = '0.00';
$tributoOtroItem = '0.00';
$baseOtroItem = '';
$codigoOtroItem = '';
$porcentajeOtroItem = '15.00';
$invoce = '11.80';
$ventaInvoce = '11.80';
$valorVentaInvoce='10.00';
$gratuito ='0.00';

$decimalesSuper = $_COOKIE['decimalesSuper'] ?? 2; //cambiar a 2 a facturador simple

//Actualización de créditos
$monedaC = "PEN";
$token = "[RELLENAR_TOKEN]";
$api_dni="[RELLENAR_TOKEN]";

// Escribe un TXT para SUNAT. Devuelve true si se escribió; si la carpeta o el
// archivo no se pueden abrir, lo registra en el log y NO interrumpe la venta.
if (!function_exists('escribirArchivoSunat')) {
	function escribirArchivoSunat($ruta, $contenido) {
		$fh = @fopen($ruta, 'w');
		if ($fh === false) {
			error_log("Facturador: no se pudo escribir el archivo {$ruta} (revisar que la carpeta exista y tenga permisos)");
			return false;
		}
		fwrite($fh, $contenido);
		fclose($fh);
		return true;
	}
}
?>