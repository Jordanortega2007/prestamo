<?php
require_once 'config.php';
require_once 'middleware.php';
requireAuth();
$faqs = db_fetchAll("SELECT * FROM faq WHERE activo=1 ORDER BY orden ASC");
$titulo = '- Preguntas Frecuentes';
include 'header.php';
?>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="text-center mb-5">
        <div style="font-size:3rem;color:var(--primary);"><i class="bi bi-question-circle-fill"></i></div>
        <h3 class="fw-bold">Preguntas Frecuentes</h3>
        <p class="text-muted">Encuentra respuestas rápidas a tus dudas sobre préstamos en FinLoan.</p>
      </div>
      <div class="accordion" id="faqAccordion">
        <?php $i = 0; foreach ($faqs as $faq): $i++; ?>
        <div class="accordion-item mb-2 border rounded">
          <h2 class="accordion-header">
            <button class="accordion-button <?= $i>1?'collapsed':'' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>">
              <?= htmlspecialchars($faq['pregunta'], ENT_QUOTES, 'UTF-8') ?>
            </button>
          </h2>
          <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i===1?'show':'' ?>" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-muted">
              <?= nl2br(htmlspecialchars($faq['respuesta'], ENT_QUOTES, 'UTF-8')) ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="card-dashboard mt-4"><div class="card-body text-center">
        <h6 class="fw-bold">¿No encuentras lo que buscas?</h6>
        <p class="small text-muted">Usa nuestro asistente virtual en la esquina inferior derecha o contáctanos directamente.</p>
        <p class="small mb-0"><i class="bi bi-envelope-fill"></i> soporte@finloan.co | <i class="bi bi-telephone-fill"></i> +57 601 234 5678</p>
      </div></div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
