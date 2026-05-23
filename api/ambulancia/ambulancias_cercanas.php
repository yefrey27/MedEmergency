<?php
chdir(__DIR__);
require_once '../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $lat = isset($_GET['latitud']) ? floatval($_GET['latitud']) : null;
    $lng = isset($_GET['longitud']) ? floatval($_GET['longitud']) : null;
    $radio = isset($_GET['radio']) ? floatval($_GET['radio']) : 50; // km

    if ($lat === null || $lng === null) throw new Exception('Parámetros latitud/longitud requeridos.');

    $sql = "
        SELECT 
            a.*,
            c.nombre_completo AS conductor_nombre,
            p.nombre_completo AS paramedico_nombre,
            ( 6371 * acos(
                cos(radians(:lat)) * cos(radians(a.latitud_actual)) *
                cos(radians(a.longitud_actual) - radians(:lng)) +
                sin(radians(:lat)) * sin(radians(a.latitud_actual))
            )) AS distancia
        FROM ambulancias a
        LEFT JOIN conductores c ON c.id_ambulancia = a.id_ambulancia
        LEFT JOIN paramedicos p ON p.id_paramedico = a.id_paramedico
        HAVING distancia <= :radio
        ORDER BY distancia ASC
        LIMIT 50
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':lat' => $lat, ':lng' => $lng, ':radio' => $radio]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['distancia'] = isset($r['distancia']) ? floatval($r['distancia']) : null;
        $r['estado_texto'] = ($r['en_servicio'] == 1) ? 'En servicio' : (($r['disponible'] == 1) ? 'Disponible' : 'No disponible');
    }

    echo json_encode(['success'=>true,'ambulancias'=>$rows]);

} catch (Exception $e) {
    error_log("[ambulancias_cercanas] " . $e->getMessage());
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}