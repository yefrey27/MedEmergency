<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $id = $_POST['id_pago'] ?? 0;
    $estado = $_POST['estado'] ?? '';

    if (!$id || !in_array($estado, ['pendiente','completado','rechazado'])) {
        throw new Exception("Datos inválidos");
    }

    $stmt = $pdo->prepare("UPDATE pagos SET estado_pago = ? WHERE id_pago = ?");
    $stmt->execute([$estado, $id]);

    echo json_encode(['success'=>true]);

} catch (Exception $e) {
    echo json_encode([
        'success'=>false,
        'message'=>$e->getMessage()
    ]);
}
?>