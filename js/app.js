document.addEventListener('DOMContentLoaded', function() {
  // Tooltips
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  tooltipTriggerList.map(function(el) { return new bootstrap.Tooltip(el); });

  // Auto-hide alerts after 5s
  document.querySelectorAll('.alert-loan').forEach(function(el) {
    if (!el.classList.contains('alert-warning') && !el.classList.contains('alert-danger')) {
      setTimeout(function() { el.style.transition = 'opacity 0.5s'; el.style.opacity = '0'; setTimeout(function() { el.remove(); }, 500); }, 5000);
    }
  });

  // Format currency inputs
  document.querySelectorAll('input[type="number"]').forEach(function(el) {
    el.addEventListener('blur', function() {
      var val = parseFloat(this.value);
      if (!isNaN(val) && this.getAttribute('data-format') !== 'false') {
        this.value = Math.round(val);
      }
    });
  });
});
