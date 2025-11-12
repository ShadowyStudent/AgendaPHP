document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.js-confirm-delete').forEach(function(btn){
    btn.addEventListener('click', function(e){
      if (!confirm('¿Eliminar este contacto? Esta acción no se puede deshacer.')) {
        e.preventDefault();
      }
    });
  });
});