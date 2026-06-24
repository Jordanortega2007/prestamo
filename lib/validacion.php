<?php
/**
 * CAJA NEGRA - Black Box Validation Engine
 * Valida entradas del usuario sin conocer la implementación interna
 */

class Validador {
    private $errores = [];
    private $datos = [];
    private $nombreCampo = '';

    public function __construct($datos = []) {
        $this->datos = is_array($datos) ? $datos : [];
    }

    public function campo($nombre, $etiqueta = '') {
        $this->nombreCampo = $nombre;
        if (!$etiqueta) $etiqueta = $nombre;
        $this->datos[$nombre] = trim($this->datos[$nombre] ?? '');
        return $this;
    }

    public function requerido($msg = '') {
        if (empty($this->datos[$this->nombreCampo])) {
            $this->errores[] = $msg ?: "El campo " . $this->nombreCampo . " es obligatorio.";
        }
        return $this;
    }

    public function email($msg = '') {
        if (!empty($this->datos[$this->nombreCampo]) && !filter_var($this->datos[$this->nombreCampo], FILTER_VALIDATE_EMAIL)) {
            $this->errores[] = $msg ?: "El formato del correo no es válido.";
        }
        return $this;
    }

    public function numerico($msg = '') {
        if (!empty($this->datos[$this->nombreCampo]) && !preg_match('/^[0-9]+$/', $this->datos[$this->nombreCampo])) {
            $this->errores[] = $msg ?: "El campo " . $this->nombreCampo . " debe ser numérico.";
        }
        return $this;
    }

    public function min($min, $msg = '') {
        $val = $this->datos[$this->nombreCampo];
        if (!empty($val) && floatval($val) < $min) {
            $this->errores[] = $msg ?: "El valor mínimo es $min.";
        }
        return $this;
    }

    public function max($max, $msg = '') {
        $val = $this->datos[$this->nombreCampo];
        if (!empty($val) && floatval($val) > $max) {
            $this->errores[] = $msg ?: "El valor máximo es $max.";
        }
        return $this;
    }

    public function entre($min, $max, $msg = '') {
        $val = floatval($this->datos[$this->nombreCampo] ?? 0);
        if (!empty($this->datos[$this->nombreCampo]) && ($val < $min || $val > $max)) {
            $this->errores[] = $msg ?: "El valor debe estar entre $min y $max.";
        }
        return $this;
    }

    public function longitudMin($min, $msg = '') {
        if (strlen($this->datos[$this->nombreCampo] ?? '') < $min) {
            $this->errores[] = $msg ?: "Debe tener al menos $min caracteres.";
        }
        return $this;
    }

    public function regex($patron, $msg = '') {
        if (!empty($this->datos[$this->nombreCampo]) && !preg_match($patron, $this->datos[$this->nombreCampo])) {
            $this->errores[] = $msg ?: "El formato no es válido.";
        }
        return $this;
    }

    public function fechaValida($msg = '') {
        $f = $this->datos[$this->nombreCampo] ?? '';
        if (!empty($f)) {
            $d = DateTime::createFromFormat('Y-m-d', $f);
            if (!$d || $d->format('Y-m-d') !== $f) {
                $this->errores[] = $msg ?: "La fecha no es válida.";
            }
        }
        return $this;
    }

    public function mayorEdad($msg = '') {
        $f = $this->datos[$this->nombreCampo] ?? '';
        if (!empty($f)) {
            $d = DateTime::createFromFormat('Y-m-d', $f);
            if ($d) {
                $edad = (new DateTime())->diff($d)->y;
                if ($edad < 18) {
                    $this->errores[] = $msg ?: "Debes ser mayor de 18 años.";
                }
            }
        }
        return $this;
    }

    public function unico($tabla, $columna, $excluirId = null, $msg = '') {
        global $mysqli;
        $val = $this->datos[$this->nombreCampo];
        $sql = "SELECT id FROM $tabla WHERE $columna=?";
        $params = [$val];
        $types = 's';
        if ($excluirId) {
            $sql .= " AND id!=?";
            $params[] = $excluirId;
            $types .= 'i';
        }
        $existe = db_fetchOne($sql, $params, $types);
        if ($existe) {
            $this->errores[] = $msg ?: "El valor ya está registrado en el sistema.";
        }
        return $this;
    }

    public function confirmar($campoConfirmar, $msg = '') {
        if (($this->datos[$this->nombreCampo] ?? '') !== ($this->datos[$campoConfirmar] ?? '')) {
            $this->errores[] = $msg ?: "Los valores no coinciden.";
        }
        return $this;
    }

    public function telefono($msg = '') {
        if (!empty($this->datos[$this->nombreCampo]) && !preg_match('/^[0-9+\-\s()]{7,15}$/', $this->datos[$this->nombreCampo])) {
            $this->errores[] = $msg ?: "El teléfono no tiene un formato válido (7-15 dígitos).";
        }
        return $this;
    }

