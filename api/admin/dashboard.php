<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {

    /* =====================================
       1. ESTADÍSTICAS GENERALES
    ====================================== */
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) AS total_solicitudes,
            SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) AS completadas
        FROM solicitudes
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $total = max(1, (int)$stats['total_solicitudes']);
    $stats['tasa_exito'] = round(((int)$stats['completadas'] * 100) / $total, 2);

    /* =====================================
       2. INGRESOS (usando monto_total)
    ====================================== */
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(monto_total),0) AS ingresos
        FROM pagos
        WHERE estado_pago = 'completado'
    ");
    $stats['ingresos'] = $stmt->fetch(PDO::FETCH_ASSOC)['ingresos'];

    /* =====================================
       3. AMBULANCIAS ACTIVAS
    ====================================== */
    $stmt = $pdo->query("
        SELECT COUNT(*) AS total
        FROM ambulancias
        WHERE COALESCE(disponible,0) = 1
          AND (estado = 'activo' OR estado IS NULL)
    ");
    $stats['ambulancias_activas'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];

    /* =====================================
       4. PERSONAL DISPONIBLE
    ====================================== */

    $stmt = $pdo->query("
        SELECT
          (SELECT COUNT(*) FROM conductores WHERE COALESCE(disponible,0)=1) AS c,
          (SELECT COUNT(*) FROM paramedicos WHERE COALESCE(disponible,0)=1) AS p
    ");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $stats['personal_disponible'] = (int)$row['c'] + (int)$row['p'];

    /* =====================================
       5. TIEMPO PROMEDIO Y CALIFICACIÓN
          (Simulado por ahora)
    ====================================== */
    $stats['tiempo_promedio'] = 15;
    $stats['calificacion'] = 4.5;

    /* =====================================
       6. GRÁFICO ÚLTIMOS 7 DÍAS
    ====================================== */
    $stmt = $pdo->query("
        SELECT DATE(fecha_solicitud) AS fecha, COUNT(*) AS total
        FROM solicitudes
        WHERE fecha_solicitud >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(fecha_solicitud)
        ORDER BY fecha ASC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $labels = [];
    $data = [];

    foreach ($rows as $r) {
        $labels[] = date('d/m', strtotime($r['fecha']));
        $data[] = $r['total'];
    }

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'grafico' => [
            'labels' => $labels,
            'data'   => $data
        ]
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar dashboard: ' . $e->getMessage()
    ]);
}