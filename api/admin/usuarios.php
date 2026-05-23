<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $estado = isset($_GET['estado']) ? trim($_GET['estado']) : '';
    $fecha_from = isset($_GET['fecha_from']) ? trim($_GET['fecha_from']) : '';
    $fecha_to = isset($_GET['fecha_to']) ? trim($_GET['fecha_to']) : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = "(nombre_completo LIKE :q OR email LIKE :q OR telefono LIKE :q)";
        $params[':q'] = "%$q%";
    }

    if ($estado !== '') {
        $where[] = "estado = :estado";
        $params[':estado'] = $estado;
    }

    if ($fecha_from !== '') {
        $where[] = "DATE(fecha_registro) >= :fecha_from";
        $params[':fecha_from'] = $fecha_from;
    }

    if ($fecha_to !== '') {
        $where[] = "DATE(fecha_registro) <= :fecha_to";
        $params[':fecha_to'] = $fecha_to;
    }

    $where_sql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM usuarios $where_sql");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $sql = "SELECT id_usuario, nombre_completo, email, telefono, tipo_sangre, fecha_registro, estado
            FROM usuarios
            $where_sql
            ORDER BY fecha_registro DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'total' => $total,
        'usuarios' => $usuarios
    ]);

} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'Error: '.$e->getMessage()]);
}