    public function documento($msg = '') {
        if (!empty($this->datos[$this->nombreCampo]) && !preg_match('/^[0-9]{5,15}$/', $this->datos[$this->nombreCampo])) {
            $this->errores[] = $msg ?: "El documento debe contener solo números (5-15 dígitos).";
        }
        return $this;
    }

    public function personalizado($fn, $msg = '') {
        if (!$fn($this->datos[$this->nombreCampo] ?? '')) {
            $this->errores[] = $msg ?: "Validación personalizada falló.";
        }
        return $this;
    }

    public function valido() {
        return empty($this->errores);
    }

    public function errores() {
        return $this->errores;
    }

    public function primerError() {
        return $this->errores[0] ?? '';
    }

    public function limpiar() {
        $this->errores = [];
        return $this;
    }
}

/**
 * Analizador de valores límite (Boundary Value Analysis)
 */
class AnalizadorLimites {
    public static function analizar($min, $max, $unidad = '') {
        $casos = [];
        $casos[] = ['valor' => $min - 1, 'etiqueta' => "Debajo del mínimo", 'esperado' => 'invalido'];
        $casos[] = ['valor' => $min, 'etiqueta' => "Mínimo exacto", 'esperado' => 'valido'];
        $casos[] = ['valor' => $min + 1, 'etiqueta' => "Encima del mínimo", 'esperado' => 'valido'];
        if ($max - $min > 2) {
            $medio = floor(($min + $max) / 2);
            $casos[] = ['valor' => $medio, 'etiqueta' => "Valor medio", 'esperado' => 'valido'];
        }
        $casos[] = ['valor' => $max - 1, 'etiqueta' => "Debajo del máximo", 'esperado' => 'valido'];
        $casos[] = ['valor' => $max, 'etiqueta' => "Máximo exacto", 'esperado' => 'valido'];
        $casos[] = ['valor' => $max + 1, 'etiqueta' => "Encima del máximo", 'esperado' => 'invalido'];
        return $casos;
    }

    public static function analizarEdad($edadMin = 18, $edadMax = 70) {
        $hoy = new DateTime();
        $casos = [];
        $casos[] = ['etiqueta' => "17 años (inválido)", 'fecha' => (clone $hoy)->modify("-17 years")->format('Y-m-d'), 'esperado' => 'invalido'];
        $casos[] = ['etiqueta' => "18 años (frontera)", 'fecha' => (clone $hoy)->modify("-18 years")->format('Y-m-d'), 'esperado' => 'valido'];
        $casos[] = ['etiqueta' => "19 años (válido)", 'fecha' => (clone $hoy)->modify("-19 years")->format('Y-m-d'), 'esperado' => 'valido'];
        $casos[] = ['etiqueta' => "69 años (válido)", 'fecha' => (clone $hoy)->modify("-69 years")->format('Y-m-d'), 'esperado' => 'valido'];
        $casos[] = ['etiqueta' => "70 años (frontera)", 'fecha' => (clone $hoy)->modify("-70 years")->format('Y-m-d'), 'esperado' => 'valido'];
        $casos[] = ['etiqueta' => "71 años (inválido)", 'fecha' => (clone $hoy)->modify("-71 years")->format('Y-m-d'), 'esperado' => 'invalido'];
        return $casos;
    }

    public static function analizarMonto() {
        return self::analizar(500000, 50000000, 'COP');
    }

    public static function analizarPlazo() {
        return self::analizar(6, 72, 'meses');
    }
}

/**
 * Particiones de equivalencia
 */
class ParticionEquivalencia {
    public static function particionar($min, $max, $invalidoInferior, $invalidoSuperior) {
        return [
            'invalido_inferior' => ['rango' => "Menor a $min", 'ejemplo' => $invalidoInferior, 'esperado' => 'rechazado'],
            'valido' => ['rango' => "Entre $min y $max", 'ejemplo' => floor(($min+$max)/2), 'esperado' => 'aceptado'],
            'invalido_superior' => ['rango' => "Mayor a $max", 'ejemplo' => $invalidoSuperior, 'esperado' => 'rechazado'],
        ];
    }

    public static function monto() {
        return self::particionar(500000, 50000000, 100000, 60000000);
    }

    public static function plazo() {
        return self::particionar(6, 72, 3, 84);
    }

    public static function edad() {
        return [
            'invalido_menor' => ['rango' => "Menor de 18", 'ejemplo' => 14, 'esperado' => 'rechazado'],
            'valido' => ['rango' => "Entre 18 y 70", 'ejemplo' => 35, 'esperado' => 'aceptado'],
            'invalido_mayor' => ['rango' => "Mayor de 70", 'ejemplo' => 75, 'esperado' => 'rechazado'],
        ];
    }

    public static function capacidadEndeudamiento() {
        return [
            'valido' => ['rango' => "Cuota ≤ 40% ingresos", 'ejemplo' => '30%', 'esperado' => 'aceptado'],
            'invalido' => ['rango' => "Cuota > 40% ingresos", 'ejemplo' => '50%', 'esperado' => 'rechazado'],
        ];
    }
}
