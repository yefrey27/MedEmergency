<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/Solicitud.php';

Auth::checkAccess(array('usuario'));

$solicitud = new Solicitud();
$historial = $solicitud->obtenerHistorialUsuario($_SESSION['user_id']);

echo json_encode(array(
    'success' => true,
    'historial' => $historial
));
?>