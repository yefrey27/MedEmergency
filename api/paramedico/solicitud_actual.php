<?php
chdir(__DIR__);

require_once '../../config/config.php';
require_once '../../classes/Auth.php';

Auth::checkAccess(['paramedico']);

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'paramedico') {
    echo json_encode([
        "success" => false,
        "message" => "Acceso no autorizado"
    ]);
    exit;
}

$id_paramedico = $_SESSION['user_id'];

try {

    $sql = "
        SELECT 
            s.*,
            u.nombre_completo AS usuario_nombre,
            u.telefono AS usuario_telefono,
            p.nombre_completo AS paramedico_nombre
        FROM solicitudes s
        INNER JOIN usuarios u 
            ON s.id_usuario = u.id_usuario
        
        LEFT JOIN paramedicos p 
            ON s.id_paramedico = p.id_paramedico
        
        WHERE s.id_paramedico = ?
        AND s.estado IN (
            'aceptada',
            'en_camino',
            'en_ubicacion',
            'paciente_abordado',
            'en_traslado',
            'llegada_destino'
        )
        ORDER BY s.fecha_solicitud DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_paramedico]);

    $solicitud = $stmt->fetch();

    if (!$solicitud) {
        echo json_encode([
            "success" => false,
            "message" => "No hay solicitud activa asignada al paramédico"
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "solicitud" => $solicitud
    ]);
    exit;

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => "Error interno del servidor",
        "error" => $e->getMessage()
    ]);
    exit;
}