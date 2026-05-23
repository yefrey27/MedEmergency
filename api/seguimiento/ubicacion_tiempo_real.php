<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/Seguimiento.php';

Auth::checkAccess(array('usuario', 'conductor', 'paramedico'));

if(!isset($_GET['id_solicitud'])) {
    echo json_encode(array('success' => false, 'message' => 'ID de solicitud requerido'));
    exit();
}

$seguimiento = new Seguimiento();
$result = $seguimiento->obtenerDatosMapa($_GET['id_solicitud']);

echo json_encode($result);
?>