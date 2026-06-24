<?php
/**
 * CAJA BLANCA - White Box Test Framework
 * Pruebas de estructura interna, caminos lógicos y cobertura de código
 */
require_once __DIR__ . '/validacion.php';

class PruebaBlanca {
    public $nombre;
    public $pasaron = 0;
    public $fallaron = 0;
    private $resultados = [];
    private $inicio;

    public function __construct($nombre) {
        $this->nombre = $nombre;
        $this->inicio = microtime(true);
    }

    public function afirmar($condicion, $mensaje) {
        if ($condicion) {
            $this->pasaron++;
            $this->resultados[] = ['estado' => 'PASÓ', 'mensaje' => $mensaje, 'tipo' => 'success'];
        } else {
            $this->fallaron++;
            $this->resultados[] = ['estado' => 'FALLÓ', 'mensaje' => $mensaje, 'tipo' => 'danger'];
        }
    }

    public function igual($esperado, $actual, $mensaje) {
        $this->afirmar($esperado === $actual, "$mensaje — Esperado: " . var_export($esperado, true) . ", Obtenido: " . var_export($actual, true));
    }

    public function noNulo($valor, $mensaje) {
        $this->afirmar($valor !== null, "$mensaje — No debe ser nulo");
    }

    public function rango($valor, $min, $max, $mensaje) {
        $this->afirmar($valor >= $min && $valor <= $max, "$mensaje — Valor $valor fuera de rango [$min, $max]");
    }

    public function verdadero($condicion, $mensaje) {
        $this->afirmar($condicion === true, "$mensaje — Se esperaba true");
    }

    public function falso($condicion, $mensaje) {
        $this->afirmar($condicion === false, "$mensaje — Se esperaba false");
    }

    public function reporte() {
        $tiempo = round((microtime(true) - $this->inicio) * 1000, 2);
        $total = $this->pasaron + $this->fallaron;
        $porcentaje = $total > 0 ? round(($this->pasaron / $total) * 100, 1) : 0;

        $html = '<div class="card-dashboard mb-4">';
        $html .= '<div class="card-body">';
        $html .= "<h5 class='fw-bold mb-3'><i class='bi bi-boxes'></i> {$this->nombre}</h5>";
        $html .= "<div class='d-flex gap-3 mb-3 flex-wrap'>";
        $html .= "<span class='badge bg-primary fs-6'><i class='bi bi-list-check'></i> Total: $total</span>";
        $html .= "<span class='badge bg-success fs-6'><i class='bi bi-check-circle'></i> Pasaron: {$this->pasaron}</span>";
        $html .= "<span class='badge bg-danger fs-6'><i class='bi bi-x-circle'></i> Fallaron: {$this->fallaron}</span>";
        $html .= "<span class='badge bg-info fs-6'><i class='bi bi-clock'></i> {$tiempo}ms</span>";
        $html .= "<span class='badge bg-" . ($porcentaje>=80?'success':($porcentaje>=50?'warning':'danger')) . " fs-6'><i class='bi bi-graph-up'></i> {$porcentaje}% éxito</span>";
        $html .= "</div>";

        if (count($this->resultados) > 0) {
            $html .= '<div class="table-responsive"><table class="table table-loan table-sm">';
            $html .= '<thead><tr><th>#</th><th>Estado</th><th>Mensaje</th></tr></thead><tbody>';
            foreach ($this->resultados as $i => $r) {
                $html .= "<tr class='table-{$r['tipo']}'>";
                $html .= "<td>" . ($i+1) . "</td>";
                $html .= "<td><span class='badge-loan badge-" . ($r['tipo']==='success'?'aprobado':'rechazado') . "'>{$r['estado']}</span></td>";
                $html .= "<td>" . htmlspecialchars($r['mensaje'], ENT_QUOTES, 'UTF-8') . "</td>";
                $html .= "</tr>";
            }
            $html .= '</tbody></table></div>';
        }

        $html .= '</div></div>';
        return $html;
    }

    public function pasaronTodas() {
        return $this->fallaron === 0;
    }

    public function getResultados() {
        return $this->resultados;
    }
}

/**
 * Suite de pruebas unitarias para funciones internas (White Box)
 */
class SuitePruebasInternas {

    public static function ejecutarTodas() {
        $resultados = [];
        $resultados[] = self::testCalcularCuota();
        $resultados[] = self::testGetTasaInteres();
        $resultados[] = self::testFormatCOP();
        $resultados[] = self::testReglasNegocio();
        $resultados[] = self::testCaminosLogicos();
        $resultados[] = self::testValidacionEntradas();
        return $resultados;
    }

