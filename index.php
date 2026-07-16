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

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

require 'conexion.php';

$totalMedicamentos = 0;
$totalVentas       = 0;
$stockBajo         = 0;

$queries = [
    'totalMedicamentos' => "SELECT COUNT(*) AS total FROM medicamentos",
    'totalVentas'       => "SELECT COUNT(*) AS total FROM ventas WHERE DATE(fecha_venta) = CURDATE()",
    'stockBajo'         => "SELECT COUNT(*) AS total FROM medicamentos WHERE stock < 5",
];

foreach ($queries as $key => $sql) {
    $res = $conn->query($sql);
    if ($res) {
        $$key = (int) $res->fetch_assoc()['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FarmaSystem</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

<?php include 'navbar.php'; ?>

<div class="container mt-4">

    <h2 class="mb-4">
        Bienvenido, <?= htmlspecialchars($_SESSION['nombre'], ENT_QUOTES, 'UTF-8') ?>
    </h2>

    <div class="row g-3">

        <div class="col-md-4">
            <div class="card text-white bg-primary shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <h5 class="card-title">Total Medicamentos</h5>
                    <h2 class="card-text fw-bold"><?= $totalMedicamentos ?></h2>
                    <a href="medicamentos.php" class="text-white text-decoration-none small mt-2">
                        Ver detalle →
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-success shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <h5 class="card-title">Ventas de Hoy</h5>
                    <h2 class="card-text fw-bold"><?= $totalVentas ?></h2>
                    <a href="ventas.php" class="text-white text-decoration-none small mt-2">
                        Ver detalle →
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-danger shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <h5 class="card-title">Usuarios</h5>
                    <h2 class="card-text fw-bold"><?= $totalUsuarios ?></h2>
                    <a href="usuarios.php" class="text-white text-decoration-none small mt-2">
                        Ver detalle →
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-info shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <h5 class="card-title">Caja</h5>
                    <h2 class="card-text fw-bold"><?= $totalCaja ?></h2>
                    <a href="caja.php" class="text-white text-decoration-none small mt-2">
                        Ver detalle →
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white shadow-sm h-100 <?= $stockBajo > 0 ? 'bg-danger' : 'bg-secondary' ?>">
                <div class="card-body d-flex flex-column justify-content-between">
                    <h5 class="card-title">Stock Bajo</h5>
                    <h2 class="card-text fw-bold"><?= $stockBajo ?></h2>
                    <?php if ($stockBajo > 0): ?>
                        <a href="medicamentos.php?filtro=stock_bajo" class="text-white text-decoration-none small mt-2">
                            Ver medicamentos críticos →
                        </a>
                    <?php else: ?>
                        <span class="small mt-2">Todo el stock en orden ✓</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>