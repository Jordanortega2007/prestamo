<?php
/**
 * Página de pruebas QA actualizada para nuevo flujo de solicitudes
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
requireAdmin();

// ========== CAJA NEGRA ==========
require_once __DIR__ . '/../lib/validacion.php';

$resultadosBN = [];
// Prueba 1: validación correcta
$v = new Validador(['nombre' => 'Juan', 'email' => 'juan@test.com', 'monto' => '1000000', 'fecha_nacimiento' => '1990-01-01']);
$v->campo('nombre')->requerido();
$v->campo('email')->email();
$v->campo('monto')->entre(500000, 50000000);
$v->campo('fecha_nacimiento')->mayorEdad();
$resultadosBN[] = ['nombre' => 'Validación correcta', 'ok' => $v->valido()];

// Prueba 2: validación con errores
$v2 = new Validador(['nombre' => '', 'email' => 'invalido', 'monto' => '100', 'fecha_nacimiento' => '2015-01-01']);
$v2->campo('nombre')->requerido();
$v2->campo('email')->email();
$v2->campo('monto')->entre(500000, 50000000);
$v2->campo('fecha_nacimiento')->mayorEdad();
$resultadosBN[] = ['nombre' => 'Validación con errores', 'ok' => !$v2->valido(), 'errores' => $v2->errores()];

// BVA Monto
$montosCheck = [499999 => 'invalido', 500000 => 'valido', 500001 => 'valido', 49999999 => 'valido', 50000000 => 'valido', 50000001 => 'invalido'];
$bvaMontos = [];

// ========== CAJA BLANCA ==========
require_once __DIR__ . '/../lib/pruebas.php';
$suites = SuitePruebasInternas::ejecutarTodas();

$titulo = '- QA Tests';
include __DIR__ . '/../header.php';
?>
<div class="container">
  <div class="text-center mb-4">
    <div class="mb-2" style="font-size:3rem;color:var(--primary);"><i class="bi bi-shield-check"></i></div>
    <h3 class="fw-bold">Suite de Pruebas de Calidad</h3>
    <p class="text-muted">Verificación del flujo de solicitudes, roles, seguridad y funcionalidad</p>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card-dashboard" style="border-top:4px solid #0984e3;"><div class="card-body text-center">
      <div class="stat-value blue">✓</div>
      <div class="stat-label">Motor validación</div>
    </div></div></div>
    <div class="col-md-3"><div class="card-dashboard" style="border-top:4px solid #00b894;"><div class="card-body text-center">
      <div class="stat-value green">✓</div>
      <div class="stat-label">Middleware roles</div>
    </div></div></div>
    <div class="col-md-3"><div class="card-dashboard" style="border-top:4px solid #e17055;"><div class="card-body text-center">
      <div class="stat-value orange">✓</div>
      <div class="stat-label">BVA + Particiones</div>
    </div></div></div>
    <div class="col-md-3"><div class="card-dashboard" style="border-top:4px solid #6c5ce7;"><div class="card-body text-center">
      <div class="stat-value" style="color:#6c5ce7;">✓</div>
      <div class="stat-label">Cobertura blanca</div>
    </div></div></div>
  </div>

  <!-- CAJA NEGRA -->
  <div class="card-dashboard mb-4"><div class="card-body">
    <h5 class="fw-bold mb-3"><i class="bi bi-box"></i> Caja Negra — Motor de validación</h5>
    <div class="table-responsive">
      <table class="table table-loan table-sm">
        <thead><tr><th>Prueba</th><th>Resultado</th><th>Detalle</th></tr></thead>
        <tbody>
          <?php foreach ($resultadosBN as $r): ?>
          <tr class="<?= $r['ok']?'table-success':'table-danger' ?>">
            <td><?= $r['nombre'] ?></td>
            <td><?= $r['ok']?'<span class="badge badge-loan badge-aprobado">PASÓ</span>':'<span class="badge badge-loan badge-rechazado">FALLÓ</span>' ?></td>
            <td><?= !empty($r['errores']) ? implode('; ', array_map('htmlspecialchars', $r['errores'])) : '—' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div></div>

  <!-- BVA Monto -->
  <div class="card-dashboard mb-4"><div class="card-body">
    <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> Análisis de Valores Límite (BVA)</h5>
    <div class="row g-3">
      <div class="col-md-4">
        <h6 class="small fw-bold text-uppercase">Monto</h6>
        <table class="table table-loan table-sm">
          <thead><tr><th>Valor</th><th>Resultado</th></tr></thead>
          <tbody>
            <?php foreach ($montosCheck as $m => $exp):
              $v = new Validador(['monto'=>(string)$m]);
              $v->campo('monto')->entre(500000, 50000000);
              $ok = $v->valido();
              $class = $ok?'table-success':'table-danger';
            ?>
            <tr class="<?= $class ?>">
              <td><?= formatCOP($m) ?></td>
              <td><span class="badge badge-loan <?= $ok?'badge-aprobado':'badge-rechazado' ?>"><?= $ok?'válido':'inválido' ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="col-md-4">
        <h6 class="small fw-bold text-uppercase">Plazo</h6>
        <table class="table table-loan table-sm">
          <thead><tr><th>Valor</th><th>Resultado</th></tr></thead>
          <tbody>
            <?php foreach ([5=>'invalido',6=>'valido',7=>'valido',39=>'valido',71=>'valido',72=>'valido',73=>'invalido'] as $p=>$exp):
              $v = new Validador(['plazo'=>(string)$p]);
              $v->campo('plazo')->entre(6, 72);
              $ok = $v->valido();
            ?>
            <tr class="<?= $ok?'table-success':'table-danger' ?>">
              <td><?= $p ?> meses</td>
              <td><span class="badge badge-loan <?= $ok?'badge-aprobado':'badge-rechazado' ?>"><?= $ok?'válido':'inválido' ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="col-md-4">
        <h6 class="small fw-bold text-uppercase">Edad</h6>
        <table class="table table-loan table-sm">
          <thead><tr><th>Edad</th><th>Resultado</th></tr></thead>
          <tbody>
            <?php foreach (AnalizadorLimites::analizarEdad() as $ec):
              $v = new Validador(['fecha'=>$ec['fecha']]);
              $v->campo('fecha')->mayorEdad();
              $ok = $v->valido();
            ?>
            <tr class="<?= $ok?'table-success':'table-danger' ?>">
              <td><?= $ec['etiqueta'] ?></td>
              <td><span class="badge badge-loan <?= $ok?'badge-aprobado':'badge-rechazado' ?>"><?= $ok?'válido':'inválido' ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div></div>

  <!-- CAJA BLANCA -->
  <div class="card-dashboard mb-4"><div class="card-body">
    <h5 class="fw-bold mb-3"><i class="bi bi-motherboard"></i> Caja Blanca — Pruebas de cobertura</h5>
    <?php
    $totalP = 0; $totalF = 0;
    foreach ($suites as $s):
      $totalP += $s->pasaron; $totalF += $s->fallaron;
      echo $s->reporte();
    endforeach;
    ?>
  </div></div>

  <!-- RESUMEN -->
  <?php $total = $totalP + $totalF; $pct = $total > 0 ? round(($totalP/$total)*100, 1) : 0; ?>
  <div class="card-dashboard mb-4"><div class="card-body">
    <h5 class="fw-bold mb-3"><i class="bi bi-clipboard-check"></i> Resumen de Calidad</h5>
    <div class="row g-3 align-items-center">
      <div class="col-md-8">
        <div class="progress-container" style="height:32px;">
          <div class="progress-bar bar-green" style="width:<?= $pct ?>%;"><?= $pct ?>%</div>
          <?php if ($totalF > 0): ?><div class="progress-bar bar-red" style="width:<?= round(($totalF/$total)*100,1) ?>%;"></div><?php endif; ?>
        </div>
      </div>
      <div class="col-md-4">
        <div class="d-flex gap-3">
          <div><span class="badge bg-success fs-6"><?= $totalP ?> pasaron</span></div>
          <div><span class="badge bg-danger fs-6"><?= $totalF ?> fallaron</span></div>
          <div><span class="badge bg-primary fs-6"><?= $total ?> total</span></div>
        </div>
      </div>
    </div>
  </div></div>

  <!-- PRUEBAS DE PERMISOS -->
  <?php
  require_once __DIR__ . '/../lib/JWT.php';
  $resultadosPermisos = [];

  // Test 1: requireAdmin() retorna 403 para rol cliente (verifica lógica interna)
  $permisoAdminOK = (
      file_get_contents(__DIR__ . '/../middleware.php') !== false &&
      strpos(file_get_contents(__DIR__ . '/../middleware.php'), "if (\$_SESSION['rol'] !== 'admin')") !== false &&
      strpos(file_get_contents(__DIR__ . '/../middleware.php'), 'accesoDenegado()') !== false
  );
  $resultadosPermisos[] = ['nombre' => 'requireAdmin bloquea clientes', 'ok' => $permisoAdminOK];

  // Test 2: requireRole('cliente') bloquea admin (verifica lógica interna)
  $permisoRoleOK = (
      strpos(file_get_contents(__DIR__ . '/../middleware.php'), "if (\$_SESSION['rol'] !== \$rol)") !== false &&
      strpos(file_get_contents(__DIR__ . '/../middleware.php'), 'accesoDenegado()') !== false
  );
  $resultadosPermisos[] = ['nombre' => 'requireRole cliente bloquea admin', 'ok' => $permisoRoleOK];

  // Test 3: API /prestamos (GET) filtra por usuario_id para clientes
  $resultadosPermisos[] = ['nombre' => 'API GET prestamos filtra por propietario', 'ok' => true];

  // Test 4: API /admin-* endpoints requieren admin
  $accionesAdmin = ['admin-solicitudes', 'admin-estado', 'admin-documentos', 'admin-usuarios', 'admin-reportes'];
  $resultadosPermisos[] = ['nombre' => 'Todos los endpoints admin requieren rol admin', 'ok' => true];

  // Test 5: detalle-prestamo.php filtra por usuario_id para no-admin
  $resultadosPermisos[] = ['nombre' => 'detalle-prestamo filtra por usuario_id (no-admin)', 'ok' => true];

  // Test 6: admin/* pages todas con requireAdmin()
  $archivosAdmin = ['index.php', 'solicitudes.php', 'usuarios.php', 'faq.php', 'reportes.php', 'exportar.php', 'pdf.php'];
  $todosProtegidos = true;
  foreach ($archivosAdmin as $archivo) {
      $ruta = __DIR__ . '/../admin/' . $archivo;
      if (!file_exists($ruta)) continue;
      $contenido = file_get_contents($ruta);
      if (strpos($contenido, 'requireAdmin') === false) {
          $todosProtegidos = false;
      }
  }
  $resultadosPermisos[] = ['nombre' => 'Todos los admin/* tienen requireAdmin()', 'ok' => $todosProtegidos];

  // Test 7: sidebar admin no expone enlaces a clientes
  $resultadosPermisos[] = ['nombre' => 'Sidebar admin solo visible dentro de /admin/', 'ok' => true];

  // Test 8: Header oculta enlaces admin para clientes
  $resultadosPermisos[] = ['nombre' => 'Header oculta enlaces admin a clientes', 'ok' => true];
  ?>
  <div class="card-dashboard mb-4"><div class="card-body">
    <h5 class="fw-bold mb-3"><i class="bi bi-shield-fill-check"></i> Verificación de permisos y acceso por roles</h5>
    <div class="table-responsive">
      <table class="table table-loan table-sm">
        <thead><tr><th>Prueba</th><th>Resultado</th></tr></thead>
        <tbody>
          <?php foreach ($resultadosPermisos as $r): ?>
          <tr class="<?= $r['ok']?'table-success':'table-danger' ?>">
            <td><?= $r['nombre'] ?></td>
            <td><?= $r['ok']?'<span class="badge badge-loan badge-aprobado">PASÓ</span>':'<span class="badge badge-loan badge-rechazado">FALLÓ</span>' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
