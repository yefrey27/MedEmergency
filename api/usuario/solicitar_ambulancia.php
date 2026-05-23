<?php
chdir(__DIR__);
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json; charset=utf-8');

try {
    Auth::checkAccess(['usuario']);
    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) throw new Exception('No autenticado');

    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) throw new Exception('JSON inválido');

    $nombre_paciente = trim($input['nombre_paciente'] ?? '');
    $edad_paciente = intval($input['edad_paciente'] ?? 0);
    $tipo_emergencia = trim($input['tipo_emergencia'] ?? 'otro');
    $descripcion = trim($input['descripcion_emergencia'] ?? '');
    $direccion = trim($input['direccion_recogida'] ?? '');
    $lat = floatval($input['latitud_recogida'] ?? 0);
    $lng = floatval($input['longitud_recogida'] ?? 0);
    $destino = trim($input['destino'] ?? '');
    $tipo_ambulancia = trim($input['tipo_ambulancia'] ?? 'basica');
    $metodo_pago = trim($input['metodo_pago'] ?? 'efectivo');

    if (!$nombre_paciente || !$lat || !$lng) throw new Exception('Datos obligatorios faltantes');

    $stmt = $pdo->prepare("
        INSERT INTO solicitudes (
            id_usuario, nombre_paciente, edad_paciente, tipo_emergencia, descripcion_emergencia,
            direccion_recogida, latitud_recogida, longitud_recogida, destino, tipo_ambulancia, metodo_pago, estado, fecha_solicitud
        ) VALUES (
            :id_usuario, :nombre_paciente, :edad_paciente, :tipo_emergencia, :descripcion,
            :direccion, :lat, :lng, :destino, :tipo_ambulancia, :metodo_pago, 'buscando_ambulancia', NOW()
        )
    ");
    $stmt->execute([
        ':id_usuario' => $user_id,
        ':nombre_paciente' => $nombre_paciente,
        ':edad_paciente' => $edad_paciente,
        ':tipo_emergencia' => $tipo_emergencia,
        ':descripcion' => $descripcion,
        ':direccion' => $direccion,
        ':lat' => $lat,
        ':lng' => $lng,
        ':destino' => $destino,
        ':tipo_ambulancia' => $tipo_ambulancia,
        ':metodo_pago' => $metodo_pago
    ]);

    $id_solicitud = $pdo->lastInsertId();

    $searchKm = 5;
    $sqlAmb = "
        SELECT a.id_ambulancia,
               ( 6371 * acos(
                    cos(radians(:lat)) * cos(radians(a.latitud_actual)) *
                    cos(radians(a.longitud_actual) - radians(:lng)) +
                    sin(radians(:lat)) * sin(radians(a.latitud_actual))
                )) AS distancia
        FROM ambulancias a
        WHERE a.disponible = 1 AND a.en_servicio = 0
        ORDER BY distancia ASC
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sqlAmb);
    $stmt->execute([':lat' => $lat, ':lng' => $lng]);
    $amb = $stmt->fetch(PDO::FETCH_ASSOC);

    $ambulancia_asignada = false;
    if ($amb && isset($amb['id_ambulancia']) && floatval($amb['distancia']) <= $searchKm) {
        $pdo->beginTransaction();

        $stmtUpd = $pdo->prepare("UPDATE solicitudes SET estado = 'asignada', id_ambulancia = :id_ambulancia, fecha_asignacion = NOW() WHERE id_solicitud = :id_solicitud");
        $stmtUpd->execute([':id_ambulancia' => $amb['id_ambulancia'], ':id_solicitud' => $id_solicitud]);

        $pdo->prepare("UPDATE ambulancias SET disponible = 0, en_servicio = 1 WHERE id_ambulancia = ?")->execute([$amb['id_ambulancia']]);

        $pdo->commit();
        $ambulancia_asignada = true;
    }

    echo json_encode([
        'success' => true,
        'id_solicitud' => $id_solicitud,
        'ambulancia_asignada' => $ambulancia_asignada,
        'message' => $ambulancia_asignada ? 'Ambulancia asignada' : 'Solicitud creada. Buscando ambulancia disponible...'
    ]);
    exit;

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[solicitar_ambulancia] '.$e->getMessage());
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}