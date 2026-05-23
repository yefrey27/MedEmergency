<?php
ob_start();

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../config/database.php';

ob_clean();

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$required = [
    'nombre_completo', 'email', 'telefono', 'password', 'cedula',
    'fecha_nacimiento', 'numero_registro_profesional', 'nivel_certificacion'
];

foreach($required as $field) {
    if(!isset($data[$field]) || empty($data[$field])) {
        echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
        exit();
    }
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT id_paramedico FROM paramedicos WHERE email = :email";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $data['email']);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
        exit();
    }
    
    $query = "SELECT id_paramedico FROM paramedicos WHERE cedula = :cedula";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':cedula', $data['cedula']);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'La cédula ya está registrada']);
        exit();
    }
    
    $query = "SELECT id_paramedico FROM paramedicos WHERE numero_registro_profesional = :registro";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':registro', $data['numero_registro_profesional']);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'El registro profesional ya existe']);
        exit();
    }
    
    $query = "INSERT INTO paramedicos 
              (nombre_completo, email, telefono, password_hash, cedula, 
               fecha_nacimiento, numero_registro_profesional, especialidad,
               nivel_certificacion, institucion_formacion, anio_graduacion,
               experiencia_anios, estado, disponible)
              VALUES 
              (:nombre, :email, :telefono, :password, :cedula,
               :fecha_nac, :registro, :especialidad, :certificacion,
               :institucion, :anio_grad, :experiencia, 'inactivo', 0)";
    
    $stmt = $conn->prepare($query);
    
    $password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
    
    $stmt->bindParam(':nombre', $data['nombre_completo']);
    $stmt->bindParam(':email', $data['email']);
    $stmt->bindParam(':telefono', $data['telefono']);
    $stmt->bindParam(':password', $password_hash);
    $stmt->bindParam(':cedula', $data['cedula']);
    $stmt->bindParam(':fecha_nac', $data['fecha_nacimiento']);
    $stmt->bindParam(':registro', $data['numero_registro_profesional']);
    $stmt->bindParam(':especialidad', $data['especialidad']);
    $stmt->bindParam(':certificacion', $data['nivel_certificacion']);
    $stmt->bindParam(':institucion', $data['institucion_formacion']);
    $stmt->bindParam(':anio_grad', $data['anio_graduacion']);
    $stmt->bindParam(':experiencia', $data['experiencia_anios']);
    
    if($stmt->execute()) {
        $id_paramedico = $conn->lastInsertId();
        
        $query = "INSERT INTO notificaciones 
                  (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                  SELECT 'admin', id_admin, 'nuevo_registro', 
                         'Nuevo Paramédico', 
                         'Nuevo paramédico registrado: " . $data['nombre_completo'] . "'
                  FROM administradores WHERE estado = 'activo'";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'paramedico_id' => $id_paramedico,
            'message' => 'Registro enviado. Será revisado por un administrador.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al registrar paramédico']);
    }
    
} catch(Exception $e) {
    error_log("Error en register_paramedico: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error del sistema']);
}
?>