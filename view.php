<?php
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/ContactModel.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/includes/header.php';

$model = new ContactModel($pdo);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$contact = $model->find($id);
if (!$contact) {
    set_flash('error', 'Contacto no encontrado.');
    header('Location: index.php');
    exit;
}
?>
<div class="row">
  <div class="col-md-4">
    <?php
      $img = 'assets/img/avatar-placeholder.png';
      if (!empty($contact['foto'])) {
        $candidate = 'uploads/thumb_' . basename($contact['foto']);
        if (file_exists(__DIR__ . '/' . $candidate)) $img = $candidate;
        else $img = $contact['foto'];
      }
    ?>
    <img src="<?php echo esc($img); ?>" class="detail-img" alt="">
  </div>
  <div class="col-md-8">
    <h4><?php echo esc($contact['nombre']) . ' ' . esc($contact['apellido']); ?></h4>
    <p><strong>Id:</strong> <?php echo esc($contact['id']); ?></p>
    <p><strong>Teléfono:</strong> <?php echo esc($contact['telefono']); ?></p>
    <p><strong>Email:</strong> <?php echo esc($contact['email']); ?></p>
    <p><strong>Dirección:</strong> <?php echo esc($contact['direccion']); ?></p>
    <p><strong>Notas:</strong><br><?php echo nl2br(esc($contact['notas'])); ?></p>

    <a class="btn btn-secondary" href="edit.php?id=<?php echo $contact['id']; ?>">Editar</a>
    <form action="delete.php" method="post" class="d-inline" data-name="<?php echo esc($contact['nombre'] . ' ' . $contact['apellido']); ?>">
      <input type="hidden" name="id" value="<?php echo $contact['id']; ?>">
      <input type="hidden" name="csrf_token" value="<?php echo esc($csrf_token); ?>">
      <button type="submit" class="btn btn-danger js-confirm-delete">Eliminar</button>
    </form>
    <a class="btn btn-outline-secondary" href="index.php">Volver</a>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>