<?php
$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? 80) == 443;

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $esHttps,
    'httponly' => true,
    'samesite' => 'Strict'
]);
session_start();
include 'conexion.php';

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['rol'] !== 'admin') {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$msg   = '';
$roles = ['admin', 'cajero', 'vendedor', 'farmaceutico'];
$id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: usuarios.php');
    exit;
}

$stmt = $conn->prepare('SELECT id_usuario, nombre, correo, rol FROM usuarios WHERE id_usuario = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

if (!$usuario) {
    header('Location: usuarios.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Token inválido. Recargue la página.';
    }

    if (!$msg) {
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $pass   = $_POST['contrasena'] ?? '';
        $rol    = $_POST['rol']        ?? '';

        if ($nombre === '') {
            $msg = 'El nombre es obligatorio.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $msg = 'El correo no es válido.';
        } elseif (!in_array($rol, $roles)) {
            $msg = 'El rol no es válido.';
        } elseif ($pass !== '' && strlen($pass) < 4) {
            $msg = 'La contraseña debe tener al menos 4 caracteres.';
        }
    }

    if (!$msg) {
        // Verificar correo duplicado (excluyendo el usuario actual)
        $stmtCheck = $conn->prepare(
            'SELECT id_usuario FROM usuarios WHERE correo = ? AND id_usuario != ?'
        );
        $stmtCheck->bind_param('si', $correo, $id);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $msg = 'Ese correo ya está en uso por otro usuario.';
        }
    }

    if (!$msg) {
        if ($pass !== '') {
            // Actualizar con nueva contraseña
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $conn->prepare(
                'UPDATE usuarios SET nombre=?, correo=?, contrasena=?, rol=? WHERE id_usuario=?'
            );
            $stmt->bind_param('ssssi', $nombre, $correo, $hash, $rol, $id);
        } else {
            // Actualizar sin cambiar contraseña
            $stmt = $conn->prepare(
                'UPDATE usuarios SET nombre=?, correo=?, rol=? WHERE id_usuario=?'
            );
            $stmt->bind_param('sssi', $nombre, $correo, $rol, $id);
        }

        if ($stmt->execute()) {
            header('Location: usuarios.php?msg=editado');
            exit;
        } else {
            error_log('Error al editar usuario id=' . $id . ': ' . $stmt->error);
            $msg = 'Error al actualizar. Intente nuevamente.';
        }
    }

    $usuario = array_merge($usuario, [
        'nombre' => $_POST['nombre'] ?? $usuario['nombre'],
        'correo' => $_POST['correo'] ?? $usuario['correo'],
        'rol'    => $_POST['rol']    ?? $usuario['rol'],
    ]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Editar Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4" style="max-width: 500px;">
        <div class="card shadow">
            <div class="card-body">
                <h3 class="mb-4">Editar Usuario</h3>

                <?php if ($msg): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="editar_usuario.php?id=<?= $id ?>">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" maxlength="80"
                               value="<?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control" maxlength="120"
                               value="<?= htmlspecialchars($usuario['correo'], ENT_QUOTES, 'UTF-8') ?>"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nueva Contraseña</label>
                        <input type="password" name="contrasena" class="form-control"
                               placeholder="Dejá vacío para no cambiarla">
                        <div class="form-text">Solo completá si querés cambiar la contraseña.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <select name="rol" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r ?>"
                                    <?= $usuario['rol'] === $r ? 'selected' : '' ?>>
                                    <?= ucfirst($r) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>