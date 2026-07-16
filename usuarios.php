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

// Solo admin puede gestionar usuarios
if ($_SESSION['rol'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$msg     = $_GET['msg'] ?? '';
$result  = $conn->query('SELECT id_usuario, nombre, correo, rol, fecha_reg FROM usuarios ORDER BY id_usuario');
$usuarios = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Usuarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">

        <?php if ($msg === 'agregado'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                Usuario agregado correctamente.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($msg === 'editado'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                Usuario actualizado correctamente.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($msg === 'eliminado'): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                Usuario eliminado.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Usuarios del Sistema</h2>
            <a href="agregar_usuario.php" class="btn btn-success">+ Agregar Usuario</a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Rol</th>
                                <th>Fecha Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usuarios)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted p-3">
                                        No hay usuarios registrados.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td><?= (int)$u['id_usuario'] ?></td>
                                    <td><?= htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($u['correo'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php
                                        $badges = [
                                            'admin'        => 'bg-danger',
                                            'cajero'       => 'bg-primary',
                                            'vendedor'     => 'bg-success',
                                            'farmaceutico' => 'bg-warning text-dark',
                                        ];
                                        $badge = $badges[$u['rol']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?= $badge ?>">
                                            <?= htmlspecialchars($u['rol'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($u['fecha_reg'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <a href="editar_usuario.php?id=<?= (int)$u['id_usuario'] ?>"
                                           class="btn btn-warning btn-sm">Editar</a>
                                        <?php if ($u['id_usuario'] != $_SESSION['id']): ?>
                                            <a href="eliminar_usuario.php?id=<?= (int)$u['id_usuario'] ?>"
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('¿Eliminar este usuario?')">Eliminar</a>
                                        <?php else: ?>
                                            <button class="btn btn-danger btn-sm" disabled>Eliminar</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>