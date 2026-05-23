<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {

    /* ============================
       1. INGRESOS HOY
    ============================= */
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(monto_total),0) AS total
        FROM pagos
        WHERE DATE(fecha_pago) = CURDATE()
          AND estado_pago = 'completado'
    ");
    $ingresos_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    /* ============================
       2. PAGOS PENDIENTES
    ============================= */
    $stmt = $pdo->query("
        SELECT COUNT(*) AS total
        FROM pagos
        WHERE estado_pago = 'pendiente'
    ");
    $pendientes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    /* ============================
       3. MÉTODO DE PAGO MÁS USADO
    ============================= */
    $stmt = $pdo->query("
        SELECT metodo_pago, COUNT(*) AS total
        FROM pagos
        GROUP BY metodo_pago
        ORDER BY total DESC
        LIMIT 1
    ");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $metodo_popular = $row ? $row['metodo_pago'] : '-';

    /* ============================
       4. HISTORIAL DE PAGOS
    ============================= */
    $stmt = $pdo->query("
        SELECT
            p.id_pago,
            p.id_solicitud,
            u.nombre_completo AS usuario,
            p.monto_total,
            p.metodo_pago,
            p.fecha_pago,
            p.estado_pago
        FROM pagos p
        LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
        ORDER BY p.fecha_pago DESC
        LIMIT 200
    ");

    $historial = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'          => true,
        'ingresos_hoy'     => $ingresos_hoy,
        'pendientes'       => $pendientes,
        'metodo_popular'   => $metodo_popular,
        'historial'        => $historial
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar pagos: ' . $e->getMessage()
    ]);
}
?>