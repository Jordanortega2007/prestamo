</main>
<footer class="footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <h6>Fin<span style="color:#e94560;">Loan</span></h6>
        <p class="small mb-0">Sistema de Préstamos en Línea. Soluciones financieras rápidas, seguras y transparentes para colombianos.</p>
      </div>
      <div class="col-md-2">
        <h6>Productos</h6>
        <ul class="list-unstyled small">
          <li><a href="simulador.php">Simulador</a></li>
          <li><a href="solicitar.php">Solicitar</a></li>
          <li><a href="mis-prestamos.php">Mis Préstamos</a></li>
          <li><a href="faq.php">Preguntas Frecuentes</a></li>
        </ul>
      </div>
      <div class="col-md-3">
        <h6>Legal</h6>
        <ul class="list-unstyled small">
          <li><a href="#">Política de Tratamiento de Datos</a></li>
          <li><a href="#">Términos y Condiciones</a></li>
          <li><a href="#">Ley 1581 de 2012</a></li>
        </ul>
      </div>
      <div class="col-md-3">
        <h6>Contacto</h6>
        <ul class="list-unstyled small">
          <li><i class="bi bi-envelope-fill"></i> soporte@finloan.co</li>
          <li><i class="bi bi-telephone-fill"></i> +57 601 234 5678</li>
          <li><i class="bi bi-geo-alt-fill"></i> Bogotá D.C., Colombia</li>
        </ul>
      </div>
    </div>
    <hr class="mt-4" style="border-color:rgba(255,255,255,0.1);">
    <div class="text-center small">
      &copy; 2026 FinLoan. Todos los derechos reservados.
    </div>
  </div>
</footer>
<!-- Chat Assistant -->
<div class="chat-bubble" id="chatBubble" onclick="toggleChat()">
  <i class="bi bi-chat-dots-fill"></i>
</div>
<div class="chat-panel" id="chatPanel">
  <div class="chat-header">
    <i class="bi bi-robot"></i> Asistente FinLoan
    <button class="btn btn-sm text-white ms-auto" onclick="toggleChat()">&times;</button>
  </div>
  <div class="chat-messages" id="chatMessages">
    <div class="chat-msg bot">
      <div class="chat-msg-content">¡Hola! Soy el asistente virtual de FinLoan. ¿En qué puedo ayudarte?</div>
      <div class="chat-msg-time">Ahora</div>
    </div>
  </div>
  <div class="chat-input">
    <input type="text" id="chatInput" class="form-control" placeholder="Escribe tu pregunta..." onkeydown="if(event.key==='Enter')sendChat()">
    <button class="btn btn-loan-primary" onclick="sendChat()"><i class="bi bi-send-fill"></i></button>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $assetPrefix ?>/js/app.js"></script>
<script src="<?= $assetPrefix ?>/js/chat.js"></script>
</body>
</html>
