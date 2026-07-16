php<?php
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

if (isset($_SESSION['id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $intentos = $_SESSION['login_attempts'] ?? 0;
    $ultimo   = $_SESSION['last_attempt']   ?? 0;

    if ($intentos >= 5) {
        $espera = 30 - (time() - $ultimo);
        if ($espera > 0) {
            $error = "Demasiados intentos. Espere {$espera} segundos.";
        } else {
            $_SESSION['login_attempts'] = 0;
        }
    }

    if (!$error) {
        $correo = $_POST['correo']     ?? '';
        $pass   = $_POST['contrasena'] ?? '';

        $stmt = $conn->prepare('SELECT id_usuario, nombre, contrasena, rol FROM usuarios WHERE correo = ?');
        $stmt->bind_param('s', $correo);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($pass, $user['contrasena'])) {
            // Contraseña ya hasheada — login normal
            session_regenerate_id(true);
            $_SESSION['id']             = $user['id_usuario'];
            $_SESSION['nombre']         = $user['nombre'];
            $_SESSION['rol']            = $user['rol'];
            $_SESSION['login_attempts'] = 0;
            header('Location: index.php');
            exit;

        } elseif ($user && $pass === $user['contrasena']) {
            // Contraseña en texto plano — hashear y actualizar BD automáticamente
            $nuevoHash = password_hash($pass, PASSWORD_BCRYPT);
            $stmtU = $conn->prepare('UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?');
            $stmtU->bind_param('si', $nuevoHash, $user['id_usuario']);
            $stmtU->execute();

            session_regenerate_id(true);
            $_SESSION['id']             = $user['id_usuario'];
            $_SESSION['nombre']         = $user['nombre'];
            $_SESSION['rol']            = $user['rol'];
            $_SESSION['login_attempts'] = 0;
            header('Location: index.php');
            exit;

        } else {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['last_attempt']   = time();
            $error = 'Credenciales inválidas. Por favor verifique.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <h2 class="fw-bold text-success">FarmaSystem</h2>
                            <p class="text-muted">Gestión Interna de Farmacia</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger py-2 text-center">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="login.php">
                            <div class="mb-3">
                                <label class="form-label">Correo Electrónico</label>
                                <input type="email" name="correo" class="form-control"
                                       placeholder="ejemplo@correo.com"
                                       autocomplete="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contraseña</label>
                                <input type="password" name="contrasena" class="form-control"
                                       placeholder="********"
                                       autocomplete="current-password" required>
                            </div>
                            <button type="submit" class="btn btn-success w-100 py-2 mt-2">
                                Ingresar al Sistema
                            </button>
                        </form>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <a href="medicamentos.php" class="text-decoration-none text-secondary">
                        ← Volver al catálogo público
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>