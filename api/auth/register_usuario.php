<?php
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../../config/config.php';
require_once '../../config/database.php';

ob_clean();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    ob_end_flush();
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if ($data === null) {
    echo json_encode(['success' => false, 'message' => 'JSON mal formado o vacío']);
    ob_end_flush();
    exit();
}

$required = ['nombre_completo', 'email', 'telefono', 'password'];
foreach ($required as $field) {
    if (!isset($data[$field]) || empty(trim($data[$field]))) {
        echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
        ob_end_flush();
        exit();
    }
}

try {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn === null) {
        throw new Exception('No se pudo conectar a la base de datos');
    }

    $query = "SELECT id_usuario FROM usuarios WHERE email = :email";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $data['email']);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
        ob_end_flush();
        exit();
    }

    $nombre = trim($data['nombre_completo']);
    $email = trim($data['email']);
    $telefono = trim($data['telefono']);
    $password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
    $fecha_nac = isset($data['fecha_nacimiento']) && !empty($data['fecha_nacimiento']) ? $data['fecha_nacimiento'] : null;
    $tipo_sangre = isset($data['tipo_sangre']) ? trim($data['tipo_sangre']) : null;
    $alergias = isset($data['alergias']) ? trim($data['alergias']) : null;
    $enfermedades = isset($data['enfermedades_cronicas']) ? trim($data['enfermedades_cronicas']) : null;
    $medicamentos = isset($data['medicamentos_actuales']) ? trim($data['medicamentos_actuales']) : null;
    $contacto_emerg = isset($data['contacto_emergencia']) ? trim($data['contacto_emergencia']) : null;
    $tel_emerg = isset($data['telefono_emergencia']) ? trim($data['telefono_emergencia']) : null;
    $aseguradora = isset($data['aseguradora']) ? trim($data['aseguradora']) : null;
    $poliza = isset($data['numero_poliza']) ? trim($data['numero_poliza']) : null;

    $query = "INSERT INTO usuarios 
              (nombre_completo, email, telefono, password_hash, fecha_nacimiento,
               tipo_sangre, alergias, enfermedades_cronicas, medicamentos_actuales,
               contacto_emergencia, telefono_emergencia, aseguradora, numero_poliza)
              VALUES 
              (:nombre, :email, :telefono, :password, :fecha_nac,
               :tipo_sangre, :alergias, :enfermedades, :medicamentos,
               :contacto_emerg, :tel_emerg, :aseguradora, :poliza)";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':nombre', $nombre);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':telefono', $telefono);
    $stmt->bindParam(':password', $password_hash);
    $stmt->bindParam(':fecha_nac', $fecha_nac);
    $stmt->bindParam(':tipo_sangre', $tipo_sangre);
    $stmt->bindParam(':alergias', $alergias);
    $stmt->bindParam(':enfermedades', $enfermedades);
    $stmt->bindParam(':medicamentos', $medicamentos);
    $stmt->bindParam(':contacto_emerg', $contacto_emerg);
    $stmt->bindParam(':tel_emerg', $tel_emerg);
    $stmt->bindParam(':aseguradora', $aseguradora);
    $stmt->bindParam(':poliza', $poliza);

    if (!$stmt->execute()) {
        throw new Exception('Error al ejecutar la consulta de inserción');
    }

    $user_id = $conn->lastInsertId();

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['user_type'] = 'usuario';
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $nombre;
    $_SESSION['user_email'] = $email;

    echo json_encode([
        'success' => true,
        'user_id' => (int)$user_id,
        'message' => 'Usuario registrado exitosamente'
    ]);

} catch (PDOException $e) {
    error_log("Error PDO en register_usuario: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("Error en register_usuario: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error del sistema: ' . $e->getMessage()]);
}

ob_end_flush();
?>