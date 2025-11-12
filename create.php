<?php
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/ContactModel.php';
require_once __DIR__ . '/src/helpers.php';

$model = new ContactModel($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'apellido' => trim($_POST['apellido'] ?? ''),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'direccion' => trim($_POST['direccion'] ?? ''),
        'notas' => trim($_POST['notas'] ?? ''),
        'foto' => null,
    ];
    set_old($data);

    $errors = [];

    if ($data['nombre'] === '') $errors[] = 'El nombre es obligatorio.';
    if ($data['apellido'] === '') $errors[] = 'El apellido es obligatorio.';
    if ($data['telefono'] === '') $errors[] = 'El teléfono es obligatorio.';
    if (!preg_match('/^\d{10}$/', preg_replace('/\D/', '', $data['telefono']))) $errors[] = 'Teléfono inválido. Debe contener exactamente 10 dígitos.';
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'El email no es válido.';

    if (!empty($_FILES['foto']['name'])) {
        $f = $_FILES['foto'];
        if ($f['error'] === UPLOAD_ERR_OK) {
            $info = @getimagesize($f['tmp_name']);
            $mime = $info['mime'] ?? '';
            $allowed = ['image/jpeg','image/png'];
            if (!in_array($mime, $allowed)) $errors[] = 'Tipo de imagen no permitido.';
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
                header('Location: create.php');
                exit;
            }
            $thumbName = 'uploads/thumb_' . $hash . '.' . $ext;
            $thumbPath = __DIR__ . '/' . $thumbName;
            $info = @getimagesize($dest);
            if ($info) {
                $width = $info[0];
                $height = $info[1];
                $mime = $info['mime'];
                switch ($mime) {
                    case 'image/jpeg': $srcImg = imagecreatefromjpeg($dest); break;
                    case 'image/png': $srcImg = imagecreatefrompng($dest); break;
                    default: $srcImg = null; break;
                }
                if ($srcImg) {
                    $maxW = 400;
                    $maxH = 400;
                    $ratio = min($maxW / $width, $maxH / $height, 1);
                    $newW = (int)($width * $ratio);
                    $newH = (int)($height * $ratio);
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
            $id = $model->create($data);
            clear_old();
            set_flash('success', 'Contacto creado correctamente.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            set_flash('error', 'No se pudo crear el contacto. Revise los datos.');
            header('Location: create.php');
            exit;
        }
    } else {
        foreach ($errors as $err) set_flash('error', $err);
        header('Location: create.php');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h4>Crear contacto</h4>
<form method="post" enctype="multipart/form-data" action="create.php" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo esc($csrf_token); ?>">
  <div class="mb-3">
    <label class="form-label form-required">Nombre</label>
    <input required name="nombre" class="form-control" maxlength="100" value="<?php echo esc(old('nombre')); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label form-required">Apellido</label>
    <input required name="apellido" class="form-control" maxlength="100" value="<?php echo esc(old('apellido')); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label form-required">Teléfono</label>
    <input required name="telefono" class="form-control" maxlength="10" pattern="[0-9]{10}" value="<?php echo esc(old('telefono')); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control" maxlength="255" value="<?php echo esc(old('email')); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Dirección</label>
    <input name="direccion" class="form-control" maxlength="255" value="<?php echo esc(old('direccion')); ?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Notas</label>
    <textarea name="notas" class="form-control" maxlength="2000"><?php echo esc(old('notas')); ?></textarea>
  </div>
  <div class="mb-3">
    <label class="form-label">Foto (opcional)</label>
    <input type="file" name="foto" accept="image/jpeg,image/png" class="form-control">
  </div>
  <button class="btn btn-primary" type="submit">Guardar</button>
  <a class="btn btn-secondary" href="index.php">Cancelar</a>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>