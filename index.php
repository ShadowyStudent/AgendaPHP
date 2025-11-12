<?php
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/ContactModel.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/includes/header.php';

$model = new ContactModel($pdo);

$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$term = isset($_GET['q']) ? trim($_GET['q']) : null;
$total = $model->countAll($term);
$pages = (int) ceil($total / $perPage);
$offset = ($page - 1) * $perPage;
$contacts = $model->getPaginated($perPage, $offset, $term);
?>
<div class="d-flex justify-content-between mb-3">
  <h4>Contactos</h4>
  <form class="d-flex" method="get" action="index.php" role="search">
    <input class="form-control me-2" type="search" name="q" placeholder="Buscar nombre, apellido o teléfono" value="<?php echo esc($term); ?>">
    <button class="btn btn-outline-primary" type="submit">Buscar</button>
  </form>
</div>

<?php if (empty($contacts)): ?>
  <p class="text-muted">No se encontraron contactos.</p>
<?php else: ?>
  <table class="table table-striped align-middle">
    <thead>
      <tr>
        <th></th>
        <th>Nombre</th>
        <th>Apellido</th>
        <th>Teléfono</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($contacts as $c): ?>
        <tr>
          <td>
            <?php
              $img = 'assets/img/avatar-placeholder.png';
              if (!empty($c['foto'])) {
                $candidate = 'uploads/thumb_' . basename($c['foto']);
                if (file_exists(__DIR__ . '/' . $candidate)) $img = $candidate;
                else $img = $c['foto'];
              }
            ?>
            <img src="<?php echo esc($img); ?>" class="table-img" alt="">
          </td>
          <td><?php echo esc($c['nombre']); ?></td>
          <td><?php echo esc($c['apellido']); ?></td>
          <td><?php echo esc($c['telefono']); ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?php echo $c['id']; ?>">Ver</a>
            <a class="btn btn-sm btn-outline-secondary" href="edit.php?id=<?php echo $c['id']; ?>">Editar</a>
            <form action="delete.php" method="post" class="d-inline" data-name="<?php echo esc($c['nombre'] . ' ' . $c['apellido']); ?>">
              <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
              <input type="hidden" name="csrf_token" value="<?php echo esc($csrf_token); ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger js-confirm-delete">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <nav>
    <ul class="pagination">
      <?php if ($page > 1): ?>
        <li class="page-item"><a class="page-link" href="?q=<?php echo urlencode($term); ?>&page=<?php echo $page - 1; ?>">Anterior</a></li>
      <?php else: ?>
        <li class="page-item disabled"><span class="page-link">Anterior</span></li>
      <?php endif; ?>

      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>"><a class="page-link" href="?q=<?php echo urlencode($term); ?>&page=<?php echo $p; ?>"><?php echo $p; ?></a></li>
      <?php endfor; ?>

      <?php if ($page < $pages): ?>
        <li class="page-item"><a class="page-link" href="?q=<?php echo urlencode($term); ?>&page=<?php echo $page + 1; ?>">Siguiente</a></li>
      <?php else: ?>
        <li class="page-item disabled"><span class="page-link">Siguiente</span></li>
      <?php endif; ?>
    </ul>
  </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>