<?php
// Incluir el archivo de configuración y la seguridad
require_once 'config.php';
require_once 'check_login.php'; 

$mensaje = "";
$fecha_inicio = date('Y-m-01'); // Por defecto, inicio del mes
$fecha_fin = date('Y-m-d');     // Por defecto, día actual
$ventas_historicas = [];
$total_periodo = 0;

// --- Lógica de Reporte ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fecha_inicio = trim($_POST['fecha_inicio']);
    $fecha_fin = trim($_POST['fecha_fin']);
}

// 1. Consulta para Ventas Históricas (Usa total_final)
$sql = "SELECT id, total_final, metodo_pago, fecha_venta FROM ventas 
        WHERE DATE(fecha_venta) >= ? AND DATE(fecha_venta) <= ? 
        ORDER BY fecha_venta DESC";

if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "ss", $fecha_inicio, $fecha_fin);
    if (mysqli_stmt_execute($stmt)) {
        $resultado = mysqli_stmt_get_result($stmt);
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $ventas_historicas[] = $fila;
            $total_periodo += $fila['total_final'];
        }
    } else {
        $mensaje = '<div class="alert alert-danger">Error al ejecutar la consulta: ' . mysqli_error($link) . '</div>';
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Histórico de Ventas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/darkly/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>📈 Reporte Histórico de Ventas</h2>
            <div>
                <a href="index.php" class="btn btn-secondary shadow-sm me-2">Punto de Venta</a>
                <a href="inventario.php" class="btn btn-info shadow-sm me-2">Inventario</a>
                <a href="cierre_caja.php" class="btn btn-success shadow-sm me-2">Cierre de Caja</a>
                <a href="logout.php" class="btn btn-danger shadow-sm ms-3">🚪 Cerrar Sesión</a> 
            </div>
        </div>

        <?php echo $mensaje; ?>

        <div class="card bg-secondary shadow-lg rounded-3 mb-4">
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="fecha_inicio" class="form-label">Fecha Inicial:</label>
                        <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control" value="<?php echo $fecha_inicio; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="fecha_fin" class="form-label">Fecha Final:</label>
                        <input type="date" name="fecha_fin" id="fecha_fin" class="form-control" value="<?php echo $fecha_fin; ?>" required>
                    </div>
                    <div class="col-md-4 d-grid">
                        <button type="submit" class="btn btn-primary">Buscar Reporte</button>
                    </div>
                </form>
            </div>
            <div class="card-footer">
                <h4 class="text-end text-success mb-0">TOTAL DEL PERIODO: $<?php echo number_format($total_periodo, 2); ?></h4>
            </div>
        </div>

        <div class="card bg-secondary shadow-lg rounded-3">
            <div class="card-header">Resultados del Reporte (<?php echo count($ventas_historicas); ?> ventas)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 text-white">
                        <thead>
                            <tr>
                                <th># Venta</th>
                                <th>Monto Total</th>
                                <th>Método de Pago</th>
                                <th>Fecha y Hora</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($ventas_historicas)): ?>
                                <?php foreach ($ventas_historicas as $venta): ?>
                                <tr>
                                    <td><?php echo $venta['id']; ?></td>
                                    <td class="text-success fw-bold">$<?php echo number_format($venta['total_final'], 2); ?></td>
                                    <td><span class="badge bg-<?php echo ($venta['metodo_pago'] == 'Efectivo') ? 'warning' : 'info'; ?>"><?php echo $venta['metodo_pago']; ?></span></td>
                                    <td><?php echo date('d/M/Y H:i:s', strtotime($venta['fecha_venta'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" disabled>Ver Detalle</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-white-50">No se encontraron ventas para el periodo seleccionado.</td>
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
