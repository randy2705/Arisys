<?php
// Incluir el archivo de configuración y la seguridad
require_once 'config.php';
require_once 'check_login.php'; 

$productos = [];
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $mensaje = '<div class="alert alert-info">La lógica de gestión de productos debe ser implementada aquí.</div>';
}

// CORRECCIÓN: Usando 'precio' y eliminando 'precio_compra'
$sql = "SELECT id, nombre, precio, stock FROM productos ORDER BY nombre ASC"; 
$resultado = mysqli_query($link, $sql);

if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $productos[] = $fila;
    }
} else {
    $mensaje = '<div class="alert alert-danger">Error al consultar la base de datos: ' . mysqli_error($link) . '</div>';
}

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario y Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/darkly/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>📦 Gestión de Inventario y Stock</h2>
            <div>
                <a href="index.php" class="btn btn-secondary shadow-sm me-2">Punto de Venta</a>
                <a href="reportes.php" class="btn btn-warning shadow-sm me-2">Reporte Histórico</a>
                <a href="cierre_caja.php" class="btn btn-success shadow-sm me-2">Cierre de Caja</a>
                <a href="logout.php" class="btn btn-danger shadow-sm ms-3">🚪 Cerrar Sesión</a> 
            </div>
        </div>

        <?php echo $mensaje; ?>

        <div class="mb-4">
            <button class="btn btn-primary" disabled>+ Añadir Nuevo Producto (Requiere Modal)</button>
            <button class="btn btn-info" disabled>Generar Reporte de Stock</button>
        </div>

        <div class="card bg-secondary shadow-lg rounded-3">
            <div class="card-header">Listado de Productos (Total: <?php echo count($productos); ?>)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 text-white">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Precio Único</th> 
                                <th>Stock Actual</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($productos)): ?>
                                <?php foreach ($productos as $producto): ?>
                                <tr>
                                    <td><?php echo $producto['id']; ?></td>
                                    <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                    <td class="text-success fw-bold">$<?php echo number_format($producto['precio'], 2); ?></td> 
                                    <td>
                                        <span class="badge bg-<?php echo ($producto['stock'] < 10) ? 'danger' : 'primary'; ?>">
                                            <?php echo $producto['stock']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" disabled>Editar</button>
                                        <button class="btn btn-sm btn-danger" disabled>Eliminar</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-white-50">No hay productos en el inventario.</td>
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
