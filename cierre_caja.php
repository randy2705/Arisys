<?php
// Incluir el archivo de configuración y la seguridad
require_once 'config.php';
require_once 'check_login.php'; 

$mensaje = "";
$fecha_reporte = date('Y-m-d'); 
$detalle_cierre = [];

// --- LÓGICA DE EXPORTACIÓN A CSV (COLOCADA PRIMERO) ---
if (isset($_GET['action']) && $_GET['action'] == 'export_csv') {
    $fecha_actual = date('Y-m-d');
    
    // Consulta SQL completa para el reporte de cierre (Usa total_final)
    $sql_csv = "SELECT 
                    v.id AS VentaID,
                    v.total_final AS Total,
                    v.metodo_pago AS Metodo,
                    v.fecha_venta AS Fecha,
                    p.nombre AS Producto,
                    dv.cantidad AS Cantidad,
                    dv.precio_unitario AS PrecioUnitario
                FROM ventas v
                JOIN detalle_venta dv ON v.id = dv.venta_id
                JOIN productos p ON dv.producto_id = p.id
                WHERE DATE(v.fecha_venta) = CURDATE()
                ORDER BY v.id DESC";

    $resultado_csv = mysqli_query($link, $sql_csv);

    if ($resultado_csv) {
        // Configurar encabezados HTTP para la descarga
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Reporte_Cierre_Caja_' . $fecha_actual . '.csv"');

        $output = fopen('php://output', 'w');
        
        fputcsv($output, array('Venta ID', 'Total Venta', 'Metodo Pago', 'Fecha', 'Producto', 'Cantidad', 'Precio Unitario'));
        
        while ($fila = mysqli_fetch_assoc($resultado_csv)) {
            fputcsv($output, $fila);
        }

        fclose($output);
        exit;
    } else {
        $mensaje = "<div class='alert alert-danger'>Error al generar el CSV: " . mysqli_error($link) . "</div>";
    }
}
// --- FIN LÓGICA DE EXPORTACIÓN ---


// --- LÓGICA DE CONSULTA PARA MOSTRAR EN PANTALLA (Usa total_final) ---
$sql_totales = "SELECT 
    SUM(total_final) AS TotalVendido,
    SUM(CASE WHEN metodo_pago = 'Efectivo' THEN total_final ELSE 0 END) AS TotalEfectivo,
    SUM(CASE WHEN metodo_pago = 'Tarjeta' THEN total_final ELSE 0 END) AS TotalTarjeta,
    SUM(CASE WHEN metodo_pago = 'Transferencia' THEN total_final ELSE 0 END) AS TotalTransferencia,
    COUNT(*) AS NumVentas
FROM ventas 
WHERE DATE(fecha_venta) = ?";

$totales = ['TotalVendido' => 0, 'TotalEfectivo' => 0, 'TotalTarjeta' => 0, 'TotalTransferencia' => 0, 'NumVentas' => 0];

if ($stmt_totales = mysqli_prepare($link, $sql_totales)) {
    mysqli_stmt_bind_param($stmt_totales, "s", $fecha_reporte);
    if (mysqli_stmt_execute($stmt_totales)) {
        $resultado_totales = mysqli_stmt_get_result($stmt_totales);
        $totales = mysqli_fetch_assoc($resultado_totales) ?: $totales;
    }
    mysqli_stmt_close($stmt_totales);
}

// 2. Detalle de Ventas (Tabla)
$sql_detalle = "SELECT id, total_final, metodo_pago, fecha_venta FROM ventas WHERE DATE(fecha_venta) = ? ORDER BY id DESC";

if ($stmt_detalle = mysqli_prepare($link, $sql_detalle)) {
    mysqli_stmt_bind_param($stmt_detalle, "s", $fecha_reporte);
    if (mysqli_stmt_execute($stmt_detalle)) {
        $resultado_detalle = mysqli_stmt_get_result($stmt_detalle);
        while ($fila = mysqli_fetch_assoc($resultado_detalle)) {
            $detalle_cierre[] = $fila;
        }
    }
    mysqli_stmt_close($stmt_detalle);
}

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cierre de Caja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/darkly/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>💵 Cierre de Caja (Reporte Diario - <?php echo $fecha_reporte; ?>)</h2>
            <div>
                <a href="cierre_caja.php?action=export_csv" class="btn btn-success shadow-sm ms-3">📄 Exportar a CSV</a>
                <button onclick="window.print()" class="btn btn-primary shadow-sm ms-1">🖨️ Imprimir Reporte</button> 
                <a href="index.php" class="btn btn-secondary shadow-sm ms-1">Volver a Venta</a>
                <a href="logout.php" class="btn btn-danger shadow-sm ms-3">🚪 Cerrar Sesión</a>
            </div>
        </div>

        <?php echo $mensaje; ?>
        
        <div class="row mb-5">
            <div class="col-md-3">
                <div class="card text-white bg-success mb-3 shadow-lg rounded-3">
                    <div class="card-header">Venta Total del Día</div>
                    <div class="card-body">
                        <h4 class="card-title">$ <?php echo number_format($totales['TotalVendido'] ?? 0, 2); ?></h4>
                        <p class="card-text">Total de ingresos brutos.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-primary mb-3 shadow-lg rounded-3">
                    <div class="card-header">Efectivo</div>
                    <div class="card-body">
                        <h4 class="card-title">$ <?php echo number_format($totales['TotalEfectivo'] ?? 0, 2); ?></h4>
                        <p class="card-text">Ingresos solo en efectivo.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-info mb-3 shadow-lg rounded-3">
                    <div class="card-header">Tarjeta/Transferencia</div>
                    <div class="card-body">
                        <h4 class="card-title">$ <?php echo number_format(($totales['TotalTarjeta'] + $totales['TotalTransferencia']) ?? 0, 2); ?></h4>
                        <p class="card-text">Total de transacciones digitales.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-secondary mb-3 shadow-lg rounded-3">
                    <div class="card-header">N° de Ventas</div>
                    <div class="card-body">
                        <h4 class="card-title"><?php echo $totales['NumVentas'] ?? 0; ?></h4>
                        <p class="card-text">Número de tickets emitidos hoy.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card bg-secondary shadow-lg rounded-3">
            <div class="card-header">Detalle de Transacciones</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 text-white">
                        <thead>
                            <tr>
                                <th># Venta</th>
                                <th>Monto Total</th>
                                <th>Método de Pago</th>
                                <th>Hora</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($detalle_cierre)): ?>
                                <?php foreach ($detalle_cierre as $venta): ?>
                                <tr>
                                    <td><?php echo $venta['id']; ?></td>
                                    <td class="text-success fw-bold">$<?php echo number_format($venta['total_final'], 2); ?></td>
                                    <td><span class="badge bg-<?php echo ($venta['metodo_pago'] == 'Efectivo') ? 'warning' : 'info'; ?>"><?php echo $venta['metodo_pago']; ?></span></td>
                                    <td><?php echo date('H:i:s', strtotime($venta['fecha_venta'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-white-50">No se encontraron ventas registradas para hoy (<?php echo $fecha_reporte; ?>).</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</body>
</html>
