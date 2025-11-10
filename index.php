<?php
// Incluir el archivo de configuración y la seguridad
require_once 'config.php';
require_once 'check_login.php'; 

// Inicializar variables
$total_venta = 0;
$mensaje = "";
$productos = [];
$venta_detalle = [];

// --- Lógica de Venta ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    if (isset($_POST['agregar_producto'])) {
        $producto_id = $_POST['producto_id'];
        $cantidad = $_POST['cantidad'];

        // CORRECCIÓN: Usando 'precio'
        $sql_prod = "SELECT nombre, precio, stock FROM productos WHERE id = ?"; 
        if ($stmt = mysqli_prepare($link, $sql_prod)) {
            mysqli_stmt_bind_param($stmt, "i", $producto_id);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_bind_result($stmt, $nombre, $precio, $stock);
                if (mysqli_stmt_fetch($stmt) && $cantidad > 0 && $cantidad <= $stock) {
                    
                    if (!isset($_SESSION['carrito'])) {
                        $_SESSION['carrito'] = [];
                    }

                    if (isset($_SESSION['carrito'][$producto_id])) {
                        // Comprobar que la nueva cantidad no exceda el stock total
                        $nueva_cantidad = $_SESSION['carrito'][$producto_id]['cantidad'] + $cantidad;
                        if ($nueva_cantidad <= $stock) {
                            $_SESSION['carrito'][$producto_id]['cantidad'] = $nueva_cantidad;
                        } else {
                            $mensaje = '<div class="alert alert-warning">No se puede agregar más. Solo quedan ' . $stock . ' unidades en stock.</div>';
                        }
                    } else {
                        $_SESSION['carrito'][$producto_id] = [
                            'id' => $producto_id,
                            'nombre' => $nombre,
                            'precio' => $precio,
                            'cantidad' => $cantidad
                        ];
                    }

                } else {
                    $mensaje = '<div class="alert alert-warning">Stock insuficiente o ID de producto no válido.</div>';
                }
            }
            mysqli_stmt_close($stmt);
        } else {
            $mensaje = '<div class="alert alert-danger">Error de consulta: ' . mysqli_error($link) . '</div>';
        }
    }
    
    if (isset($_POST['finalizar_venta'])) {
        if (empty($_SESSION['carrito'])) {
            $mensaje = '<div class="alert alert-danger">El carrito está vacío. Agregue productos antes de finalizar la venta.</div>';
        } else {
            $metodo_pago = $_POST['metodo_pago'];
            $total_final = $_POST['total_final'];

            // Iniciar transacción
            mysqli_begin_transaction($link);
            $success = true;

            // 1. Insertar la Venta (Usa total_final)
            $sql_venta = "INSERT INTO ventas (total_final, metodo_pago, fecha_venta) VALUES (?, ?, NOW())";
            if ($stmt_venta = mysqli_prepare($link, $sql_venta)) {
                mysqli_stmt_bind_param($stmt_venta, "ds", $total_final, $metodo_pago);
                if (!mysqli_stmt_execute($stmt_venta)) {
                    $success = false;
                }
                $venta_id = mysqli_insert_id($link);
                mysqli_stmt_close($stmt_venta);
            } else {
                $success = false;
            }

            // 2. Insertar Detalle de Venta y Actualizar Stock
            if ($success) {
                $sql_detalle = "INSERT INTO detalle_venta (venta_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)";
                $sql_stock = "UPDATE productos SET stock = stock - ? WHERE id = ?";
                
                foreach ($_SESSION['carrito'] as $item) {
                    // Inserción de detalle
                    if ($stmt_detalle = mysqli_prepare($link, $sql_detalle)) {
                        mysqli_stmt_bind_param($stmt_detalle, "iidd", $venta_id, $item['id'], $item['cantidad'], $item['precio']);
                        if (!mysqli_stmt_execute($stmt_detalle)) {
                            $success = false;
                        }
                        mysqli_stmt_close($stmt_detalle);
                    } else {
                        $success = false;
                    }

                    // Actualización de stock
                    if ($stmt_stock = mysqli_prepare($link, $sql_stock)) {
                        mysqli_stmt_bind_param($stmt_stock, "ii", $item['cantidad'], $item['id']);
                        if (!mysqli_stmt_execute($stmt_stock)) {
                            $success = false;
                        }
                        mysqli_stmt_close($stmt_stock);
                    } else {
                        $success = false;
                    }

                    if (!$success) break;
                }
            }

            // 3. Confirmar o Revertir Transacción
            if ($success) {
                mysqli_commit($link);
                unset($_SESSION['carrito']); // Vaciar carrito
                $mensaje = '<div class="alert alert-success">Venta #' . $venta_id . ' registrada exitosamente.</div>';
            } else {
                mysqli_rollback($link);
                $mensaje = '<div class="alert alert-danger">Error al registrar la venta. Transacción revertida.</div>';
            }
        }
    }

    if (isset($_POST['vaciar_carrito'])) {
        unset($_SESSION['carrito']);
        $mensaje = '<div class="alert alert-warning">Carrito vaciado.</div>';
    }
}
// --- Fin Lógica de Venta ---

// Consulta de Productos (para el formulario)
$resultado_productos = mysqli_query($link, "SELECT id, nombre, precio, stock FROM productos WHERE stock > 0 ORDER BY nombre"); 

