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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmaSystem - Caja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <style>
        .billete-card {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: box-shadow 0.15s;
        }
        .billete-card:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.10);
        }
        .billete-valor {
            background: #198754;
            color: #fff;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            min-width: 110px;
            text-align: center;
            padding: 8px 10px;
            letter-spacing: 0.5px;
        }
        .billete-label {
            color: #6c757d;
            font-size: 0.82rem;
            margin-bottom: 2px;
        }
        .billete-total {
            font-weight: 700;
            font-size: 1.05rem;
            color: #198754;
        }
        .input-cantidad {
            width: 90px;
            text-align: center;
            font-size: 1rem;
            font-weight: 600;
        }
        .resumen-card {
            background: #212529;
            color: #fff;
            border-radius: 12px;
            padding: 24px 28px;
        }
        .resumen-card .total-label {
            font-size: 0.9rem;
            color: #adb5bd;
            margin-bottom: 4px;
        }
        .resumen-card .total-monto {
            font-size: 2.2rem;
            font-weight: 700;
            letter-spacing: -1px;
        }
        .btn-pdf {
            background: #198754;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 7px 16px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-pdf:hover {
            background: #157347;
            color: #fff;
        }
        .btn-limpiar {
            background: transparent;
            border: 1px solid #adb5bd;
            color: #adb5bd;
            border-radius: 8px;
            padding: 7px 16px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
        }
        .btn-limpiar:hover {
            background: #adb5bd;
            color: #212529;
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4" style="max-width: 680px;">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Arqueo de Caja</h2>
            <span class="text-muted" style="font-size:0.9rem;" id="fechaHoy"></span>
        </div>

        <!-- Resumen total -->
        <div class="resumen-card mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="total-label">Total en caja</div>
                    <div class="total-monto" id="totalGeneral">$0,00</div>
                </div>
                <button class="btn-pdf" onclick="descargarPDF()">
                    ⬇ Descargar PDF
                </button>
            </div>
            <div class="mt-3">
                <button class="btn-limpiar" onclick="limpiarTodo()">
                    🗑 Limpiar todo
                </button>
            </div>
        </div>

        <!-- Billetes -->
        <div class="d-flex flex-column gap-3" id="contenedorBilletes"></div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const BILLETES = [20000, 10000, 5000, 2000, 1000, 500, 200, 100, 50];

        document.getElementById('fechaHoy').textContent =
            new Date().toLocaleDateString('es-AR', { weekday:'long', year:'numeric', month:'long', day:'numeric' });

        function formatPesos(n) {
            return '$' + n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function recalcular() {
            let total = 0;
            BILLETES.forEach(val => {
                const input = document.getElementById('cant_' + val);
                const cant  = parseInt(input.value) || 0;
                const subtotal = cant * val;
                total += subtotal;
                document.getElementById('sub_' + val).textContent = formatPesos(subtotal);
            });
            document.getElementById('totalGeneral').textContent = formatPesos(total);
        }

        function limpiarTodo() {
            BILLETES.forEach(val => {
                document.getElementById('cant_' + val).value = 0;
                document.getElementById('sub_' + val).textContent = '$0,00';
            });
            document.getElementById('totalGeneral').textContent = '$0,00';
        }

        function renderBilletes() {
            const contenedor = document.getElementById('contenedorBilletes');
            BILLETES.forEach(val => {
                const div = document.createElement('div');
                div.className = 'billete-card shadow-sm';
                div.innerHTML = `
                    <div class="billete-valor">$${val.toLocaleString('es-AR')}</div>
                    <div class="flex-grow-1">
                        <div class="billete-label">Cantidad de billetes</div>
                        <input
                            type="number"
                            id="cant_${val}"
                            class="form-control input-cantidad"
                            min="0"
                            value="0"
                            oninput="recalcular()"
                        >
                    </div>
                    <div class="text-end">
                        <div class="billete-label">Subtotal</div>
                        <div class="billete-total" id="sub_${val}">$0,00</div>
                    </div>
                `;
                contenedor.appendChild(div);
            });
        }

        function descargarPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            // ── Encabezado verde ──────────────────────────────────────
            doc.setFillColor(25, 135, 84);
            doc.rect(0, 0, 210, 28, 'F');

            doc.setTextColor(255, 255, 255);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(18);
            doc.text('FarmaSystem', 14, 12);

            doc.setFontSize(11);
            doc.setFont('helvetica', 'normal');
            doc.text('Arqueo de Caja', 14, 21);

            const ahora = new Date().toLocaleString('es-AR');
            doc.setFontSize(9);
            doc.setTextColor(220, 220, 220);
            doc.text('Generado: ' + ahora, 196, 21, { align: 'right' });

            // ── Tabla de billetes ─────────────────────────────────────
            const filas = [];
            let totalGeneral = 0;

            BILLETES.forEach(val => {
                const cant     = parseInt(document.getElementById('cant_' + val).value) || 0;
                const subtotal = cant * val;
                totalGeneral  += subtotal;

                filas.push([
                    '$' + val.toLocaleString('es-AR'),
                    cant.toString(),
                    '$' + subtotal.toLocaleString('es-AR', { minimumFractionDigits: 2 })
                ]);
            });

            doc.autoTable({
                startY: 34,
                head: [['Billete', 'Cantidad', 'Subtotal']],
                body: filas,
                headStyles: {
                    fillColor: [33, 37, 41],
                    textColor: 255,
                    fontStyle: 'bold',
                    fontSize: 10,
                    halign: 'center',
                },
                bodyStyles: {
                    fontSize: 10,
                    textColor: [33, 37, 41],
                    halign: 'center',
                },
                columnStyles: {
                    0: { fontStyle: 'bold', halign: 'left' },
                    2: { textColor: [25, 135, 84], fontStyle: 'bold', halign: 'right' },
                },
                alternateRowStyles: {
                    fillColor: [248, 249, 250],
                },
                didParseCell: function(data) {
                    // Resaltar subtotales en 0 en gris
                    if (data.section === 'body' && data.column.index === 2) {
                        const raw = data.row.raw[2];
                        if (raw === '$0,00' || raw === '$0.00') {
                            data.cell.styles.textColor = [173, 181, 189];
                        }
                    }
                },
                margin: { left: 14, right: 14 },
                tableLineColor: [222, 226, 230],
                tableLineWidth: 0.1,
            });

            // ── Bloque TOTAL ──────────────────────────────────────────
            const finalY = doc.lastAutoTable.finalY + 10;
            const totalStr = '$' + totalGeneral.toLocaleString('es-AR', { minimumFractionDigits: 2 });

            // Fondo oscuro para el total
            doc.setFillColor(33, 37, 41);
            doc.roundedRect(14, finalY, 182, 28, 4, 4, 'F');

            doc.setTextColor(173, 181, 189);
            doc.setFontSize(9);
            doc.setFont('helvetica', 'normal');
            doc.text('TOTAL EN CAJA', 105, finalY + 9, { align: 'center' });

            doc.setTextColor(255, 255, 255);
            doc.setFontSize(22);
            doc.setFont('helvetica', 'bold');
            doc.text(totalStr, 105, finalY + 22, { align: 'center' });

            // ── Pie de página ─────────────────────────────────────────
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

            doc.save('arqueo_caja_farmasystem.pdf');
        }

        renderBilletes();
    </script>
</body>
</html>