<?php
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {

    // ============================================
    // 1. VALIDAR SESIÓN
    // ============================================
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'conductor') {
        http_response_code(401);
        throw new Exception("No autenticado como conductor");
    }

    $conductor_id = $_SESSION['user_id'];

    // ============================================
    // 2. OBTENER DATOS DEL REQUEST
    // ============================================
    $input = json_decode(file_get_contents("php://input"), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("JSON inválido");
    }

    $id_solicitud = $input['id_solicitud'] ?? null;
    $nuevo_estado = $input['estado'] ?? null;

    if (!$id_solicitud || !$nuevo_estado) {
        throw new Exception("Datos incompletos");
    }

    // ============================================
    // 3. CREAR CONEXIÓN A BD
    // ============================================
    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        throw new Exception("Error de conexión a base de datos");
    }

    // ============================================
    // 4. VALIDAR ESTADO
    // ============================================
    $estados_validos = [
        'en_camino',
        'en_ubicacion',
        'paciente_abordado',
        'en_traslado',
        'llegada_destino',
        'completada',
        'cancelada'
    ];

    if (!in_array($nuevo_estado, $estados_validos)) {
        throw new Exception("Estado no válido");
    }

    error_log("========================================");
    error_log("ACTUALIZAR ESTADO - INICIO");
    error_log("Conductor ID: $conductor_id");
    error_log("Solicitud ID: $id_solicitud");
    error_log("Nuevo estado: $nuevo_estado");
    error_log("Timestamp: " . date('Y-m-d H:i:s'));

    // ============================================
    // 5. INICIAR TRANSACCIÓN
    // ============================================
    $conn->beginTransaction();

    // ============================================
    // 6. OBTENER ESTADO DE LA SOLICITUD
    // ============================================
    $query = "
        SELECT id_conductor, estado 
        FROM solicitudes
        WHERE id_solicitud = ?
        FOR UPDATE
    ";

    $stmt = $conn->prepare($query);
    $stmt->execute([$id_solicitud]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Solicitud no encontrada");
    }

    $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($solicitud['id_conductor'] != $conductor_id) {
        throw new Exception("No tienes permiso para actualizar esta solicitud");
    }

    // ============================================
    // 7. ACTUALIZAR ESTADO (SIN fecha_actualizacion)
    // ============================================
    $update = "
        UPDATE solicitudes
        SET estado = ?
        WHERE id_solicitud = ?
    ";

    $stmt2 = $conn->prepare($update);
    $stmt2->execute([$nuevo_estado, $id_solicitud]);

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Estado actualizado correctamente"
    ]);
    exit();

} catch (Exception $e) {

    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("❌ ERROR en actualizar_estado.php: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
    exit();
}
?>
