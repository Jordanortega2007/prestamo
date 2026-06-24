<?php
require_once 'config.php';
require_once 'middleware.php';
requireAuth(); // any logged in user can use the simulator
$titulo = '- Simulador';
include 'header.php';
$monto = isset($_GET['monto']) ? floatval($_GET['monto']) : 1000000;
$plazo = isset($_GET['plazo']) ? intval($_GET['plazo']) : 12;
$tasa = isset($_GET['tasa']) ? floatval($_GET['tasa']) : getTasaInteres($monto, $plazo);
$cuota = calcularCuota($monto, $tasa, $plazo);
?>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <h4 class="fw-bold mb-4"><i class="bi bi-calculator-fill"></i> Simulador de Préstamos</h4>
      <div class="card-dashboard mb-4"><div class="card-body">
        <form method="GET" class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Monto</label>
            <input type="range" class="form-range" name="monto" min="500000" max="50000000" step="100000" value="<?= $monto ?>" oninput="montoVal.value=this.value">
            <div class="d-flex justify-content-between"><small class="text-muted">$500.000</small><small class="text-muted">$50.000.000</small></div>
            <input type="number" id="montoVal" class="form-control form-control-sm mt-1" value="<?= $monto ?>" oninput="this.form.monto.value=this.value">
          </div>
          <div class="col-md-4">
            <label class="form-label">Plazo (meses)</label>
            <select name="plazo" class="form-select">
              <?php for ($i=6; $i<=72; $i+=6): ?>
              <option value="<?= $i ?>" <?= $plazo===$i?'selected':'' ?>><?= $i ?> meses</option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Tasa interés (% EA)</label>
            <input type="number" name="tasa" class="form-control" value="<?= $tasa ?>" min="12" max="36" step="0.5">
            <small class="text-muted">Automática según perfil (12%-36%)</small>
          </div>
          <div class="col-12"><button type="submit" class="btn btn-loan btn-loan-primary"><i class="bi bi-calculator"></i> Calcular</button></div>
        </form>
      </div></div>
      <div class="simulator-result mb-4"><div class="row text-center g-3">
        <div class="col-4"><div class="label">Cuota mensual</div><div class="amount"><?= formatCOP($cuota) ?></div></div>
        <div class="col-4"><div class="label">Total a pagar</div><div class="amount"><?= formatCOP($cuota * $plazo) ?></div></div>
        <div class="col-4"><div class="label">Intereses totales</div><div class="amount"><?= formatCOP(($cuota * $plazo) - $monto) ?></div></div>
      </div></div>
      <div class="card-dashboard"><div class="card-body">
        <h5 class="fw-bold mb-3">Tabla de Amortización</h5>
        <div style="max-height:400px;overflow-y:auto;">
          <table class="table table-loan table-sm amortization-schedule">
            <thead><tr><th>#</th><th>Cuota</th><th>Interés</th><th>Capital</th><th>Saldo</th></tr></thead>
            <tbody>
              <?php
              $tasaMensual = ($tasa / 100) / 12;
              $saldo = $monto;
              for ($i = 1; $i <= $plazo; $i++):
                $interes = $saldo * $tasaMensual;
                $capital = $cuota - $interes;
                $saldo -= $capital;
                if ($saldo < 0) $saldo = 0;
              ?>
              <tr>
                <td><?= $i ?></td>
                <td><?= formatCOP($cuota) ?></td>
                <td><?= formatCOP(round($interes)) ?></td>
                <td><?= formatCOP(round($capital)) ?></td>
                <td><?= formatCOP(round($saldo)) ?></td>
              </tr>
              <?php endfor; ?>
            </tbody>
          </table>
        </div>
        <div class="mt-3">
          <a href="solicitar.php?monto=<?= $monto ?>&plazo=<?= $plazo ?>" class="btn btn-loan btn-loan-primary"><i class="bi bi-send-fill"></i> Solicitar este préstamo</a>
        </div>
      </div></div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
