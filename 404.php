<?php
http_response_code(404);
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>404 - Página no encontrada - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="container"><div class="row justify-content-center">
  <div class="col-md-6">
    <div class="auth-card text-center fade-in">
      <div style="font-size:5rem;color:var(--danger);"><i class="bi bi-emoji-frown"></i></div>
      <h1 class="fw-bold" style="font-size:4rem;color:var(--primary);">404</h1>
      <h5 class="fw-bold mb-2">Página no encontrada</h5>
      <p class="text-muted mb-4">La página que buscas no existe o ha sido movida.</p>
      <div class="d-flex gap-3 justify-content-center">
        <a href="<?= APP_URL ?>" class="btn btn-loan btn-loan-primary"><i class="bi bi-house-fill"></i> Ir al inicio</a>
        <a href="<?= APP_URL ?>/faq" class="btn btn-loan btn-loan-outline"><i class="bi bi-question-circle"></i> Ayuda</a>
      </div>
    </div>
  </div>
</div></div>
</body>
</html>
