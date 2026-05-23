<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents("php://input"), true) ?? []);

$req = ['nombre_completo','email','telefono','password','rol'];
foreach ($req as $r) {
    if (empty($data[$r])) jsonResponse(['success'=>false,'message'=>"Falta: $r"],400);
}

try {
    $db = (new Database())->getConnection();

    $check = $db->prepare("SELECT 1 FROM usuarios WHERE email = :email LIMIT 1");
    $check->execute([':email'=>$data['email']]);

    if ($check->fetch()) {
        jsonResponse(['success'=>false,'message'=>'El correo ya está registrado'],409);
    }

    $sql = "INSERT INTO usuarios 
            (nombre_completo,email,telefono,password_hash,rol,estado,fecha_creacion)
            VALUES (:nombre,:email,:tel,:pass,:rol,'activo',NOW())";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':nombre'=>$data['nombre_completo'],
        ':email'=>$data['email'],
        ':tel'=>$data['telefono'],
        ':pass'=>password_hash($data['password'], PASSWORD_DEFAULT),
        ':rol'=>$data['rol']
    ]);

    jsonResponse(['success'=>true,'message'=>'Usuario creado','id_usuario'=>$db->lastInsertId()]);
}
catch (Exception $e) {
    error_log("USUARIO_CREAR_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al crear usuario'],500);
}