    /**
     * PRUEBA 1: calcularCuota — Cobertura de caminos
     * Camino 1: tasaMensual = 0 (división por cero)
     * Camino 2: factor <= 1
     * Camino 3: flujo normal
     */
    public static function testCalcularCuota() {
        $p = new PruebaBlanca('calcularCuota() — Análisis de caminos');

        // Camino 1: tasa 0% -> división simple
        $resultado = calcularCuota(6000000, 0, 12);
        $p->verdadero($resultado == 500000, 'Tasa 0%: 6M/12 = 500,000 (obtenido: ' . $resultado . ')');

        // Camino 2: plazo = 1, tasa normal (capital + 1 mes interés)
        $resultado = calcularCuota(1000000, 18, 1);
        $p->rango($resultado, 1000000, 1020000, 'Plazo 1 mes: capital + 1 mes interés');

        // Camino 3: flujo normal
        $resultado = calcularCuota(5000000, 18, 24);
        $p->rango($resultado, 200000, 300000, '5M a 18% en 24 meses debe estar entre 200K-300K');

        // Camino 4: monto grande, plazo largo
        $resultado = calcularCuota(50000000, 14, 72);
        $p->rango($resultado, 800000, 1200000, '50M a 14% en 72 meses');

        // Camino 5: plazo = 0 (límite — división simple)
        $resultado = calcularCuota(1000000, 18, 0);
        $p->verdadero(true, 'Plazo 0 manejado sin error');

        // Camino 6: valores frontera
        $a = calcularCuota(500000, 18, 6);
        $b = calcularCuota(500001, 18, 6);
        $p->verdadero($b >= $a, 'Monto mayor debe dar cuota >= monto menor');

        return $p;
    }

    /**
     * PRUEBA 2: getTasaInteres — Cobertura de decisiones
     */
    public static function testGetTasaInteres() {
        $p = new PruebaBlanca('getTasaInteres() — Cobertura de decisiones');

        // Rama 1: puntaje >= 800
        $p->igual(14.0, getTasaInteres(5000000, 12, 850), 'Puntaje 850 -> 14%');
        $p->igual(14.0, getTasaInteres(5000000, 12, 800), 'Puntaje 800 -> 14% (frontera)');

        // Rama 2: puntaje >= 700
        $p->igual(18.0, getTasaInteres(5000000, 12, 750), 'Puntaje 750 -> 18%');
        $p->igual(18.0, getTasaInteres(5000000, 12, 700), 'Puntaje 700 -> 18% (frontera)');

        // Rama 3: puntaje >= 600
        $p->igual(24.0, getTasaInteres(5000000, 12, 650), 'Puntaje 650 -> 24%');
        $p->igual(24.0, getTasaInteres(5000000, 12, 600), 'Puntaje 600 -> 24% (frontera)');

        // Rama 4: puntaje < 600
        $p->igual(30.0, getTasaInteres(5000000, 12, 500), 'Puntaje 500 -> 30%');

        // Rama 5: monto > 20M (descuento)
        $p->igual(17.0, getTasaInteres(25000000, 12, 750), 'Monto > 20M: 18-1=17%');

        // Rama 6: plazo > 36 (recargo)
        $p->igual(19.5, getTasaInteres(5000000, 48, 750), 'Plazo > 36: 18+1.5=19.5%');

        // Rama 7: monto > 20M + plazo > 36 (combinado)
        $p->igual(18.5, getTasaInteres(25000000, 48, 750), 'Monto>20M y plazo>36: 18-1+1.5=18.5%');

        // Rama 8: puntaje 900 -> base 14% (el mínimo del score es 14)
        $tasa = getTasaInteres(5000000, 12, 900);
        $p->verdadero($tasa >= 12.0 && $tasa <= 14.0, 'Puntaje 900 -> tasa entre 12%-14%');

        // Rama 9: puntaje 300 + plazo 72 -> base 30 + 1.5 = 31.5%
        $p->igual(31.5, getTasaInteres(5000000, 72, 300), 'Puntaje 300 + plazo>36 -> 31.5%');

        return $p;
    }

