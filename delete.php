<?php
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/ContactModel.php';
require_once __DIR__ . '/src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Método inválido.');
    header('Location: index.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Token CSRF inválido.');
    header('Location: index.php');
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$model = new ContactModel($pdo);
$contact = $model->find($id);
if (!$contact) {
    set_flash('error', 'Contacto no encontrado.');
    header('Location: index.php');
    exit;
}

try {
    $pdo->beginTransaction();
    if ($model->delete($id)) {
        if (!empty($contact['foto'])) {
            $prev = __DIR__ . '/' . ltrim($contact['foto'], '/');
            if (file_exists($prev)) @unlink($prev);
            $prevThumb = __DIR__ . '/uploads/thumb_' . basename($contact['foto']);
            if (file_exists($prevThumb)) @unlink($prevThumb);
        }
        $pdo->commit();
        set_flash('success', 'Contacto eliminado.');
    } else {
        $pdo->rollBack();
        set_flash('error', 'No se pudo eliminar el contacto.');
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Error al eliminar el contacto.');
}

header('Location: index.php');
exit;