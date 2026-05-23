<?php
chdir(__DIR__);
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json; charset=utf-8');

try {
    Auth::checkAccess(['usuario']);
    $user = $_SESSION['user_id'] ?? null;
    if (!$user) throw new Exception('No autenticado');

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->prepare("SELECT id_payment, token, brand, last4, exp_month, exp_year, holder_name, created_at FROM payment_methods WHERE id_usuario = ? ORDER BY created_at DESC");
        $stmt->execute([$user]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success'=>true,'methods'=>$rows]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        $id = intval($input['id_payment'] ?? 0);
        if (!$id) throw new Exception('id_payment requerido');

        $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id_payment = ? AND id_usuario = ?");
        $stmt->execute([$id, $user]);
        echo json_encode(['success'=>true,'deleted' => $stmt->rowCount()]);
        exit;
    }

    throw new Exception('Método no permitido');

} catch (Exception $e) {
    error_log("[payment_methods] ".$e->getMessage());
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}