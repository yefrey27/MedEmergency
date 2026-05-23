<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!is_array($data)) {
    jsonResponse(['success' => false, 'message' => 'JSON inválido'], 400);
}

$id = $data['id_conductor'] ?? null;

if (!$id || !is_numeric($id)) {
    jsonResponse(['success' => false, 'message' => 'ID inválido'], 400);
}

$clean = [];
foreach ($data as $k => $v) {
    if ($v === null) $clean[$k] = null;
    elseif (is_string($v)) $clean[$k] = sanitizeInput($v);
    else $clean[$k] = $v;
}
$data = $clean;

try {
    $db = (new Database())->getConnection();

    if (!empty($data['email'])) {
        $stmt = $db->prepare("SELECT id_conductor FROM conductores WHERE email = :email AND id_conductor != :id");
        $stmt->execute([
            ':email' => $data['email'],
            ':id' => $id
        ]);

        if ($stmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'El correo ya está registrado por otro conductor'], 400);
        }
    }

    if (!empty($data['cedula'])) {
        $stmt = $db->prepare("SELECT id_conductor FROM conductores WHERE cedula = :cedula AND id_conductor != :id");
        $stmt->execute([
            ':cedula' => $data['cedula'],
            ':id' => $id
        ]);

        if ($stmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'La cédula ya está registrada por otro conductor'], 400);
        }
    }

    $campos = [
        'nombre_completo',
        'cedula',
        'email',
        'telefono',
        'fecha_nacimiento',
        'numero_licencia',
        'tipo_licencia',
        'fecha_vencimiento_licencia',
        'direccion',
        'ciudad',
        'experiencia_anios'
    ];

    $set = [];
    $params = [':id' => $id];

    foreach ($campos as $campo) {
        if (isset($data[$campo])) {
            $set[] = "$campo = :$campo";
            $params[":$campo"] = $data[$campo];
        }
    }

    if (isset($data['id_paramedico'])) {
        $stmt = $db->prepare("UPDATE ambulancias SET id_paramedico = :pid WHERE id_ambulancia = :aid");
        $stmt->execute([
            ':pid' => $data['id_paramedico'],
            ':aid' => $id
        ]);
    
        $stmt = $db->prepare("UPDATE paramedicos SET id_ambulancia = :aid WHERE id_paramedico = :pid");
        $stmt->execute([
            ':pid' => $data['id_paramedico'],
            ':aid' => $id
        ]);
    }
    
    if (!empty($data['password'])) {
        $set[] = "password_hash = :pass";
        $params[':pass'] = password_hash($data['password'], PASSWORD_BCRYPT);
    }

    $sql = "UPDATE conductores SET " . implode(', ', $set) . " WHERE id_conductor = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    jsonResponse(['success' => true, 'message' => 'Conductor actualizado correctamente']);

} catch (Exception $e) {
    error_log("CONDUCTOR_ACTUALIZAR_ERROR: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error al actualizar conductor'], 500);
}