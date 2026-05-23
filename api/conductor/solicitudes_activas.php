<?php
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'conductor') {
        throw new Exception('No autenticado como conductor');
    }

    $conductor_id = $_SESSION['user_id'];
    error_log("=== SOLICITUDES ACTIVAS ===");
    error_log("Conductor ID: " . $conductor_id);

    $database = new Database();
    $conn = $database->getConnection();

    // ============================
    // 🔥 OBTENER AMBULANCIA Y PARAMÉDICO
    // ============================
    $query_info = "
        SELECT 
            c.id_conductor,
            a.id_ambulancia,
            a.placa,
            a.id_paramedico,
            p.nombre_completo AS nombre_paramedico
        FROM conductores c
        LEFT JOIN ambulancias a ON c.id_conductor = a.id_conductor
        LEFT JOIN paramedicos p ON a.id_paramedico = p.id_paramedico
        WHERE c.id_conductor = ?
    ";

    $stmt_info = $conn->prepare($query_info);
    $stmt_info->execute([$conductor_id]);
    $info = $stmt_info->fetch(PDO::FETCH_ASSOC);

    $ambulancia_id = $info['id_ambulancia'] ?? null;
    $paramedico_id = $info['id_paramedico'] ?? null;

    error_log("Ambulancia ID: " . ($ambulancia_id ?: 'NULL'));
    error_log("Paramédico ID: " . ($paramedico_id ?: 'NULL'));

    $_SESSION['ambulancia_id'] = $ambulancia_id;

    // ============================
    // 🔍 CONSULTAR SOLICITUDES ACTIVAS
    // ============================
    $query = "
        SELECT 
            s.*,
            u.nombre_completo AS usuario_nombre,
            u.telefono AS usuario_telefono,
            u.tipo_sangre AS tipo_sangre_paciente
        FROM solicitudes s
        LEFT JOIN usuarios u ON s.id_usuario = u.id_usuario
        WHERE s.estado IN (
            'buscando_ambulancia',
            'asignada',
            'aceptada',
            'en_camino',
            'en_ubicacion',
            'paciente_abordado',
            'en_traslado'
        )
    ";

    if ($ambulancia_id) {
        $query .= "
        AND (
            s.id_conductor = :conductor
            OR s.id_ambulancia = :ambulancia
            OR s.id_conductor IS NULL
        )";
    }

    $query .= "
        ORDER BY 
            CASE 
                WHEN s.nivel_urgencia = 'critica' THEN 1
                WHEN s.nivel_urgencia = 'alta' THEN 2
                WHEN s.nivel_urgencia = 'media' THEN 3
                ELSE 4 
            END,
            s.fecha_solicitud DESC
        LIMIT 50
    ";

    $stmt = $conn->prepare($query);

    if ($ambulancia_id) {
        $stmt->bindParam(':conductor', $conductor_id, PDO::PARAM_INT);
        $stmt->bindParam(':ambulancia', $ambulancia_id, PDO::PARAM_INT);
    }

    $stmt->execute();
    $solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("Solicitudes encontradas: " . count($solicitudes));

    // ============================
    // 🟢 RESPUESTA
    // ============================
    echo json_encode([
        'success' => true,
        'solicitudes' => $solicitudes,
        'conductor_info' => [
            'conductor_id' => $conductor_id,
            'ambulancia_id' => $ambulancia_id,
            'paramedico_id' => $paramedico_id,
            'paramedico_nombre' => $info['nombre_paramedico'] ?? null
        ]
    ]);

} catch (Exception $e) {
    error_log("ERROR: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>