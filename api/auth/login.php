<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('success' => false, 'message' => 'Método no permitido'));
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if(!isset($data['email']) || !isset($data['password']) || !isset($data['user_type'])) {
    echo json_encode(array('success' => false, 'message' => 'Datos incompletos'));
    exit();
}

$auth = new Auth();
$result = array();

switch($data['user_type']) {
    case 'usuario':
        $result = $auth->loginUsuario($data['email'], $data['password']);
        break;
    case 'conductor':
        $result = $auth->loginConductor($data['email'], $data['password']);
        break;
    case 'paramedico':
        $result = $auth->loginParamedico($data['email'], $data['password']);
        break;
    case 'admin':
        $result = $auth->loginAdmin($data['email'], $data['password']);
        break;
    default:
        $result = array('success' => false, 'message' => 'Tipo de usuario inválido');
}

echo json_encode($result);
?>