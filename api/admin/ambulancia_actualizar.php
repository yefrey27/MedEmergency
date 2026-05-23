<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

if (ob_get_level()) ob_end_clean();

header('Content-Type: application/json; charset=utf-8');

try {

    $raw = file_get_contents('php://input');
    error_log("📥 RAW INPUT: " . $raw);

    $data = json_decode($raw, true);

    if (!$data) {
        http_response_code(400);
        echo json_encode(['success'=>false,'message'=>'JSON inválido']);
        exit;
    }

    if (empty($data['id_ambulancia'])) {
        http_response_code(400);
        echo json_encode(['success'=>false,'message'=>'Falta id_ambulancia']);
        exit;
    }

    $idAmb = (int)$data['id_ambulancia'];

    $db = (new Database())->getConnection();
    $db->beginTransaction();

    // ======================================================
    // 1. OBTENER ASIGNACIONES ACTUALES
    // ======================================================
    $stmt = $db->prepare("SELECT id_conductor, id_paramedico FROM ambulancias WHERE id_ambulancia = :id");
    $stmt->execute([':id' => $idAmb]);
    $actual = $stmt->fetch(PDO::FETCH_ASSOC);

    $conductorActual = $actual['id_conductor'];
    $paramedicoActual = $actual['id_paramedico'];

    error_log("📋 Estado actual - Conductor: {$conductorActual}, Paramédico: {$paramedicoActual}");

    // ======================================================
    // 2. ACTUALIZAR DATOS BÁSICOS DE LA AMBULANCIA
    // ======================================================
    $sql = "UPDATE ambulancias SET
                placa = :placa,
                tipo_ambulancia = :tipo,
                marca = :marca,
                modelo = :modelo,
                anio = :anio
            WHERE id_ambulancia = :id";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':placa' => $data['placa'],
        ':tipo'  => $data['tipo_ambulancia'],
        ':marca' => $data['marca'],
        ':modelo'=> $data['modelo'],
        ':anio'  => $data['anio'] ?: null,
        ':id'    => $idAmb
    ]);

    error_log("🚑 Ambulancia $idAmb actualizada correctamente");

    // ======================================================
    // 3. GESTIONAR CONDUCTOR
    // ======================================================
    if (array_key_exists('id_conductor', $data)) {

        $conductorNuevo = !empty($data['id_conductor']) ? (int)$data['id_conductor'] : null;
        
        error_log("🚗 Procesando conductor - Actual: {$conductorActual}, Nuevo: {$conductorNuevo}");

        if ($conductorActual != $conductorNuevo) {

            if ($conductorActual) {
                $db->prepare("UPDATE conductores SET id_ambulancia = NULL WHERE id_conductor = :cid")
                   ->execute([':cid' => $conductorActual]);
                
                $db->prepare("UPDATE ambulancias SET id_conductor = NULL WHERE id_conductor = :cid")
                   ->execute([':cid' => $conductorActual]);
                
                error_log("✅ Conductor {$conductorActual} liberado");
            }

            if ($conductorNuevo) {
                $stmt = $db->prepare("SELECT id_conductor FROM conductores WHERE id_conductor = :cid");
                $stmt->execute([':cid' => $conductorNuevo]);
                
                if (!$stmt->fetch()) {
                    throw new Exception("Conductor {$conductorNuevo} no existe");
                }

                $db->prepare("UPDATE conductores SET id_ambulancia = NULL WHERE id_conductor = :cid")
                   ->execute([':cid' => $conductorNuevo]);
                
                $db->prepare("UPDATE ambulancias SET id_conductor = NULL WHERE id_conductor = :cid")
                   ->execute([':cid' => $conductorNuevo]);

                $db->prepare("UPDATE conductores SET id_ambulancia = :amb WHERE id_conductor = :cid")
                   ->execute([':amb' => $idAmb, ':cid' => $conductorNuevo]);
                
                $db->prepare("UPDATE ambulancias SET id_conductor = :cid WHERE id_ambulancia = :amb")
                   ->execute([':cid' => $conductorNuevo, ':amb' => $idAmb]);
                
                error_log("✅ Conductor {$conductorNuevo} asignado a ambulancia {$idAmb} (AMBAS TABLAS)");
            } else {
                $db->prepare("UPDATE ambulancias SET id_conductor = NULL WHERE id_ambulancia = :amb")
                   ->execute([':amb' => $idAmb]);
            }
        }
    }

    // ======================================================
    // 4. GESTIONAR PARAMÉDICO
    // ======================================================
    if (array_key_exists('id_paramedico', $data)) {

        $paramedicoNuevo = !empty($data['id_paramedico']) ? (int)$data['id_paramedico'] : null;
        
        error_log("⚕️ Procesando paramédico - Actual: {$paramedicoActual}, Nuevo: {$paramedicoNuevo}");

        if ($paramedicoActual != $paramedicoNuevo) {

            if ($paramedicoActual) {
                $db->prepare("UPDATE paramedicos SET id_ambulancia = NULL WHERE id_paramedico = :pid")
                   ->execute([':pid' => $paramedicoActual]);
                
                $db->prepare("UPDATE ambulancias SET id_paramedico = NULL WHERE id_paramedico = :pid")
                   ->execute([':pid' => $paramedicoActual]);
                
                error_log("✅ Paramédico {$paramedicoActual} liberado");
            }

            if ($paramedicoNuevo) {
                $stmt = $db->prepare("SELECT id_paramedico FROM paramedicos WHERE id_paramedico = :pid");
                $stmt->execute([':pid' => $paramedicoNuevo]);
                
                if (!$stmt->fetch()) {
                    throw new Exception("Paramédico {$paramedicoNuevo} no existe");
                }

                $db->prepare("UPDATE paramedicos SET id_ambulancia = NULL WHERE id_paramedico = :pid")
                   ->execute([':pid' => $paramedicoNuevo]);
                
                $db->prepare("UPDATE ambulancias SET id_paramedico = NULL WHERE id_paramedico = :pid")
                   ->execute([':pid' => $paramedicoNuevo]);

                $db->prepare("UPDATE paramedicos SET id_ambulancia = :amb WHERE id_paramedico = :pid")
                   ->execute([':amb' => $idAmb, ':pid' => $paramedicoNuevo]);
                
                $db->prepare("UPDATE ambulancias SET id_paramedico = :pid WHERE id_ambulancia = :amb")
                   ->execute([':pid' => $paramedicoNuevo, ':amb' => $idAmb]);
                
                error_log("✅ Paramédico {$paramedicoNuevo} asignado a ambulancia {$idAmb} (AMBAS TABLAS)");
            } else {
                $db->prepare("UPDATE ambulancias SET id_paramedico = NULL WHERE id_ambulancia = :amb")
                   ->execute([':amb' => $idAmb]);
            }
        }
    }

    // ======================================================
    // 5. CONFIRMAR CAMBIOS Y VERIFICAR
    // ======================================================
    $db->commit();

    $stmt = $db->prepare("
        SELECT 
            a.id_conductor AS amb_conductor,
            a.id_paramedico AS amb_paramedico,
            c.id_ambulancia AS conductor_amb,
            p.id_ambulancia AS paramedico_amb
        FROM ambulancias a
        LEFT JOIN conductores c ON c.id_conductor = a.id_conductor
        LEFT JOIN paramedicos p ON p.id_paramedico = a.id_paramedico
        WHERE a.id_ambulancia = :id
    ");
    $stmt->execute([':id' => $idAmb]);
    $verificacion = $stmt->fetch(PDO::FETCH_ASSOC);

    error_log("🎯 Verificación final: " . json_encode($verificacion));

    if ($verificacion['amb_conductor'] && $verificacion['conductor_amb'] != $idAmb) {
        error_log("⚠️ INCONSISTENCIA: Conductor {$verificacion['amb_conductor']} no tiene ambulancia {$idAmb}");
    }
    
    if ($verificacion['amb_paramedico'] && $verificacion['paramedico_amb'] != $idAmb) {
        error_log("⚠️ INCONSISTENCIA: Paramédico {$verificacion['amb_paramedico']} no tiene ambulancia {$idAmb}");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Ambulancia actualizada correctamente',
        'data' => [
            'id_ambulancia' => $idAmb,
            'id_conductor' => $verificacion['amb_conductor'],
            'id_paramedico' => $verificacion['amb_paramedico'],
            'verificacion' => $verificacion
        ]
    ]);
    exit;

} catch (Exception $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log("❌ ERROR en actualizar ambulancia: " . $e->getMessage());
    error_log($e->getTraceAsString());

    http_response_code(500);
    echo json_encode([
        'success'=>false,
        'message'=>'Error al actualizar ambulancia: '.$e->getMessage()
    ]);
    exit;
}
?>