<?php
http_response_code(503);
require_once __DIR__ . '/config.php';
header('Retry-After: 3600');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Mantenimiento - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="container"><div class="row justify-content-center">
  <div class="col-md-6">
    <div class="auth-card text-center fade-in">
      <div style="font-size:5rem;color:var(--warning);"><i class="bi bi-tools"></i></div>
      <h4 class="fw-bold mt-3">Sitio en mantenimiento</h4>
      <p class="text-muted mb-3">Estamos realizando mejoras. Volveremos en breve.</p>
      <div class="progress mb-3" style="height:8px;">
        <div class="progress-bar progress-bar-striped progress-bar-animated" style="width:70%;background:var(--gradient);"></div>
      </div>
      <p class="small text-muted">Estimado: <strong>~ 1 hora</strong></p>
      <a href="mailto:soporte@creditosfaciles.co" class="btn btn-loan btn-loan-outline"><i class="bi bi-envelope-fill"></i> Contactar soporte</a>
    </div>
  </div>
</div></div>
</body>
</html>
