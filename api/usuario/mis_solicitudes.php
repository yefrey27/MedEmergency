<?php
chdir(__DIR__);
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    if (class_exists('Auth') && method_exists('Auth','checkAccess')) {
        Auth::checkAccess(['usuario']);
    }

    if (!isset($_SESSION['user_id'])) throw new Exception('No autenticado');
    $id_usuario = $_SESSION['user_id'];

    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    if ($limit < 1 || $limit > 100) $limit = 10;

    $sql = "
        SELECT 
            s.id_solicitud,
            s.estado,
            s.tipo_emergencia,
            s.descripcion_emergencia,
            s.fecha_solicitud,
            s.tipo_ambulancia,
            s.metodo_pago,
            s.direccion_recogida,
            s.destino,
            s.id_ambulancia,
            a.placa AS ambulancia_placa
        FROM solicitudes s
        LEFT JOIN ambulancias a ON a.id_ambulancia = s.id_ambulancia
        WHERE s.id_usuario = :id_usuario
        ORDER BY s.fecha_solicitud DESC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id_usuario', $id_usuario, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "total" => count($solicitudes),
        "solicitudes" => $solicitudes
    ]);
} catch (Exception $e) {
    error_log("[mis_solicitudes] ".$e->getMessage());
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}