<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $raw = file_get_contents('php://input');
    error_log("📥 RAW INPUT: " . $raw);

    $data = json_decode($raw, true);

    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'JSON inválido']);
        exit;
    }

    $db = (new Database())->getConnection();
    $db->beginTransaction();

    $idConductor = !empty($data['id_conductor']) ? (int)$data['id_conductor'] : null;
    $idParamedico = !empty($data['id_paramedico']) ? (int)$data['id_paramedico'] : null;

    error_log("📋 IDs recibidos - Conductor: {$idConductor}, Paramédico: {$idParamedico}");

    // ======================================================
    // 1. VERIFICAR QUE CONDUCTOR/PARAMÉDICO EXISTEN
    // ======================================================
    if ($idConductor) {
        $stmt = $db->prepare("SELECT id_conductor FROM conductores WHERE id_conductor = :id");
        $stmt->execute([':id' => $idConductor]);
        if (!$stmt->fetch()) {
            throw new Exception("Conductor {$idConductor} no existe");
        }
        
        $db->prepare("UPDATE conductores SET id_ambulancia = NULL WHERE id_conductor = :id")
           ->execute([':id' => $idConductor]);
    }

    if ($idParamedico) {
        $stmt = $db->prepare("SELECT id_paramedico FROM paramedicos WHERE id_paramedico = :id");
        $stmt->execute([':id' => $idParamedico]);
        if (!$stmt->fetch()) {
            throw new Exception("Paramédico {$idParamedico} no existe");
        }
        
        $db->prepare("UPDATE paramedicos SET id_ambulancia = NULL WHERE id_paramedico = :id")
           ->execute([':id' => $idParamedico]);
    }

    // ======================================================
    // 2. CREAR AMBULANCIA CON ASIGNACIONES
    // ======================================================
    $sql = "INSERT INTO ambulancias 
                (placa, tipo_ambulancia, marca, modelo, anio, id_conductor, id_paramedico)
            VALUES 
                (:placa, :tipo, :marca, :modelo, :anio, :id_conductor, :id_paramedico)";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':placa'         => $data['placa'],
        ':tipo'          => $data['tipo_ambulancia'],
        ':marca'         => $data['marca'],
        ':modelo'        => $data['modelo'],
        ':anio'          => $data['anio'] ?: null,
        ':id_conductor'  => $idConductor,
        ':id_paramedico' => $idParamedico
    ]);

    $idAmb = $db->lastInsertId();
    error_log("🚑 Ambulancia creada ID = {$idAmb}");

    // ======================================================
    // 3. ACTUALIZAR TABLAS CONDUCTOR Y PARAMÉDICO
    // ======================================================
    if ($idConductor) {
        $db->prepare("UPDATE conductores SET id_ambulancia = :amb WHERE id_conductor = :cid")
           ->execute([':amb' => $idAmb, ':cid' => $idConductor]);
        error_log("✅ Conductor {$idConductor} asignado a ambulancia {$idAmb}");
    }

    if ($idParamedico) {
        $db->prepare("UPDATE paramedicos SET id_ambulancia = :amb WHERE id_paramedico = :pid")
           ->execute([':amb' => $idAmb, ':pid' => $idParamedico]);
        error_log("✅ Paramédico {$idParamedico} asignado a ambulancia {$idAmb}");
    }

    // ======================================================
    // 4. CONFIRMAR CAMBIOS
    // ======================================================
    $db->commit();

    // Verificar estado final
    $stmt = $db->prepare("
        SELECT 
            a.id_ambulancia,
            a.id_conductor,
            a.id_paramedico,
            c.nombre_completo AS conductor_nombre,
            p.nombre_completo AS paramedico_nombre
        FROM ambulancias a
        LEFT JOIN conductores c ON c.id_ambulancia = a.id_ambulancia
        LEFT JOIN paramedicos p ON p.id_ambulancia = a.id_ambulancia
        WHERE a.id_ambulancia = :id
    ");
    $stmt->execute([':id' => $idAmb]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

    error_log("🎯 Verificación final: " . json_encode($resultado));

    echo json_encode([
        'success' => true,
        'message' => 'Ambulancia creada correctamente',
        'id_ambulancia' => $idAmb,
        'data' => $resultado
    ]);

} catch (Exception $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log("❌ ERROR CREAR AMBULANCIA: " . $e->getMessage());
    error_log($e->getTraceAsString());

    echo json_encode([
        'success' => false,
        'message' => 'Error al crear ambulancia: ' . $e->getMessage()
    ]);
}
?>