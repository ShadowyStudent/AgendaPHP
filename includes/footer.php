<?php
?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.js-confirm-delete').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      var form = btn.closest('form');
      if (!form) return;
      var name = form.getAttribute('data-name') || '';
      var safeName = name.replace(/"/g, '');
      var msg = safeName
        ? '¿Eliminar "' + safeName + '"? Esta acción no se puede deshacer.'
        : '¿Eliminar este contacto? Esta acción no se puede deshacer.';
      if (!confirm(msg)) e.preventDefault();
    });
  });
});
</script>
</body>
</html>