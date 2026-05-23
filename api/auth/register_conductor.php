<?php
ob_start();

header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../config/database.php';

ob_clean();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$required = ['nombre_completo', 'email', 'telefono', 'password', 'cedula',
    'fecha_nacimiento', 'numero_licencia', 'tipo_licencia',
    'fecha_vencimiento_licencia', 'ciudad'];

foreach ($required as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
        exit();
    }
}

try {
    $database = new Database();
    $conn = $database->getConnection();

    $query = "SELECT id_conductor FROM conductores WHERE email = :email";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $data['email']);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
        exit();
    }

    $query = "SELECT id_conductor FROM conductores WHERE cedula = :cedula";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':cedula', $data['cedula']);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'La cédula ya está registrada']);
        exit();
    }

    $query = "SELECT id_conductor FROM conductores WHERE numero_licencia = :licencia";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':licencia', $data['numero_licencia']);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'La licencia ya está registrada']);
        exit();
    }

    $estado_inicial = 'activo';
    $disponible_inicial = 1;

    $query = "INSERT INTO conductores
              (nombre_completo, email, telefono, password_hash, numero_licencia,
               tipo_licencia, fecha_vencimiento_licencia, cedula, fecha_nacimiento,
               direccion, ciudad, experiencia_anios, estado, disponible)
              VALUES
              (:nombre, :email, :telefono, :password, :licencia,
               :tipo_licencia, :venc_licencia, :cedula, :fecha_nac,
               :direccion, :ciudad, :experiencia, :estado, :disponible)";

    $stmt = $conn->prepare($query);

    $password_hash = password_hash($data['password'], PASSWORD_BCRYPT);

    $stmt->bindParam(':nombre', $data['nombre_completo']);
    $stmt->bindParam(':email', $data['email']);
    $stmt->bindParam(':telefono', $data['telefono']);
    $stmt->bindParam(':password', $password_hash);
    $stmt->bindParam(':licencia', $data['numero_licencia']);
    $stmt->bindParam(':tipo_licencia', $data['tipo_licencia']);
    $stmt->bindParam(':venc_licencia', $data['fecha_vencimiento_licencia']);
    $stmt->bindParam(':cedula', $data['cedula']);
    $stmt->bindParam(':fecha_nac', $data['fecha_nacimiento']);

    $direccion = isset($data['direccion']) ? $data['direccion'] : '';
    $stmt->bindParam(':direccion', $direccion);
    $stmt->bindParam(':ciudad', $data['ciudad']);

    $experiencia = isset($data['experiencia_anios']) ? $data['experiencia_anios'] : 0;
    $stmt->bindParam(':experiencia', $experiencia);

    $stmt->bindParam(':estado', $estado_inicial);
    $stmt->bindParam(':disponible', $disponible_inicial);

    if ($stmt->execute()) {
        $id_conductor = $conn->lastInsertId();

        if ($estado_inicial === 'inactivo') {
            $query = "INSERT INTO notificaciones
                      (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                      SELECT 'admin', id_admin, 'nuevo_registro',
                             'Nuevo Conductor',
                             'Nuevo conductor registrado: " . $data['nombre_completo'] . "'
                      FROM administradores WHERE estado = 'activo'";
            $stmt = $conn->prepare($query);
            $stmt->execute();

            $mensaje = 'Registro enviado. Será revisado por un administrador.';
        } else {
            $mensaje = '¡Registro exitoso! Tu cuenta está activa. Puedes iniciar sesión ahora.';
        }

        echo json_encode([
            'success' => true,
            'conductor_id' => $id_conductor,
            'message' => $mensaje,
            'estado' => $estado_inicial,
            'puede_login' => ($estado_inicial === 'activo')
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al registrar conductor']);
    }

} catch (Exception $e) {
    error_log("Error en register_conductor: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error del sistema: ' . $e->getMessage()]);
}
?>