if ($resultado_productos) {
    while ($fila = mysqli_fetch_assoc($resultado_productos)) {
        $productos[] = $fila;
    }
}

// --- Calcular Totales del Carrito ---
if (isset($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $total_venta += ($item['precio'] * $item['cantidad']);
    }
}

// Consulta para Totales Globales (usa total_final)
$sql_cards = "SELECT 
    (SELECT COUNT(*) FROM productos) AS TotalProductos,
    (SELECT SUM(total_final) FROM ventas WHERE DATE(fecha_venta) = CURDATE()) AS VentaDia,
    (SELECT COUNT(DISTINCT id) FROM ventas WHERE DATE(fecha_venta) = CURDATE()) AS TransaccionesDia";
    
$resultado_cards = mysqli_query($link, $sql_cards);
$cards = mysqli_fetch_assoc($resultado_cards);

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Punto de Venta POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/darkly/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>📦 Punto de Venta</h2>
            <div>
                <a href="inventario.php" class="btn btn-info shadow-sm me-2">Inventario</a>
                <a href="reportes.php" class="btn btn-warning shadow-sm me-2">Reporte Histórico</a>
                <a href="cierre_caja.php" class="btn btn-success shadow-sm me-2">Cierre de Caja</a>
                <a href="logout.php" class="btn btn-danger shadow-sm ms-3">🚪 Cerrar Sesión</a> 
            </div>
        </div>

        <?php echo $mensaje; ?>

        <div class="row mb-5">
            <div class="col-md-4">
                <div class="card text-white bg-primary mb-3 shadow-lg rounded-3">
                    <div class="card-header">Venta del Día</div>
                    <div class="card-body">
                        <h4 class="card-title">$ <?php echo number_format($cards['VentaDia'] ?? 0, 2); ?></h4>
                        <p class="card-text">Total de ingresos hoy.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success mb-3 shadow-lg rounded-3">
                    <div class="card-header">Productos en Stock</div>
                    <div class="card-body">
                        <h4 class="card-title"><?php echo $cards['TotalProductos'] ?? 0; ?></h4>
                        <p class="card-text">Total de artículos diferentes en inventario.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-info mb-3 shadow-lg rounded-3">
                    <div class="card-header">Transacciones Hoy</div>
                    <div class="card-body">
                        <h4 class="card-title"><?php echo $cards['TransaccionesDia'] ?? 0; ?></h4>
                        <p class="card-text">Número de ventas registradas hoy.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-5">
                <div class="card bg-secondary shadow-lg rounded-3">
                    <div class="card-header">🛒 Añadir al Carrito</div>
                    <div class="card-body">
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                            <div class="mb-3">
                                <label for="producto_id" class="form-label">Producto / Repuesto:</label>
                                <select name="producto_id" id="producto_id" class="form-select" required>
                                    <option value="">Seleccione un producto...</option>
                                    <?php foreach ($productos as $p): ?>
                                        <option value="<?php echo $p['id']; ?>" data-stock="<?php echo $p['stock']; ?>">
                                            <?php echo htmlspecialchars($p['nombre']); ?> ($<?php echo number_format($p['precio'], 2); ?>) - Stock: <?php echo $p['stock']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="cantidad" class="form-label">Cantidad:</label>
                                <input type="number" name="cantidad" id="cantidad" class="form-control" value="1" min="1" required>
                            </div>
                            <button type="submit" name="agregar_producto" class="btn btn-primary w-100">Agregar al Carrito</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card bg-secondary shadow-lg rounded-3">
                    <div class="card-header d-flex justify-content-between">
                        <span>💰 Resumen de la Venta</span>
                        <form method="post" onsubmit="return confirm('¿Está seguro de vaciar el carrito?');">
                            <button type="submit" name="vaciar_carrito" class="btn btn-sm btn-outline-warning">Vaciar Carrito</button>
                        </form>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php if (isset($_SESSION['carrito']) && !empty($_SESSION['carrito'])): ?>
                                <?php foreach ($_SESSION['carrito'] as $item): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center bg-secondary text-white border-top">
                                        <div>
                                            <?php echo htmlspecialchars($item['nombre']); ?> 
                                            <span class="badge bg-primary rounded-pill"><?php echo $item['cantidad']; ?></span> x $<?php echo number_format($item['precio'], 2); ?>
                                        </div>
                                        <strong>$<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="list-group-item text-center bg-secondary text-white-50">Carrito vacío</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="card-footer">
                        <h4 class="text-end text-success">TOTAL: $<?php echo number_format($total_venta, 2); ?></h4>
                        
                        <?php if ($total_venta > 0): ?>
                            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                                <input type="hidden" name="total_final" value="<?php echo $total_venta; ?>">
                                <div class="mb-3">
                                    <label for="metodo_pago" class="form-label">Método de Pago:</label>
                                    <select name="metodo_pago" id="metodo_pago" class="form-select" required>
                                        <option value="Efectivo">Efectivo</option>
                                        <option value="Tarjeta">Tarjeta</option>
                                        <option value="Transferencia">Transferencia</option>
                                    </select>
                                </div>
                                <button type="submit" name="finalizar_venta" class="btn btn-success w-100 btn-lg">FINALIZAR VENTA</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</body>
</html>
