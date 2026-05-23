<?php
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json; charset=utf-8');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    // ===============================
    // 1. Validar sesión
    // ===============================
    if (!isset($_SESSION)) {
        session_start();
    }

    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'conductor') {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "No autenticado como conductor."
        ]);
        exit;
    }

    $conductor_id = $_SESSION['user_id'];

    // ===============================
    // 2. Recibir JSON
    // ===============================
    $input = json_decode(file_get_contents("php://input"), true);

    if (!$input || !isset($input["id_solicitud"])) {
        echo json_encode(["success" => false, "message" => "ID de solicitud no enviado"]);
        exit;
    }

    $id_solicitud = intval($input["id_solicitud"]);

    // ===============================
    // 3. Conexión DB
    // ===============================
    $db = new Database();
    $conn = $db->getConnection();

    if (!$conn) {
        throw new Exception("No hay conexión con la base de datos.");
    }

    // ===============================
    // 4. Traer datos del conductor
    // ===============================
    $sql_conductor = "SELECT id_conductor, id_ambulancia, estado FROM conductores WHERE id_conductor = ? LIMIT 1";
    $stmt = $conn->prepare($sql_conductor);
    $stmt->execute([$conductor_id]);
    $conductor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$conductor) {
        throw new Exception("Conductor no encontrado.");
    }

    if ($conductor["estado"] !== "activo") {
        throw new Exception("El conductor no está activo.");
    }

    if (empty($conductor["id_ambulancia"])) {
        throw new Exception("El conductor no tiene ambulancia asignada.");
    }

    $id_ambulancia = $conductor["id_ambulancia"];

    // ===============================
    // 5. Obtener paramédico asignado
    // ===============================
    $sql_param = "SELECT id_paramedico FROM ambulancias WHERE id_ambulancia = ? LIMIT 1";
    $stmt = $conn->prepare($sql_param);
    $stmt->execute([$id_ambulancia]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$resultado || empty($resultado["id_paramedico"])) {
        throw new Exception("La ambulancia no tiene paramédico asignado.");
    }

    $id_paramedico = $resultado["id_paramedico"];

    // ===============================
    // 6. Validar solicitud
    // ===============================
    $conn->beginTransaction();

    $sql_sol = "SELECT estado FROM solicitudes WHERE id_solicitud = ? FOR UPDATE";
    $stmt = $conn->prepare($sql_sol);
    $stmt->execute([$id_solicitud]);
    $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$solicitud) {
        throw new Exception("Solicitud no encontrada.");
    }

    if ($solicitud["estado"] !== "buscando_ambulancia" && $solicitud["estado"] !== "asignada") {
        throw new Exception("La solicitud no está disponible para aceptar (Estado: {$solicitud['estado']})");
    }

    // ===============================
    // 7. Actualizar solicitud → ACEPTADA
    // ===============================
    $sql_update = "
        UPDATE solicitudes
        SET estado = 'aceptada',
            id_conductor = ?,
            id_paramedico = ?,
            id_ambulancia = ?,
            fecha_aceptacion = NOW()
        WHERE id_solicitud = ?
    ";

    $stmt = $conn->prepare($sql_update);
    $stmt->execute([
        $conductor_id,
        $id_paramedico,
        $id_ambulancia,
        $id_solicitud
    ]);

    // ===============================
    // 8. Marcar ambulancia y conductor ocupados
    // ===============================
    $conn->prepare("UPDATE ambulancias SET disponible = 0, en_servicio = 1 WHERE id_ambulancia = ?")
         ->execute([$id_ambulancia]);

    $conn->prepare("UPDATE conductores SET disponible = 0 WHERE id_conductor = ?")
         ->execute([$conductor_id]);

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Solicitud aceptada correctamente.",
        "id_paramedico" => $id_paramedico
    ]);

} catch (Exception $e) {

    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("[ERROR aceptar_solicitud] " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>