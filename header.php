<?php
require_once __DIR__ . '/config.php';
if (!isset($titulo)) $titulo = '';
$currentUser = requireAuth();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$inAdmin = strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false;
$assetPrefix = $inAdmin ? '..' : '.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> <?= $titulo ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= $assetPrefix ?>/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container">
    <a class="navbar-brand" href="<?= $inAdmin ? '../dashboard.php' : 'dashboard.php' ?>">Fin<span>Loan</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <?php if ($currentUser['rol'] === 'cliente'): ?>
        <li class="nav-item"><a class="nav-link <?= $currentPage==='dashboard.php'?'active':'' ?>" href="dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage==='simulador.php'?'active':'' ?>" href="simulador.php"><i class="bi bi-calculator-fill"></i> Simulador</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage==='solicitar.php'?'active':'' ?>" href="solicitar.php"><i class="bi bi-plus-circle-fill"></i> Solicitar</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage==='mis-prestamos.php'?'active':'' ?>" href="mis-prestamos.php"><i class="bi bi-wallet-fill"></i> Mis Préstamos</a></li>
        <?php endif; ?>
        <?php if ($currentUser['rol'] === 'admin' && !$inAdmin): ?>
        <li class="nav-item"><a class="nav-link <?= $currentPage==='dashboard.php'?'active':'' ?>" href="dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="admin/index.php"><i class="bi bi-shield-fill"></i> Admin</a></li>
        <?php endif; ?>
        <?php if ($inAdmin): ?>
        <li class="nav-item"><a class="nav-link" href="../dashboard.php"><i class="bi bi-arrow-left"></i> Volver</a></li>
        <?php endif; ?>
        <li class="nav-item"><a class="nav-link <?= $currentPage==='faq.php'?'active':'' ?>" href="faq.php"><i class="bi bi-question-circle-fill"></i> FAQ</a></li>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <span class="nav-avatar d-inline-flex me-1"><?= strtoupper(($_SESSION['nombre']??'U')[0]) ?></span>
            <?= htmlspecialchars($_SESSION['nombre']??'Usuario', ENT_QUOTES, 'UTF-8') ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person-fill"></i> Mi Perfil</a></li>
            <li><a class="dropdown-item" href="faq.php"><i class="bi bi-question-circle"></i> Ayuda</a></li>
            <?php if ($currentUser['rol'] === 'admin'): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="admin/index.php"><i class="bi bi-shield-fill"></i> Panel Admin</a></li>
            <li><a class="dropdown-item" href="tests/ejecutar.php"><i class="bi bi-bug-fill"></i> QA Tests</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Cerrar Sesión</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<main class="py-4">
