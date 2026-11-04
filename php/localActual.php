<?php
/**
 * Devuelve el nombre del local correspondiente al idLocal indicado.
 *
 * Los locales se leen del arreglo JSON almacenado en la tabla `configuracion`
 * con la variable `locales-json` (ver configuraciones.php).
 *
 * Si no se indica $idLocal, se usa la cookie `ckIdLocal` (local del usuario
 * logueado) y, si no existe, se asume 1 (local principal).
 *
 * @param  mysqli   $cadena   Conexión mysqli.
 * @param  int|null $idLocal  idLocal a buscar (opcional).
 * @return string             Nombre del local o cadena vacía si no se encuentra.
 */
if (!function_exists('obtenerNombreLocal')) {
	function obtenerNombreLocal($cadena, $idLocal = null) {
		if ($idLocal === null) {
			$idLocal = (isset($_COOKIE['ckIdLocal']) && $_COOKIE['ckIdLocal'] > 0) ? intval($_COOKIE['ckIdLocal']) : 1;
		}

		$res = $cadena->query("SELECT `confValor` FROM `configuracion` WHERE `confVariable` = 'locales-json' LIMIT 1");
		if ($res && $row = $res->fetch_assoc()) {
			$locales = json_decode($row['confValor'], true);
			if (is_array($locales)) {
				foreach ($locales as $loc) {
					if (!is_array($loc) || !isset($loc['idLocal'])) continue;
					if (intval($loc['idLocal']) === intval($idLocal)) {
						if (isset($loc['nombre']) && trim($loc['nombre']) !== '') {
							return trim($loc['nombre']);
						}
						if (isset($loc['codigo']) && trim($loc['codigo']) !== '') {
							return trim($loc['codigo']);
						}
						return '';
					}
				}
			}
		}
		return '';
	}
}

/**
 * Devuelve los datos (arreglo) del local correspondiente al idLocal indicado.
 *
 * @param  mysqli $cadena   Conexión mysqli.
 * @param  int    $idLocal  idLocal a buscar.
 * @return array            Datos del local o arreglo vacío si no se encuentra.
 */
if (!function_exists('obtenerLocalPorId')) {
	function obtenerLocalPorId($cadena, $idLocal) {
		if (!$idLocal) return [];

		$res = $cadena->query("SELECT `confValor` FROM `configuracion` WHERE `confVariable` = 'locales-json' LIMIT 1");
		if ($res && $row = $res->fetch_assoc()) {
			$locales = json_decode($row['confValor'], true);
			if (is_array($locales)) {
				foreach ($locales as $loc) {
					if (is_array($loc) && isset($loc['idLocal']) && intval($loc['idLocal']) === intval($idLocal)) {
						return $loc;
					}
				}
			}
		}
		return [];
	}
}

/**
 * Devuelve la dirección del local correspondiente al idLocal indicado.
 *
 * Pensada para no impactar el rendimiento: quien la use debe invocarla solo
 * cuando el idLocal sea distinto de 1 (la mayoría de comprobantes van al
 * local principal, cuya dirección ya viene en los datos de la empresa).
 *
 * @param  mysqli $cadena   Conexión mysqli.
 * @param  int    $idLocal  idLocal a buscar.
 * @return string           Dirección del local o cadena vacía si no se encuentra.
 */
if (!function_exists('obtenerDireccionLocal')) {
	function obtenerDireccionLocal($cadena, $idLocal) {
		$loc = obtenerLocalPorId($cadena, $idLocal);
		return (isset($loc['direccion'])) ? trim($loc['direccion']) : '';
	}
}