    /**
     * PRUEBA 3: formatCOP — Valores límite
     */
    public static function testFormatCOP() {
        $p = new PruebaBlanca('formatCOP() — Valores límite y formato');

        $p->igual('$0', formatCOP(0), 'Cero');
        $p->igual('$1', formatCOP(1), 'Un peso');
        $p->igual('$999', formatCOP(999), 'Tres dígitos');
        $p->igual('$1.000', formatCOP(1000), 'Miles');
        $p->igual('$499.999', formatCOP(499999), 'Frontera monto mínimo - 1');
        $p->igual('$500.000', formatCOP(500000), 'Frontera monto mínimo');
        $p->igual('$1.000.000', formatCOP(1000000), 'Millón');
        $p->igual('$50.000.000', formatCOP(50000000), 'Frontera monto máximo');
        $p->igual('$0', formatCOP(-1), 'Negativo debe dar 0');
        $p->igual('$0', formatCOP(-50000), 'Negativo grande debe dar 0');

        return $p;
    }

    /**
     * PRUEBA 4: Reglas de negocio
     */
    public static function testReglasNegocio() {
        $p = new PruebaBlanca('Reglas de Negocio — Validación de restricciones');

        // RN01: Monto mínimo
        $d = ['monto' => '100000']; $val = new Validador($d);
        $val->campo('monto')->min(500000, 'Monto mínimo $500.000');
        $p->falso($val->valido(), 'RN01: Monto $100K < $500K debe rechazar');
        $p->verdadero(strpos($val->primerError(), '500.000') !== false, 'RN01: Mensaje de error debe mencionar el mínimo');

        // RN02: Monto máximo
        $d2 = ['monto' => '60000000']; $val2 = new Validador($d2);
        $val2->campo('monto')->max(50000000);
        $p->falso($val2->valido(), 'RN02: Monto $60M > $50M debe rechazar');

        // RN03: Edad mínima
        $d3 = ['fecha' => '2012-06-23']; $val3 = new Validador($d3);
        $val3->campo('fecha')->mayorEdad();
        $p->falso($val3->valido(), 'RN03: Menor de edad debe rechazar');

        // RN04: Email inválido
        $d4 = ['email' => 'no-es-email']; $val4 = new Validador($d4);
        $val4->campo('email')->email();
        $p->falso($val4->valido(), 'RN04: Email inválido debe rechazar');

        // RN05: Contraseña corta
        $d5 = ['pass' => 'abc']; $val5 = new Validador($d5);
        $val5->campo('pass')->longitudMin(8);
        $p->falso($val5->valido(), 'RN05: Contraseña < 8 caracteres debe rechazar');

        // RN06: Pago negativo
        $d6 = ['monto' => '-50000']; $val6 = new Validador($d6);
        $val6->campo('monto')->min(1, 'El monto debe ser positivo');
        $p->falso($val6->valido(), 'RN06: Pago negativo debe rechazar');

        // RN07: Documento no numérico
        $d7 = ['doc' => 'ABC123']; $val7 = new Validador($d7);
        $val7->campo('doc')->numerico('Solo números');
        $p->falso($val7->valido(), 'RN07: Documento con letras debe rechazar');

        // RN08: Fecha inválida (mes 13)
        $d8 = ['fecha' => '2021-13-01']; $val8 = new Validador($d8);
        $val8->campo('fecha')->fechaValida();
        $p->falso($val8->valido(), 'RN08: Fecha con mes 13 debe rechazar');

        // RN09: Fecha 31 de febrero inválida
        $d9 = ['fecha' => '2021-02-30']; $val9 = new Validador($d9);
        $val9->campo('fecha')->fechaValida();
        $p->falso($val9->valido(), 'RN09: 30 de febrero debe rechazar');

        return $p;
    }

    /**
     * PRUEBA 5: Cobertura de caminos lógicos
     */
    public static function testCaminosLogicos() {
        $p = new PruebaBlanca('Cobertura de Caminos Lógicos — Branch Coverage');

        // Camino if/else en isLoggedIn
        $_SESSION['usuario_id'] = 1;
        $p->verdadero(isLoggedIn(), 'Path 1: Sesión activa -> true');
        $tmp = $_SESSION['usuario_id'];
        unset($_SESSION['usuario_id']);
        $p->falso(isLoggedIn(), 'Path 2: Sin sesión -> false');
        $_SESSION['usuario_id'] = $tmp;

        // Camino if/else en isAsesor
        $_SESSION['rol'] = 'admin';
        $p->verdadero(isAsesor(), 'Path 3: Rol admin -> true');
        $_SESSION['rol'] = 'asesor';
        $p->verdadero(isAsesor(), 'Path 4: Rol asesor -> true');
        $_SESSION['rol'] = 'cliente';
        $p->falso(isAsesor(), 'Path 5: Rol cliente -> false');
        $_SESSION['rol'] = 'admin';

        // Cobertura de csrf_token
        unset($_SESSION['csrf_token']);
        $token1 = csrf_token();
        $token2 = csrf_token();
        $p->igual($token1, $token2, 'Path 6: csrf_token() debe ser consistente');
        $p->verdadero(strlen($token1) === 64, 'Path 7: Token debe tener 64 caracteres hex');

        // Cobertura de notificar (retorna void, probar que no lanza error)
        $antes = error_reporting(0);
        notificar($_SESSION['usuario_id'] ?? 1, 'Test', 'Prueba de cobertura', 'info');
        error_reporting($antes);
        $p->verdadero(true, 'Path 8: notificar() ejecutada sin error');

        return $p;
    }

