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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id_user = (int)$_SESSION['id'];
$msg     = '';
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg     = 'Token inválido. Recargue la página.';
        $msgType = 'danger';
    }

    if (!$msg) {
        $id_med = (int)($_POST['id_medicamento'] ?? 0);
        $cant   = (int)($_POST['cantidad']       ?? 0);

        if ($id_med <= 0 || $cant <= 0) {
            $msg     = 'Seleccioná un medicamento e ingresá una cantidad válida.';
            $msgType = 'danger';
        }
    }

    if (!$msg) {
        $stmt = $conn->prepare(
            'SELECT precio, stock FROM medicamentos WHERE id_medicamento = ? FOR UPDATE'
        );
        $stmt->bind_param('i', $id_med);
        $stmt->execute();
        $med = $stmt->get_result()->fetch_assoc();

        if (!$med) {
            $msg     = 'Medicamento no encontrado.';
            $msgType = 'danger';
        } elseif ($med['stock'] < $cant) {
            $msg     = 'Stock insuficiente. Disponible: ' . (int)$med['stock'] . ' unidades.';
            $msgType = 'warning';
        } else {
            $precio = (float)$med['precio'];
            $total  = $precio * $cant;

            $conn->begin_transaction();
            try {
                $stmtV = $conn->prepare(
                    'INSERT INTO ventas (id_usuario, id_medicamento, cantidad, precio_unit, total)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmtV->bind_param('iiidd', $id_user, $id_med, $cant, $precio, $total);
                $stmtV->execute();

                $stmtU = $conn->prepare(
                    'UPDATE medicamentos SET stock = stock - ? WHERE id_medicamento = ?'
                );
                $stmtU->bind_param('ii', $cant, $id_med);
                $stmtU->execute();

                $conn->commit();
                $msg     = 'Venta registrada. Total: $' . number_format($total, 2);
                $msgType = 'success';
            } catch (Exception $e) {
                $conn->rollback();
                error_log('Error en venta: ' . $e->getMessage());
                $msg     = 'Error al procesar la venta. Intente nuevamente.';
                $msgType = 'danger';
            }
        }
    }
}

$result_meds = $conn->query(
    'SELECT id_medicamento, nombre, precio, stock
     FROM medicamentos WHERE stock > 0 ORDER BY nombre'
);
$meds = ($result_meds) ? $result_meds->fetch_all(MYSQLI_ASSOC) : [];

$result_ventas = $conn->query(
    'SELECT v.*, m.nombre AS med, u.nombre AS cajero
     FROM ventas v
     LEFT JOIN medicamentos m ON v.id_medicamento = m.id_medicamento
     LEFT JOIN usuarios u     ON v.id_usuario     = u.id_usuario
     ORDER BY v.fecha_venta DESC
     LIMIT 10'
);
$ventas = ($result_ventas) ? $result_ventas->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Ventas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">

            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h4 class="card-title mb-3">Nueva Venta</h4>

                        <?php if ($msg): ?>
                            <div class="alert alert-<?= $msgType ?> py-2 text-center">
                                <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="ventas.php">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                            <div class="mb-3">
                                <label class="form-label">Medicamento</label>
                                <select name="id_medicamento" class="form-select" required>
                                    <option value="">-- Seleccionar --</option>
                                    <?php foreach ($meds as $m): ?>
                                        <option value="<?= (int)$m['id_medicamento'] ?>">
                                            <?= htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            (Disp: <?= (int)$m['stock'] ?> | $<?= number_format((float)$m['precio'], 2) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Cantidad</label>
                                <input type="number" name="cantidad" min="1" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Registrar Venta</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h4 class="card-title mb-3">Últimos Movimientos</h4>
                        <div class="table-responsive">
                            <table class="table table-striped table-sm mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Medicamento</th>
                                        <th>Cant.</th>
                                        <th>Total</th>
                                        <th>Cajero</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ventas)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted p-2">
                                                Sin registros en este momento.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($ventas as $v): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($v['med']    ?? 'No disponible', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= (int)$v['cantidad'] ?></td>
                                            <td><strong>$<?= number_format((float)$v['total'], 2) ?></strong></td>
                                            <td><?= htmlspecialchars($v['cajero'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($v['fecha_venta'], ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</body>
</html>