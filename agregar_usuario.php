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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Token inválido. Recargue la página.';
    }

    if (!$msg) {
        $nombre = trim($_POST['nombre']   ?? '');
        $correo = trim($_POST['correo']   ?? '');
        $pass   = $_POST['contrasena']    ?? '';
        $rol    = $_POST['rol']           ?? '';

        if ($nombre === '') {
            $msg = 'El nombre es obligatorio.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $msg = 'El correo no es válido.';
        } elseif (strlen($pass) < 4) {
            $msg = 'La contraseña debe tener al menos 4 caracteres.';
        } elseif (!in_array($rol, $roles)) {
            $msg = 'El rol no es válido.';
        }
    }

    if (!$msg) {
        // Verificar que el correo no esté en uso
        $stmtCheck = $conn->prepare('SELECT id_usuario FROM usuarios WHERE correo = ?');
        $stmtCheck->bind_param('s', $correo);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $msg = 'Ese correo ya está registrado.';
        }
    }

    if (!$msg) {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = $conn->prepare(
            'INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('ssss', $nombre, $correo, $hash, $rol);

        if ($stmt->execute()) {
            header('Location: usuarios.php?msg=agregado');
            exit;
        } else {
            error_log('Error al agregar usuario: ' . $stmt->error);
            $msg = 'Error al guardar. Intente nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Agregar Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4" style="max-width: 500px;">
        <div class="card shadow">
            <div class="card-body">
                <h3 class="mb-4">Agregar Usuario</h3>

                <?php if ($msg): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="agregar_usuario.php">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" maxlength="80"
                               value="<?= htmlspecialchars($_POST['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control" maxlength="120"
                               value="<?= htmlspecialchars($_POST['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contraseña</label>
                        <input type="password" name="contrasena" class="form-control"
                               placeholder="Mínimo 4 caracteres" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <select name="rol" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r ?>"
                                    <?= (($_POST['rol'] ?? '') === $r) ? 'selected' : '' ?>>
                                    <?= ucfirst($r) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success">Guardar Usuario</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>