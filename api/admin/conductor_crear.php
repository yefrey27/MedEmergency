<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

/* ================================================
   LECTURA SEGURA DE JSON
   ================================================ */
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!is_array($data)) {
    jsonResponse(['success' => false, 'message' => 'JSON inválido'], 400);
}

$clean = [];
foreach ($data as $k => $v) {
    if ($v === null) $clean[$k] = null;
    elseif (is_string($v)) $clean[$k] = sanitizeInput($v);
    else $clean[$k] = $v;
}
$data = $clean;

/* ================================================
   VALIDAR CAMPOS OBLIGATORIOS
   ================================================ */
$required = [
    'nombre_completo',
    'cedula',
    'email',
    'telefono',
    'fecha_nacimiento',
    'numero_licencia',
    'tipo_licencia',
    'fecha_vencimiento_licencia',
    'ciudad',
    'password'
];

foreach ($required as $field) {
    if (!isset($data[$field]) || $data[$field] === '') {
        jsonResponse(['success' => false, 'message' => "El campo $field es obligatorio"], 400);
    }
}

$passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);

try {
    $db = (new Database())->getConnection();

    $sql = "INSERT INTO conductores (
                nombre_completo, email, telefono, password_hash, cedula,
                fecha_nacimiento, numero_licencia, tipo_licencia, fecha_vencimiento_licencia,
                direccion, ciudad, experiencia_anios, id_ambulancia, 
                total_servicios, calificacion_promedio, disponible, estado
            ) VALUES (
                :nombre, :email, :telefono, :password, :cedula,
                :fecha_nac, :num_lic, :tipo_lic, :fecha_venc,
                :direccion, :ciudad, :experiencia, :id_amb,
                0, 0.00, 1, 'activo'
            )";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':nombre'     => $data['nombre_completo'],
        ':email'      => $data['email'],
        ':telefono'   => $data['telefono'],
        ':password'   => $passwordHash,
        ':cedula'     => $data['cedula'],
        ':fecha_nac'  => $data['fecha_nacimiento'],
        ':num_lic'    => $data['numero_licencia'],
        ':tipo_lic'   => $data['tipo_licencia'],
        ':fecha_venc' => $data['fecha_vencimiento_licencia'],
        ':direccion'  => $data['direccion'] ?? null,
        ':ciudad'     => $data['ciudad'],
        ':experiencia'=> $data['experiencia_anios'] ?? 0,
        ':id_amb'     => $data['id_ambulancia'] ?? null
    ]);

    jsonResponse(['success' => true, 'message' => 'Conductor creado correctamente']);

} catch (PDOException $e) {
    if (str_contains($e->getMessage(), "Duplicate entry") && str_contains($e->getMessage(), "email")) {
        jsonResponse([
            'success' => false,
            'message' => 'El correo ya está registrado'
        ], 400);
    }

    if (str_contains($e->getMessage(), "Duplicate entry") && str_contains($e->getMessage(), "cedula")) {
        jsonResponse([
            'success' => false,
            'message' => 'La cédula ya está registrada'
        ], 400);
    }

    error_log("CONDUCTOR_CREAR_ERROR: " . $e->getMessage());
    jsonResponse([
        'success' => false,
        'message' => 'Error al crear conductor'
    ], 500);
}