<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

$data = json_decode(file_get_contents('php://input'), true);

error_log("=== CREAR PARAMÉDICO ===");
error_log("Datos recibidos: " . print_r($data, true));

try {
    $required = ['nombre_completo', 'email', 'telefono', 'cedula', 'fecha_nacimiento', 
                 'numero_registro_profesional', 'nivel_certificacion', 'password'];
    
    foreach ($required as $field) {
        if (empty($data[$field])) {
            echo json_encode([
                'success' => false,
                'message' => "El campo {$field} es obligatorio"
            ]);
            exit;
        }
    }

    $stmt = $pdo->prepare("SELECT id_paramedico FROM paramedicos WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'El email ya está registrado'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id_paramedico FROM paramedicos WHERE cedula = ?");
    $stmt->execute([$data['cedula']]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'La cédula ya está registrada'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id_paramedico FROM paramedicos WHERE numero_registro_profesional = ?");
    $stmt->execute([$data['numero_registro_profesional']]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'El número de registro profesional ya está registrado'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO paramedicos (
            nombre_completo,
            email,
            telefono,
            password_hash,
            cedula,
            fecha_nacimiento,
            numero_registro_profesional,
            especialidad,
            nivel_certificacion,
            institucion_formacion,
            anio_graduacion,
            certificaciones_adicionales,
            experiencia_anios,
            estado
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo')
    ");
    
    $stmt->execute([
        $data['nombre_completo'],
        $data['email'],
        $data['telefono'],
        password_hash($data['password'], PASSWORD_DEFAULT),
        $data['cedula'],
        $data['fecha_nacimiento'],
        $data['numero_registro_profesional'],
        $data['especialidad'] ?? null,
        $data['nivel_certificacion'],
        $data['institucion_formacion'] ?? null,
        $data['anio_graduacion'] ?? null,
        $data['certificaciones_adicionales'] ?? null,
        $data['experiencia_anios'] ?? 0
    ]);

    $id_paramedico = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Paramédico creado exitosamente',
        'id_paramedico' => $id_paramedico
    ]);

} catch (PDOException $e) {
    error_log("Error SQL en paramedico_crear.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error de base de datos: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error general en paramedico_crear.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al crear paramédico: ' . $e->getMessage()
    ]);
}