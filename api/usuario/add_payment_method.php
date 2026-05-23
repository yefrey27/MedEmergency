<?php
chdir(__DIR__);
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json; charset=utf-8');

try {
    Auth::checkAccess(['usuario']);

    if (!isset($_SESSION['user_id'])) throw new Exception('No autenticado');

    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) throw new Exception('JSON inválido');

    $holder = trim($input['holder_name'] ?? '');
    $card = preg_replace('/\D/','', ($input['card_number'] ?? ''));
    $exp_month = intval($input['exp_month'] ?? 0);
    $exp_year = intval($input['exp_year'] ?? 0);
    $brand = trim($input['brand'] ?? '');

    if (!$holder || strlen($card) < 12 || $exp_month < 1 || $exp_month > 12 || $exp_year < 2023) {
        throw new Exception('Datos de tarjeta incompletos o inválidos (demo).');
    }

    $last4 = substr($card, -4);
    $token = bin2hex(random_bytes(16));

    $stmt = $pdo->prepare("
        INSERT INTO payment_methods (id_usuario, token, brand, last4, exp_month, exp_year, holder_name)
        VALUES (:id_usuario, :token, :brand, :last4, :exp_month, :exp_year, :holder_name)
    ");
    $stmt->execute([
        ':id_usuario' => $_SESSION['user_id'],
        ':token' => $token,
        ':brand' => $brand,
        ':last4' => $last4,
        ':exp_month' => $exp_month,
        ':exp_year' => $exp_year,
        ':holder_name' => $holder
    ]);

    echo json_encode(['success' => true, 'message' => 'Tarjeta guardada (modo demo)', 'id_payment' => $pdo->lastInsertId()]);

} catch (Exception $e) {
    error_log("[add_payment_method] ".$e->getMessage());
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}