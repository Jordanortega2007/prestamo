<?php require_once 'config.php'; if (isLoggedIn()) redirect('dashboard.php'); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="container">
  <div class="row justify-content-center min-vh-100 align-items-center">
    <div class="col-md-6 text-center">
      <div class="logo" style="font-size:3rem;">Fin<span>Loan</span></div>
      <p class="lead text-muted mb-4">Préstamos rápidos, seguros y transparentes</p>
      <div class="d-flex gap-3 justify-content-center mb-5">
        <a href="login.php" class="btn btn-loan btn-loan-primary btn-lg px-5"><i class="bi bi-box-arrow-in-right"></i> Iniciar sesión</a>
        <a href="register.php" class="btn btn-loan btn-loan-secondary btn-lg px-5"><i class="bi bi-person-plus-fill"></i> Registrarse</a>
      </div>
      <div class="row g-3 text-start">
        <div class="col-md-4"><div class="card-dashboard p-3"><i class="bi bi-lightning-fill" style="color:var(--primary);font-size:1.5rem;"></i>
          <h6 class="fw-bold mt-2 small">Rápido</h6>
          <p class="small text-muted mb-0">Solicita en minutos</p></div></div>
        <div class="col-md-4"><div class="card-dashboard p-3"><i class="bi bi-shield-fill-check" style="color:var(--success);font-size:1.5rem;"></i>
          <h6 class="fw-bold mt-2 small">Seguro</h6>
          <p class="small text-muted mb-0">Datos protegidos</p></div></div>
        <div class="col-md-4"><div class="card-dashboard p-3"><i class="bi bi-hand-thumbs-up-fill" style="color:var(--warning);font-size:1.5rem;"></i>
          <h6 class="fw-bold mt-2 small">Transparente</h6>
          <p class="small text-muted mb-0">Sin letra pequeña</p></div></div>
      </div>
      <div class="mt-4">
        <a href="faq.php" class="text-muted small"><i class="bi bi-question-circle"></i> Preguntas frecuentes</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
