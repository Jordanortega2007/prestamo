<?php
$pendientesCount = 0;
if (function_exists('db_fetchOne')) {
    $count = db_fetchOne("SELECT COUNT(*) as total FROM solicitudes WHERE estado='pendiente_de_revision'");
    $pendientesCount = $count['total'] ?? 0;
}
?>
<div class="px-3 mb-3"><h6 class="text-white-50 text-uppercase small fw-bold">Admin Panel</h6></div>
<nav class="nav flex-column">
  <a class="nav-link <?= basename($_SERVER['SCRIPT_NAME'])==='index.php'?'active':'' ?>" href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
  <a class="nav-link <?= basename($_SERVER['SCRIPT_NAME'])==='solicitudes.php'?'active':'' ?>" href="solicitudes.php">
    <i class="bi bi-file-earmark-text"></i> Solicitudes
    <?php if ($pendientesCount > 0): ?>
    <span class="badge bg-warning text-dark ms-auto"><?= $pendientesCount ?></span>
    <?php endif; ?>
  </a>
  <a class="nav-link <?= basename($_SERVER['SCRIPT_NAME'])==='usuarios.php'?'active':'' ?>" href="usuarios.php"><i class="bi bi-people"></i> Usuarios</a>
  <a class="nav-link <?= basename($_SERVER['SCRIPT_NAME'])==='faq.php'?'active':'' ?>" href="faq.php"><i class="bi bi-question-circle"></i> FAQ</a>
  <a class="nav-link <?= basename($_SERVER['SCRIPT_NAME'])==='reportes.php'?'active':'' ?>" href="reportes.php"><i class="bi bi-graph-up"></i> Reportes</a>
  <a class="nav-link" href="exportar.php?tipo=solicitudes"><i class="bi bi-download"></i> Exportar CSV</a>
  <a class="nav-link" href="../tests/ejecutar.php"><i class="bi bi-bug-fill"></i> QA Tests</a>
  <a class="nav-link" href="../dashboard.php"><i class="bi bi-arrow-left"></i> Salir</a>
</nav>
