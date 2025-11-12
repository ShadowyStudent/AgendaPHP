<?php
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/ContactModel.php';
require_once __DIR__ . '/src/helpers.php';

$model = new ContactModel($pdo);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$contact = $model->find($id);
if (!$contact) {
    set_flash('error', 'Contacto no encontrado.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'apellido' => trim($_POST['apellido'] ?? ''),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'direccion' => trim($_POST['direccion'] ?? ''),
        'notas' => trim($_POST['notas'] ?? ''),
        'foto' => $contact['foto'],
    ];
    set_old($data);

    $errors = [];
    if ($data['nombre'] === '') $errors[] = 'El nombre es obligatorio.';
    if ($data['apellido'] === '') $errors[] = 'El apellido es obligatorio.';
    if ($data['telefono'] === '') $errors[] = 'El teléfono es obligatorio.';
    if (!preg_match('/^\d{10}$/', preg_replace('/\D/', '', $data['telefono']))) $errors[] = 'Teléfono inválido (debe tener exactamente 10 dígitos).';
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'El email no es válido.';

    if (!empty($_FILES['foto']['name'])) {
        $f = $_FILES['foto'];
        if ($f['error'] === UPLOAD_ERR_OK) {
            $info = @getimagesize($f['tmp_name']);
            $mime = $info['mime'] ?? '';
            $allowed = ['image/jpeg', 'image/png'];
            if (!in_array($mime, $allowed, true)) $errors[] = 'Tipo de imagen no permitido.';
            if ($f['size'] > 2 * 1024 * 1024) $errors[] = 'Imagen demasiado grande (máx 2 MB).';
        } else {
            $errors[] = 'Error al subir la imagen.';
        }
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF inválido.';
    }

    if (empty($errors)) {
        if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $hash = bin2hex(random_bytes(8));
            $filename = 'uploads/' . $hash . '.' . $ext;
            $dest = __DIR__ . '/' . $filename;
            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $dest)) {
                set_flash('error', 'No se pudo guardar la imagen.');
                header('Location: edit.php?id=' . $id);
                exit;
            }

            if (!empty($contact['foto'])) {
                $prev = __DIR__ . '/' . ltrim($contact['foto'], '/');
                if (file_exists($prev)) @unlink($prev);
                $prevThumb = __DIR__ . '/uploads/thumb_' . basename($contact['foto']);
                if (file_exists($prevThumb)) @unlink($prevThumb);
            }

            $thumbName = 'uploads/thumb_' . $hash . '.' . $ext;
            $thumbPath = __DIR__ . '/' . $thumbName;
            $info = @getimagesize($dest);
            if ($info) {
                $width = $info[0];
                $height = $info[1];
                $mime = $info['mime'];
                switch ($mime) {
                    case 'image/jpeg':
                        $srcImg = imagecreatefromjpeg($dest);
                        break;
                    case 'image/png':
                        $srcImg = imagecreatefrompng($dest);
                        break;
                    default:
                        $srcImg = null;
                        break;
                }
                if ($srcImg) {
                    $maxW = 400;
                    $maxH = 400;
                    $ratio = min($maxW / $width, $maxH / $height, 1);
                    $newW = (int) ($width * $ratio);
                    $newH = (int) ($height * $ratio);
                    $dstImg = imagecreatetruecolor($newW, $newH);
                    if ($mime === 'image/png') {
                        imagealphablending($dstImg, false);
                        imagesavealpha($dstImg, true);
                    }
                    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $width, $height);
                    if ($mime === 'image/jpeg') imagejpeg($dstImg, $thumbPath, 85);
                    if ($mime === 'image/png') imagepng($dstImg, $thumbPath, 6);
                    imagedestroy($srcImg);
                    imagedestroy($dstImg);
                }
            }
            $data['foto'] = $filename;
        }

        try {
            $model->update($id, $data);
            clear_old();
            set_flash('success', 'Contacto actualizado correctamente.');
            header('Location: view.php?id=' . $id);
            exit;
        } catch (PDOException $e) {
            set_flash('error', 'No se pudo actualizar el contacto.');
            header('Location: edit.php?id=' . $id);
            exit;
        }
    } else {
        foreach ($errors as $err) set_flash('error', $err);
        header('Location: edit.php?id=' . $id);
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h4>Editar contacto</h4>
<form method="post" enctype="multipart/form-data" action="edit.php?id=<?php echo $id; ?>" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo esc($csrf_token); ?>">
  <div class="mb-3">
    <label class="form-label form-required">Nombre</label>
    <input required name="nombre" class="form-control" maxlength="100" value="<?php echo esc(old('nombre') ?: $contact['nombre']); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label form-required">Apellido</label>
    <input required name="apellido" class="form-control" maxlength="100" value="<?php echo esc(old('apellido') ?: $contact['apellido']); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label form-required">Teléfono</label>
    <input required name="telefono" class="form-control" maxlength="10" pattern="[0-9]{10}" value="<?php echo esc(old('telefono') ?: $contact['telefono']); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control" maxlength="255" value="<?php echo esc(old('email') ?: $contact['email']); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Dirección</label>
    <input name="direccion" class="form-control" maxlength="255" value="<?php echo esc(old('direccion') ?: $contact['direccion']); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Notas</label>
    <textarea name="notas" class="form-control" maxlength="2000"><?php echo esc(old('notas') ?: $contact['notas']); ?></textarea>
  </div>
  <div class="mb-3">
    <label class="form-label">Foto (opcional, dejar vacío para mantener)</label>
    <input type="file" name="foto" accept="image/jpeg,image/png" class="form-control">
    <?php if (!empty($contact['foto'])): ?>
      <?php
        $candidate = 'uploads/thumb_' . basename($contact['foto']);
        $preview = file_exists(__DIR__ . '/' . $candidate) ? $candidate : $contact['foto'];
      ?>
      <div class="mt-2"><img src="<?php echo esc($preview); ?>" class="table-img" alt=""></div>
    <?php endif; ?>
  </div>
  <button class="btn btn-primary" type="submit">Guardar</button>
  <a class="btn btn-secondary" href="view.php?id=<?php echo $id; ?>">Cancelar</a>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>