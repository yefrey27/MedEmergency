<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

try {
    $db = (new Database())->getConnection();

    $sql = "SELECT 
                a.id_ambulancia,
                a.placa,
                a.tipo_ambulancia,
                a.marca,
                a.modelo,
                a.anio,
                a.equipamiento,
                a.disponible,
                a.en_servicio,
                a.estado,
                a.latitud_actual,
                a.longitud_actual,

                c.id_conductor,
                c.nombre_completo AS conductor_nombre,

                p.id_paramedico,
                p.nombre_completo AS paramedico_nombre

            FROM ambulancias a

            LEFT JOIN conductores c 
                ON c.id_ambulancia = a.id_ambulancia

            LEFT JOIN paramedicos p 
                ON p.id_ambulancia = a.id_ambulancia

            ORDER BY a.fecha_registro DESC";

    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $ambulancias = array_map(function($a){
        return [
            'id_ambulancia' => (int)$a['id_ambulancia'],
            'placa' => $a['placa'],
            'tipo_ambulancia' => $a['tipo_ambulancia'],
            'marca' => $a['marca'],
            'modelo' => $a['modelo'],
            'anio' => $a['anio'],
            'equipamiento' => $a['equipamiento'],
            'disponible' => (int)$a['disponible'],
            'en_servicio' => (int)$a['en_servicio'],
            'estado' => $a['estado'],
            'latitud_actual' => $a['latitud_actual'],
            'longitud_actual' => $a['longitud_actual'],

            'id_conductor' => $a['id_conductor'] ? (int)$a['id_conductor'] : null,
            'conductor_nombre' => $a['conductor_nombre'] ?? null,

            'id_paramedico' => $a['id_paramedico'] ? (int)$a['id_paramedico'] : null,
            'paramedico_nombre' => $a['paramedico_nombre'] ?? null
        ];
    }, $rows);

    jsonResponse(['success' => true, 'ambulancias' => $ambulancias]);

} catch (Exception $e) {
    error_log("AMBULANCIAS_LISTAR_ERROR: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error al listar ambulancias'], 500);
}