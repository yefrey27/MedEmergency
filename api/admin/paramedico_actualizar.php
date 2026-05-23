<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

$data = json_decode(file_get_contents('php://input'), true);

error_log("=== ACTUALIZAR PARAMÉDICO ===");
error_log("Datos recibidos: " . print_r($data, true));

try {
    if (empty($data['id_paramedico'])) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de paramédico no especificado'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id_paramedico FROM paramedicos WHERE id_paramedico = ?");
    $stmt->execute([$data['id_paramedico']]);
    
    if (!$stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Paramédico no encontrado'
        ]);
        exit;
    }

    $query = "
        UPDATE paramedicos 
        SET nombre_completo = ?,
            email = ?,
            telefono = ?,
            cedula = ?,
            fecha_nacimiento = ?,
            numero_registro_profesional = ?,
            especialidad = ?,
            nivel_certificacion = ?,
            institucion_formacion = ?,
            anio_graduacion = ?,
            certificaciones_adicionales = ?,
            experiencia_anios = ?
    ";
    
    $params = [
        $data['nombre_completo'],
        $data['email'],
        $data['telefono'],
        $data['cedula'],
        $data['fecha_nacimiento'],
        $data['numero_registro_profesional'],
        $data['especialidad'] ?? null,
        $data['nivel_certificacion'],
        $data['institucion_formacion'] ?? null,
        $data['anio_graduacion'] ?? null,
        $data['certificaciones_adicionales'] ?? null,
        $data['experiencia_anios'] ?? 0
    ];
    
    if (!empty($data['password'])) {
        $query .= ", password_hash = ?";
        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    
    $query .= " WHERE id_paramedico = ?";
    $params[] = $data['id_paramedico'];
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);

    echo json_encode([
        'success' => true,
        'message' => 'Paramédico actualizado exitosamente'
    ]);

} catch (PDOException $e) {
    error_log("Error SQL en paramedico_actualizar.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error de base de datos: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error general en paramedico_actualizar.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al actualizar paramédico: ' . $e->getMessage()
    ]);
}