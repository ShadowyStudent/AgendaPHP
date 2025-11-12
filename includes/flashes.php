<?php
require_once __DIR__ . '/../src/helpers.php';
$flashes = get_flashes();
if (!empty($flashes)) {
  foreach ($flashes as $f) {
    $type = ($f['type'] === 'success') ? 'success' : 'danger';
    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">';
    echo esc($f['message']);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
  }
}
?>