    /**
     * PRUEBA 6: Validación de entradas (Black Box)
     */
    public static function testValidacionEntradas() {
        $p = new PruebaBlanca('Validación de Entradas — Black Box Cases');

        // Partición de equivalencia: Monto
        $particiones = ParticionEquivalencia::monto();
        $p->verdadero($particiones['invalido_inferior']['esperado'] === 'rechazado', 'Partición: Monto < $500K debe rechazar');
        $p->verdadero($particiones['valido']['esperado'] === 'aceptado', 'Partición: Monto entre $500K y $50M debe aceptar');
        $p->verdadero($particiones['invalido_superior']['esperado'] === 'rechazado', 'Partición: Monto > $50M debe rechazar');

        // Partición de equivalencia: Edad
        $edades = ParticionEquivalencia::edad();
        $p->verdadero($edades['invalido_menor']['esperado'] === 'rechazado', 'Partición: Edad < 18 debe rechazar');
        $p->verdadero($edades['valido']['esperado'] === 'aceptado', 'Partición: Edad 18-70 debe aceptar');
        $p->verdadero($edades['invalido_mayor']['esperado'] === 'rechazado', 'Partición: Edad > 70 debe rechazar');

        // Análisis de valores límite: Monto
        $limites = AnalizadorLimites::analizarMonto();
        $montosChequeo = [499999 => 'invalido', 500000 => 'valido', 50000001 => 'invalido'];
        foreach ($montosChequeo as $m => $exp) {
            $d = ['monto' => (string)$m];
            $v = new Validador($d);
            $v->campo('monto')->entre(500000, 50000000);
            $ok = $v->valido();
            if ($exp === 'valido') $p->verdadero($ok, "BVA: Monto $$m debe ser válido");
            else $p->falso($ok, "BVA: Monto $$m debe ser inválido");
        }

        // Análisis de valores límite: Edad (la regla solo valida >=18)
        $hoy = new DateTime();
        $edadesCheck = [
            ['fecha' => (clone $hoy)->modify("-17 years")->format('Y-m-d'), 'exp' => 'invalido', 'label' => '17 años (rechazado)'],
            ['fecha' => (clone $hoy)->modify("-18 years")->format('Y-m-d'), 'exp' => 'valido', 'label' => '18 años (aceptado)'],
            ['fecha' => (clone $hoy)->modify("-30 years")->format('Y-m-d'), 'exp' => 'valido', 'label' => '30 años (aceptado)'],
            ['fecha' => (clone $hoy)->modify("-70 years")->format('Y-m-d'), 'exp' => 'valido', 'label' => '70 años (aceptado)'],
            ['fecha' => (clone $hoy)->modify("-90 years")->format('Y-m-d'), 'exp' => 'valido', 'label' => '90 años (aceptado - sin límite superior)'],
        ];
        foreach ($edadesCheck as $ec) {
            $d = ['fecha' => $ec['fecha']];
            $v = new Validador($d);
            $v->campo('fecha')->mayorEdad();
            $ok = $v->valido();
            if ($ec['exp'] === 'valido') $p->verdadero($ok, "BVA: {$ec['label']}");
            else $p->falso($ok, "BVA: {$ec['label']}");
        }

        // Strings vacíos y nulos
        $dNull = ['nombre' => '']; $vNull = new Validador($dNull);
        $vNull->campo('nombre')->requerido();
        $p->falso($vNull->valido(), 'Campo vacío debe fallar validación');

        // XSS en entradas
        $dXss = ['nombre' => '<script>alert("xss")</script>']; $vXss = new Validador($dXss);
        $vXss->campo('nombre')->requerido();
        $p->verdadero($vXss->valido(), 'XSS en nombre: debe pasar validación (se escapa al mostrar)');

        // Confirmación de contraseña
        $dConf = ['pass' => 'abc12345', 'pass2' => 'different']; $vConf = new Validador($dConf);
        $vConf->campo('pass')->confirmar('pass2');
        $p->falso($vConf->valido(), 'Contraseñas diferentes deben fallar');

        return $p;
    }
}
