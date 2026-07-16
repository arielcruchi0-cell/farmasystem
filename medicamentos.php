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

// Buscar medicamentos con filtro opcional
$filtro = $_GET['filtro'] ?? '';
$buscar = trim($_GET['buscar'] ?? '');
$msg    = $_GET['msg'] ?? '';

$where = '1=1';
if ($filtro === 'stock_bajo') {
    $where = 'stock < 5';
}
if ($buscar !== '') {
    $buscarEsc = $conn->real_escape_string($buscar);
    $where .= " AND (nombre LIKE '%$buscarEsc%' OR laboratorio LIKE '%$buscarEsc%')";
}

$result = $conn->query("SELECT * FROM medicamentos WHERE $where ORDER BY nombre");
$meds   = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Medicamentos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">

        <?php if ($msg === 'agregado'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                Medicamento agregado correctamente.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($msg === 'editado'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                Medicamento actualizado correctamente.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($msg === 'eliminado'): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                Medicamento eliminado.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Medicamentos</h2>
            <div class="d-flex gap-2">
                <button onclick="descargarPDF()" class="btn btn-outline-dark">
                    ⬇ Descargar PDF
                </button>
                <?php if (in_array($_SESSION['rol'], ['admin', 'cajero'])): ?>
                    <a href="agregar_med.php" class="btn btn-success">+ Agregar</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Buscador -->
        <form method="GET" action="medicamentos.php" class="row g-2 mb-3">
            <div class="col-md-8">
                <input type="text" name="buscar" class="form-control"
                       placeholder="Buscar por nombre o laboratorio..."
                       value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Buscar</button>
            </div>
            <div class="col-md-2">
                <a href="medicamentos.php" class="btn btn-secondary w-100">Limpiar</a>
            </div>
        </form>

        <!-- Tabla -->
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0" id="tablaMedicamentos">
                        <thead class="table-dark">
                            <tr>
                                <th>Nombre</th>
                                <th>Laboratorio</th>
                                <th>Categoría</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Vencimiento</th>
                                <?php if (in_array($_SESSION['rol'], ['admin', 'cajero'])): ?>
                                    <th>Acciones</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($meds)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted p-3">
                                        No se encontraron medicamentos.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($meds as $m): ?>
                                <tr class="<?= $m['stock'] < 5 ? 'table-danger' : '' ?>">
                                    <td><?= htmlspecialchars($m['nombre'],      ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($m['laboratorio'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($m['categoria'],   ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>$<?= number_format((float)$m['precio'], 2) ?></td>
                                    <td>
                                        <span class="badge <?= $m['stock'] < 5 ? 'bg-danger' : 'bg-success' ?>">
                                            <?= (int)$m['stock'] ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($m['fecha_venc'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php if (in_array($_SESSION['rol'], ['admin', 'cajero'])): ?>
                                        <td>
                                            <a href="editar_med.php?id=<?= (int)$m['id_medicamento'] ?>"
                                               class="btn btn-warning btn-sm">Editar</a>
                                            <a href="eliminar_med.php?id=<?= (int)$m['id_medicamento'] ?>"
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('¿Eliminar este medicamento?')">Eliminar</a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    function descargarPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        // Encabezado verde oscuro (mismo color que la navbar de FarmaSystem)
        doc.setFillColor(25, 135, 84);
        doc.rect(0, 0, 210, 28, 'F');

        doc.setTextColor(255, 255, 255);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(18);
        doc.text('FarmaSystem', 14, 12);

        doc.setFontSize(11);
        doc.setFont('helvetica', 'normal');
        doc.text('Listado de Medicamentos', 14, 21);

        // Fecha de generación
        const ahora = new Date().toLocaleString('es-AR');
        doc.setFontSize(9);
        doc.setTextColor(220, 220, 220);
        doc.text('Generado: ' + ahora, 210 - 14, 21, { align: 'right' });

        // Recolectar datos de la tabla HTML (solo las primeras 6 columnas, sin Acciones)
        const filas = [];
        document.querySelectorAll('#tablaMedicamentos tbody tr').forEach(tr => {
            const celdas = tr.querySelectorAll('td');
            if (celdas.length === 0) return;
            filas.push([
                celdas[0].innerText.trim(),
                celdas[1].innerText.trim(),
                celdas[2].innerText.trim(),
                celdas[3].innerText.trim(),
                celdas[4].innerText.trim(),
                celdas[5].innerText.trim(),
            ]);
        });

        // Tabla con autoTable
        doc.autoTable({
            startY: 34,
            head: [['Nombre', 'Laboratorio', 'Categoría', 'Precio', 'Stock', 'Vencimiento']],
            body: filas,
            headStyles: {
                fillColor: [33, 37, 41],
                textColor: 255,
                fontStyle: 'bold',
                fontSize: 9,
            },
            bodyStyles: {
                fontSize: 8,
                textColor: [33, 37, 41],
            },
            alternateRowStyles: {
                fillColor: [248, 249, 250],
            },
            didParseCell: function (data) {
                // Resaltar filas con stock bajo en rojo
                if (data.section === 'body') {
                    const stock = parseInt(data.row.raw[4]);
                    if (!isNaN(stock) && stock < 5) {
                        data.cell.styles.textColor = [220, 53, 69];
                        data.cell.styles.fontStyle = 'bold';
                    }
                }
            },
            margin: { left: 14, right: 14 },
            tableLineColor: [222, 226, 230],
            tableLineWidth: 0.1,
        });

        // Pie de página con número de páginas
        const pageCount = doc.internal.getNumberOfPages();
        for (let i = 1; i <= pageCount; i++) {
            doc.setPage(i);
            doc.setFontSize(8);
            doc.setTextColor(150);
            doc.text(
                'Página ' + i + ' de ' + pageCount,
                105, doc.internal.pageSize.height - 8,
                { align: 'center' }
            );
        }

        doc.save('medicamentos_farmasystem.pdf');
    }
    </script>

</body>
</html>