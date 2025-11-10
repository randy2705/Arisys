<?php
session_start();

// --- VERIFICACIÓN DE SEGURIDAD ---
if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    header('Location: login.php');
    exit;
}

// --- CONFIGURACIÓN DE ARCHIVOS ---
$file_ventas = 'registros.csv';
$ventas = [];

if (file_exists($file_ventas)) {
    $handle = fopen($file_ventas, 'r');
    if ($handle) {
        // Encabezados para el archivo de salida
        $headers = ['Fecha', 'Producto', 'Cantidad', 'Precio Unitario', 'Moneda', 'Total Venta'];
        
        // Abrir el buffer de salida y forzar la descarga del archivo CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ventas_exportadas_' . date('Ymd_His') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Escribir los encabezados
        fputcsv($output, $headers);
        
        // Escribir los datos de ventas
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) >= 4) { 
                if (count($data) == 4) $data[4] = '$'; // Asignar moneda por defecto si es un registro viejo
                
                $cantidad = (float)$data[2];
                $precio = (float)$data[3];
                $total_venta = $cantidad * $precio;
                
                $linea_exportar = [
                    $data[0], // Fecha
                    $data[1], // Producto
                    $data[2], // Cantidad
                    $data[3], // Precio Unitario
                    $data[4], // Moneda
                    number_format($total_venta, 2, '.', '') // Total Venta
                ];
                fputcsv($output, $linea_exportar);
            }
        }
        
        fclose($handle);
        fclose($output);
        exit; // Detener la ejecución después de la descarga
    }
}

// Si no hay archivo o hay un error, redirigir al dashboard
header('Location: index.php');
exit;
?>
