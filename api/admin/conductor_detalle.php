<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$id = $_GET['id'] ?? null;

if (!$id || !is_numeric($id)) {
    jsonResponse(['success' => false, 'message' => 'ID inválido o no recibido'], 400);
}

try {
    $db = (new Database())->getConnection();

    $sql = "SELECT 
                id_conductor,
                nombre_completo,
                cedula,
                email,
                telefono,
                fecha_nacimiento,
                numero_licencia,
                tipo_licencia,
                fecha_vencimiento_licencia,
                direccion,
                ciudad,
                experiencia_anios,
                id_ambulancia,
                disponible,
                estado
            FROM conductores
            WHERE id_conductor = :id
            LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        jsonResponse(['success' => false, 'message' => 'Conductor no encontrado'], 404);
    }

    if ($row['fecha_nacimiento'] === '0000-00-00') {
        $row['fecha_nacimiento'] = '';
    }

    if ($row['fecha_vencimiento_licencia'] === '0000-00-00') {
        $row['fecha_vencimiento_licencia'] = '';
    }

    jsonResponse([
        'success' => true,
        'data' => $row
    ]);

} catch (Exception $e) {
    error_log("CONDUCTOR_DETALLE_ERROR: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error al cargar conductor'], 500);
}