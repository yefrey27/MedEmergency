<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {

    if (!isset($_GET['id'])) {
        throw new Exception("ID de pago no proporcionado");
    }

    $id = intval($_GET['id']);

    $stmt = $pdo->prepare("
        SELECT 
            p.id_pago,
            p.id_solicitud,
            p.id_usuario,

            p.monto_total AS monto,
            p.monto_base,
            p.monto_adicional,
            p.monto_descuento,

            p.metodo_pago,
            p.estado_pago,
            p.fecha_pago,

            p.numero_autorizacion AS numero_transaccion,
            p.referencia_pago,
            p.notas,

            u.nombre_completo AS usuario_nombre,
            u.email AS usuario_email,
            u.telefono AS usuario_telefono,

            s.nombre_paciente,
            s.tipo_emergencia,
            s.direccion_recogida,
            s.destino

        FROM pagos p
        LEFT JOIN usuarios u ON u.id_usuario = p.id_usuario
        LEFT JOIN solicitudes s ON s.id_solicitud = p.id_solicitud
        WHERE p.id_pago = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);
    $pago = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pago) {
        throw new Exception("Pago no encontrado");
    }

    echo json_encode([
        "success" => true,
        "pago" => $pago
    ]);

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}