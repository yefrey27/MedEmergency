<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

Auth::checkAccess(['paramedico']);

header('Content-Type: application/json; charset=UTF-8');

$input = json_decode(file_get_contents("php://input"), true);

if (!$input || !isset($input['id_solicitud'])) {
    jsonResponse([
        "success" => false,
        "message" => "Datos incompletos."
    ]);
}

$id_solicitud = intval($input['id_solicitud']);
$id_paramedico = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id_paramedico, id_usuario FROM solicitudes WHERE id_solicitud = ?");
$stmt->execute([$id_solicitud]);
$solicitud = $stmt->fetch();

if (!$solicitud) {
    jsonResponse([
        "success" => false,
        "message" => "La solicitud no existe."
    ]);
}

if ($solicitud['id_paramedico'] != $id_paramedico) {
    jsonResponse([
        "success" => false,
        "message" => "No está autorizado para registrar tratamiento para esta solicitud."
    ]);
}

$id_usuario = $solicitud['id_usuario'];

$stmt = $pdo->prepare("
    INSERT INTO historial_clinico (
        id_solicitud,
        id_usuario,
        id_paramedico,
        sintomas_principales,
        diagnostico_inicial,
        tratamiento_prehospitalario,
        medicamentos_administrados,
        procedimientos_realizados,
        oxigeno_suministrado,
        via_acceso_venoso,
        observaciones_generales,
        fecha_registro
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
");

$success = $stmt->execute([
    $id_solicitud,
    $id_usuario,
    $id_paramedico,
    $input['sintomas_principales'] ?? null,
    $input['diagnostico_inicial'] ?? null,
    $input['tratamiento_prehospitalario'] ?? null,
    $input['medicamentos_administrados'] ?? null,
    $input['procedimientos_realizados'] ?? null,
    $input['oxigeno_suministrado'] ?? 0,
    $input['via_acceso_venoso'] ?? 0,
    $input['observaciones_generales'] ?? null
]);

if ($success) {
    jsonResponse([
        "success" => true,
        "message" => "Tratamiento registrado correctamente."
    ]);
} else {
    jsonResponse([
        "success" => false,
        "message" => "Error al guardar el tratamiento."
    ]);
}