<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

try {
    $db = (new Database())->getConnection();

    $where = "";
    if (isset($_GET['disponibles']) && $_GET['disponibles'] == 1) {
        $where = "WHERE c.disponible = 1 AND c.estado = 'activo'";
    }

    $sql = "SELECT 
                c.id_conductor,
                c.nombre_completo,
                c.cedula,
                c.telefono,
                c.email,
                c.numero_licencia,
                c.id_ambulancia,
                c.disponible,
                c.estado
            FROM conductores c
            $where
            ORDER BY c.nombre_completo ASC";

    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $conductores = array_map(function($c){
        return [
            'id_usuario' => (int)$c['id_conductor'],
            'nombre_completo' => $c['nombre_completo'],
            'documento' => $c['cedula'],
            'telefono' => $c['telefono'],
            'email' => $c['email'],
            'licencia_conducir' => $c['numero_licencia'],
            'ambulancia_placa' => null,
            'id_ambulancia' => $c['id_ambulancia'] ? (int)$c['id_ambulancia'] : null,
            'activo' => ($c['estado'] === 'activo') ? 1 : 0,
            'disponible' => (int)$c['disponible']
        ];
    }, $rows);

    if (!isset($_GET['disponibles'])) {
        foreach ($conductores as &$c) {
            if ($c['id_ambulancia']) {
                $stmt = $db->prepare("SELECT placa FROM ambulancias WHERE id_ambulancia = :id LIMIT 1");
                $stmt->execute([':id'=>$c['id_ambulancia']]);
                $a = $stmt->fetch(PDO::FETCH_ASSOC);
                $c['ambulancia_placa'] = $a ? $a['placa'] : null;
            }
        }
    }

    jsonResponse(['success'=>true,'conductores'=>$conductores]);
} catch (Exception $e) {
    error_log("CONDUCTORES_LISTAR_ERROR: " . $e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al listar conductores'],500);
}