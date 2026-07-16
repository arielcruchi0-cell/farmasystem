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

if (!in_array($_SESSION['rol'], ['admin', 'farmaceutico'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$msg        = '';
$categorias = ['Analgésico', 'Antibiótico', 'Antinflamatorio', 'Vitamina', 'Otro'];
$id         = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: medicamentos.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM medicamentos WHERE id_medicamento = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$med = $stmt->get_result()->fetch_assoc();

if (!$med) {
    header('Location: medicamentos.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Token inválido. Recargue la página.';
    }

    if (!$msg) {
        $n    = trim($_POST['nombre']      ?? '');
        $lab  = trim($_POST['laboratorio'] ?? '');
        $cat  = $_POST['categoria']        ?? '';
        $pre  = $_POST['precio']           ?? '';
        $st   = $_POST['stock']            ?? '';
        $fv   = $_POST['fecha_venc']       ?? '';
        $desc = trim($_POST['descripcion'] ?? '');

        if ($n === '' || $lab === '') {
            $msg = 'El nombre y el laboratorio son obligatorios.';
        } elseif (!in_array($cat, $categorias)) {
            $msg = 'Categoría no válida.';
        } elseif (!is_numeric($pre) || (float)$pre < 0) {
            $msg = 'El precio debe ser un número positivo.';
        } elseif (!is_numeric($st) || (int)$st < 0) {
            $msg = 'El stock debe ser un número entero positivo.';
        } elseif (empty($fv) || strtotime($fv) === false) {
            $msg = 'La fecha de vencimiento no es válida.';
        }
    }

    if (!$msg) {
        $precio = (float) $pre;
        $stock  = (int)   $st;

        $stmt = $conn->prepare(
            'UPDATE medicamentos
             SET nombre=?, laboratorio=?, categoria=?, precio=?, stock=?, fecha_venc=?, descripcion=?
             WHERE id_medicamento=?'
        );
        $stmt->bind_param('sssdisi', $n, $lab, $cat, $precio, $stock, $fv, $desc, $id);

        if ($stmt->execute()) {
            header('Location: medicamentos.php?msg=editado');
            exit;
        } else {
            error_log('Error al editar medicamento id=' . $id . ': ' . $stmt->error);
            $msg = 'Error al actualizar. Intente nuevamente.';
        }
    }

    $med = array_merge($med, [
        'nombre'      => $_POST['nombre']      ?? $med['nombre'],
        'laboratorio' => $_POST['laboratorio'] ?? $med['laboratorio'],
        'categoria'   => $_POST['categoria']   ?? $med['categoria'],
        'precio'      => $_POST['precio']      ?? $med['precio'],
        'stock'       => $_POST['stock']       ?? $med['stock'],
        'fecha_venc'  => $_POST['fecha_venc']  ?? $med['fecha_venc'],
        'descripcion' => $_POST['descripcion'] ?? $med['descripcion'],
    ]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Editar Medicamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4" style="max-width: 600px;">
        <div class="card shadow">
            <div class="card-body">
                <h3 class="mb-4">Editar Medicamento</h3>

                <?php if ($msg): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="editar_med.php?id=<?= $id ?>">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Nombre Comercial</label>
                        <input type="text" name="nombre" class="form-control" maxlength="150"
                               value="<?= htmlspecialchars($med['nombre'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Laboratorio</label>
                        <input type="text" name="laboratorio" class="form-control" maxlength="100"
                               value="<?= htmlspecialchars($med['laboratorio'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Categoría</label>
                        <select name="categoria" class="form-select">
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= $c ?>" <?= $med['categoria'] === $c ? 'selected' : '' ?>>
                                    <?= $c ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Precio ($)</label>
                            <input type="number" step="0.01" min="0" name="precio" class="form-control"
                                   value="<?= htmlspecialchars($med['precio'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock</label>
                            <input type="number" min="0" name="stock" class="form-control"
                                   value="<?= htmlspecialchars($med['stock'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha de Vencimiento</label>
                        <input type="date" name="fecha_venc" class="form-control"
                               value="<?= htmlspecialchars($med['fecha_venc'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción / Monodroga</label>
                        <textarea name="descripcion" class="form-control" rows="2"
                                  maxlength="500"><?= htmlspecialchars($med['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="medicamentos.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>