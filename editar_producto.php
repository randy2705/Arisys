<?php
session_start();

// 1. SEGURIDAD: Verificar sesión
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

require_once 'config.php'; 

$producto = null;
$mensaje = "";

// -------------------------------------------------------------------------
// A. Lógica para OBTENER los datos del producto
// -------------------------------------------------------------------------
if (isset($_GET['id']) && !isset($_POST['id'])) {
    $id = (int)$_GET['id'];
    
    $sql = "SELECT id, nombre, stock, precio, moneda, activo FROM productos WHERE id = ?";
    
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) == 1) {
            $producto = mysqli_fetch_assoc($result);
        } else {
            // Si el ID no existe
            header('Location: inventario.php');
            exit;
        }
        mysqli_stmt_close($stmt);
    }
}

// -------------------------------------------------------------------------
// B. Lógica para GUARDAR los cambios (UPDATE)
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    
    $id = (int)$_POST['id'];
    $nombre = mysqli_real_escape_string($link, $_POST['nombre']);
    $stock = (int)$_POST['stock'];
    $precio = (float)$_POST['precio'];
    $moneda = mysqli_real_escape_string($link, $_POST['moneda']);
    $activo = isset($_POST['activo']) ? 1 : 0; // Checkbox

    if (empty($nombre) || $stock < 0 || $precio <= 0) {
        $mensaje = "<div class='alert alert-danger'>Todos los campos deben ser válidos.</div>";
    } else {
        
        $sql = "UPDATE productos SET nombre = ?, stock = ?, precio = ?, moneda = ?, activo = ? WHERE id = ?";
        
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "sidsii", $nombre, $stock, $precio, $moneda, $activo, $id);
            
            if (mysqli_stmt_execute($stmt)) {
                $mensaje = "<div class='alert alert-success'>Producto '$nombre' actualizado correctamente.</div>";
                // Recargar los datos del producto para mostrar la última actualización en el formulario
                // NOTA: Esto es para que al actualizar, el formulario muestre los nuevos valores.
                $producto['nombre'] = $nombre;
                $producto['stock'] = $stock;
                $producto['precio'] = $precio;
                $producto['moneda'] = $moneda;
                $producto['activo'] = $activo;
            } else {
                if (mysqli_errno($link) == 1062) {
                    $mensaje = "<div class='alert alert-warning'>El nombre del producto '$nombre' ya lo usa otro ítem.</div>";
                } else {
                    $mensaje = "<div class='alert alert-danger'>Error al actualizar: " . mysqli_error($link) . "</div>";
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Si $producto es NULL después del POST o GET (ej. si hubo un error o no se especificó ID)
if (!$producto) {
    if (isset($_POST['id'])) {
        // Si venimos de un POST fallido, reintentamos obtener los datos
        $id_post = (int)$_POST['id'];
        $sql = "SELECT id, nombre, stock, precio, moneda, activo FROM productos WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $id_post);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $producto = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        }
    }
    // Si aún es NULL (ID no válido o missing), redirigimos.
    if (!$producto) {
        mysqli_close($link);
        header('Location: inventario.php');
        exit;
    }
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Producto: <?php echo htmlspecialchars($producto['nombre']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>✏️ Editar Producto: <?php echo htmlspecialchars($producto['nombre']); ?></h2>
        <div>
            <a href="inventario.php" class="btn btn-secondary">Volver al Inventario</a>
        </div>
    </div>

    <?= $mensaje ?>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            ID de Producto: **<?php echo htmlspecialchars($producto['id']); ?>**
        </div>
        <div class="card-body">
            <form action="editar_producto.php" method="post">
                
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($producto['id']); ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nombre" class="form-label">Nombre del Producto</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="stock" class="form-label">Stock Actual</label>
                        <input type="number" class="form-control" id="stock" name="stock" min="0" 
                               value="<?php echo htmlspecialchars($producto['stock']); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="precio" class="form-label">Precio Unitario</label>
                        <input type="number" step="0.01" class="form-control" id="precio" name="precio" min="0.01" 
                               value="<?php echo htmlspecialchars($producto['precio']); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="moneda" class="form-label">Moneda (Ej: Bs)</label>
                        <input type="text" class="form-control" id="moneda" name="moneda" 
                               value="<?php echo htmlspecialchars($producto['moneda']); ?>" required>
                    </div>
                     <div class="col-md-9 d-flex align-items-end">
                         <div class="form-check form-switch pb-2">
                             <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" 
                                    <?php echo $producto['activo'] ? 'checked' : ''; ?>>
                             <label class="form-check-label" for="activo">Producto Activo (Aparece en ventas)</label>
                         </div>
                     </div>
                </div>
                <button type="submit" class="btn btn-success mt-4">Guardar Cambios</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
