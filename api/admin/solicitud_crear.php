<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents("php://input"),true) ?? []);

$req = ['nombre_paciente','telefono','direccion_origen','descripcion_emergencia'];
foreach ($req as $r) 
    if (empty($data[$r])) jsonResponse(['success'=>false,'message'=>"Falta: $r"],400);

try {
    $db = (new Database())->getConnection();

    $sql = "INSERT INTO solicitudes
            (nombre_paciente, telefono, direccion_origen, direccion_destino, descripcion_emergencia,
             estado, fecha_creacion, id_ambulancia, id_conductor, id_paramedico)
            VALUES
            (:nombre,:tel,:orig,:dest,:desc,'pendiente',NOW(),:ambu,:conductor,:paramedico)";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':nombre'=>$data['nombre_paciente'],
        ':tel'=>$data['telefono'],
        ':orig'=>$data['direccion_origen'],
        ':dest'=>$data['direccion_destino'] ?? null,
        ':desc'=>$data['descripcion_emergencia'],
        ':ambu'=>$data['id_ambulancia'] ?? null,
        ':conductor'=>$data['id_conductor'] ?? null,
        ':paramedico'=>$data['id_paramedico'] ?? null
    ]);

    jsonResponse(['success'=>true,'message'=>'Solicitud creada','id_solicitud'=>$db->lastInsertId()]);
} 
catch (Exception $e) {
    error_log("SOLICITUD_CREAR_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al crear solicitud'],500);
}