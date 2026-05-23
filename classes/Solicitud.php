<?php
require_once __DIR__ . '/../config/database.php';

class Solicitud {
    private $conn;
    private $table = "solicitudes";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Crear nueva solicitud de ambulancia
     */
    public function crearSolicitud($datos) {
        try {
            if(!$this->conn) {
                return array('success' => false, 'message' => 'Sin conexión a base de datos');
            }
            
            $this->conn->beginTransaction();

            $precios = array(
                'basica' => 150000,
                'avanzada' => 280000,
                'uci_movil' => 450000
            );
            
            if(!isset($precios[$datos['tipo_ambulancia']])) {
                throw new Exception("Tipo de ambulancia no válido: " . $datos['tipo_ambulancia']);
            }
            
            $monto_estimado = $precios[$datos['tipo_ambulancia']];

            $referencia = isset($datos['referencia_ubicacion']) ? $datos['referencia_ubicacion'] : '';
            $dir_destino = isset($datos['direccion_destino']) ? $datos['direccion_destino'] : '';
            $lat_destino = isset($datos['latitud_destino']) ? $datos['latitud_destino'] : null;
            $lng_destino = isset($datos['longitud_destino']) ? $datos['longitud_destino'] : null;
            $aseguradora = isset($datos['aseguradora']) ? $datos['aseguradora'] : null;
            $poliza = isset($datos['numero_poliza']) ? $datos['numero_poliza'] : null;
            $nivel_urgencia = isset($datos['nivel_urgencia']) ? $datos['nivel_urgencia'] : 'media';

            $query = "INSERT INTO solicitudes 
                      (id_usuario, nombre_paciente, edad_paciente, tipo_emergencia, 
                       descripcion_emergencia, direccion_recogida, latitud_recogida, 
                       longitud_recogida, referencia_ubicacion, destino, direccion_destino, 
                       latitud_destino, longitud_destino, tipo_ambulancia_solicitada, 
                       metodo_pago, monto_estimado, aseguradora, numero_poliza, 
                       nivel_urgencia, estado)
                      VALUES 
                      (:id_usuario, :nombre_paciente, :edad_paciente, :tipo_emergencia,
                       :descripcion, :direccion_recogida, :lat_recogida, :lng_recogida,
                       :referencia, :destino, :dir_destino, :lat_destino, :lng_destino,
                       :tipo_ambulancia, :metodo_pago, :monto, :aseguradora, :poliza,
                       :nivel_urgencia, 'buscando_ambulancia')";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":id_usuario", $datos['id_usuario'], PDO::PARAM_INT);
            $stmt->bindParam(":nombre_paciente", $datos['nombre_paciente']);
            $stmt->bindParam(":edad_paciente", $datos['edad_paciente'], PDO::PARAM_INT);
            $stmt->bindParam(":tipo_emergencia", $datos['tipo_emergencia']);
            $stmt->bindParam(":descripcion", $datos['descripcion_emergencia']);
            $stmt->bindParam(":direccion_recogida", $datos['direccion_recogida']);
            $stmt->bindParam(":lat_recogida", $datos['latitud_recogida']);
            $stmt->bindParam(":lng_recogida", $datos['longitud_recogida']);
            $stmt->bindParam(":referencia", $referencia);
            $stmt->bindParam(":destino", $datos['destino']);
            $stmt->bindParam(":dir_destino", $dir_destino);
            $stmt->bindParam(":lat_destino", $lat_destino);
            $stmt->bindParam(":lng_destino", $lng_destino);
            $stmt->bindParam(":tipo_ambulancia", $datos['tipo_ambulancia']);
            $stmt->bindParam(":metodo_pago", $datos['metodo_pago']);
            $stmt->bindParam(":monto", $monto_estimado);
            $stmt->bindParam(":aseguradora", $aseguradora);
            $stmt->bindParam(":poliza", $poliza);
            $stmt->bindParam(":nivel_urgencia", $nivel_urgencia);
            
            if($stmt->execute()) {
                $id_solicitud = $this->conn->lastInsertId();
                
                $ambulancia = $this->buscarAmbulanciaDisponible(
                    $datos['latitud_recogida'],
                    $datos['longitud_recogida'],
                    $datos['tipo_ambulancia']
                );
                
                $ambulancia_asignada = false;
                
                if($ambulancia) {
                    $asignacion = $this->asignarAmbulancia($id_solicitud, $ambulancia['id_ambulancia']);
                    $ambulancia_asignada = $asignacion['success'];
                }
                
                $this->conn->commit();
                
                return array(
                    'success' => true,
                    'id_solicitud' => $id_solicitud,
                    'ambulancia_asignada' => $ambulancia_asignada,
                    'message' => 'Solicitud creada exitosamente'
                );
            } else {
                $this->conn->rollBack();
                $error = $stmt->errorInfo();
                return array(
                    'success' => false, 
                    'message' => 'Error al insertar solicitud',
                    'error_code' => $error[1],
                    'error_detail' => $error[2]
                );
            }
            
        } catch(Exception $e) {
            if($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Error en crearSolicitud: " . $e->getMessage());
            return array(
                'success' => false, 
                'message' => 'Error del sistema: ' . $e->getMessage(),
                'line' => $e->getLine()
            );
        }
    }

    
    /**
     * Buscar ambulancia disponible más cercana
     */
private function buscarAmbulanciaDisponible($latitud, $longitud, $tipo) {
    try {
        if(!is_numeric($latitud) || !is_numeric($longitud)) {
            error_log("Coordenadas inválidas: lat=$latitud, lon=$longitud");
            return null;
        }
        
        error_log("=== BUSCANDO AMBULANCIA ===");
        error_log("Ubicación: ($latitud, $longitud)");
        error_log("Tipo solicitado: $tipo");
        
        $query = "SELECT 
                  a.id_ambulancia,
                  a.placa,
                  a.tipo_ambulancia,
                  a.marca,
                  a.modelo,
                  a.latitud_actual,
                  a.longitud_actual,
                  c.id_conductor,
                  c.nombre_completo as conductor_nombre,
                  c.telefono as conductor_telefono,
                  c.disponible as conductor_disponible,
                  p.id_paramedico,
                  p.nombre_completo as paramedico_nombre,
                  p.telefono as paramedico_telefono,
                  p.disponible as paramedico_disponible,
                  (6371 * acos(
                      LEAST(1.0, 
                          cos(radians(:latitud)) * 
                          cos(radians(COALESCE(a.latitud_actual, 10.9878))) * 
                          cos(radians(COALESCE(a.longitud_actual, -74.7889)) - radians(:longitud)) + 
                          sin(radians(:latitud)) * 
                          sin(radians(COALESCE(a.latitud_actual, 10.9878)))
                      )
                  )) AS distancia
                  FROM ambulancias a
                  LEFT JOIN conductores c ON a.id_ambulancia = c.id_ambulancia AND c.estado = 'activo'
                  LEFT JOIN paramedicos p ON a.id_ambulancia = p.id_ambulancia AND p.estado = 'activo'
                  WHERE a.tipo_ambulancia = :tipo 
                  AND a.disponible = 1 
                  AND a.en_servicio = 0
                  AND a.estado = 'activo'
                  AND c.id_conductor IS NOT NULL
                  AND p.id_paramedico IS NOT NULL
                  HAVING distancia < 100
                  ORDER BY distancia ASC
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":latitud", $latitud, PDO::PARAM_STR);
        $stmt->bindParam(":longitud", $longitud, PDO::PARAM_STR);
        $stmt->bindParam(":tipo", $tipo, PDO::PARAM_STR);
        
        error_log("Ejecutando query...");
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $result = $stmt->fetch();
            error_log("✅ AMBULANCIA ENCONTRADA:");
            error_log("  - ID: " . $result['id_ambulancia']);
            error_log("  - Placa: " . $result['placa']);
            error_log("  - Distancia: " . round($result['distancia'], 2) . " km");
            error_log("  - Conductor: " . $result['conductor_nombre'] . " (ID: " . $result['id_conductor'] . ")");
            error_log("  - Paramédico: " . $result['paramedico_nombre'] . " (ID: " . $result['id_paramedico'] . ")");
            return $result;
        }
        
        error_log("⚠️ No se encontró ambulancia de tipo '$tipo', buscando cualquier tipo...");
        
        $query = "SELECT 
                  a.id_ambulancia,
                  a.placa,
                  a.tipo_ambulancia,
                  a.marca,
                  a.modelo,
                  a.latitud_actual,
                  a.longitud_actual,
                  c.id_conductor,
                  c.nombre_completo as conductor_nombre,
                  c.telefono as conductor_telefono,
                  p.id_paramedico,
                  p.nombre_completo as paramedico_nombre,
                  p.telefono as paramedico_telefono,
                  (6371 * acos(
                      LEAST(1.0, 
                          cos(radians(:latitud)) * 
                          cos(radians(COALESCE(a.latitud_actual, 10.9878))) * 
                          cos(radians(COALESCE(a.longitud_actual, -74.7889)) - radians(:longitud)) + 
                          sin(radians(:latitud)) * 
                          sin(radians(COALESCE(a.latitud_actual, 10.9878)))
                      )
                  )) AS distancia
                  FROM ambulancias a
                  LEFT JOIN conductores c ON a.id_ambulancia = c.id_ambulancia AND c.estado = 'activo'
                  LEFT JOIN paramedicos p ON a.id_ambulancia = p.id_ambulancia AND p.estado = 'activo'
                  WHERE a.disponible = 1 
                  AND a.en_servicio = 0
                  AND a.estado = 'activo'
                  AND c.id_conductor IS NOT NULL
                  AND p.id_paramedico IS NOT NULL
                  HAVING distancia < 100
                  ORDER BY 
                      CASE a.tipo_ambulancia
                          WHEN :tipo THEN 1
                          ELSE 2
                      END,
                      distancia ASC
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":latitud", $latitud, PDO::PARAM_STR);
        $stmt->bindParam(":longitud", $longitud, PDO::PARAM_STR);
        $stmt->bindParam(":tipo", $tipo, PDO::PARAM_STR);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $result = $stmt->fetch();
            error_log("✅ AMBULANCIA ALTERNATIVA ENCONTRADA:");
            error_log("  - ID: " . $result['id_ambulancia']);
            error_log("  - Placa: " . $result['placa']);
            error_log("  - Tipo: " . $result['tipo_ambulancia']);
            error_log("  - Distancia: " . round($result['distancia'], 2) . " km");
            return $result;
        }
        
        error_log("❌ NO SE ENCONTRÓ NINGUNA AMBULANCIA DISPONIBLE");
        error_log("Verifica que:");
        error_log("  1. Haya ambulancias con disponible=1 y en_servicio=0");
        error_log("  2. Las ambulancias tengan conductores y paramédicos asignados");
        error_log("  3. Conductores y paramédicos estén activos");
        
        return null;
        
    } catch(Exception $e) {
        error_log("❌ ERROR en buscarAmbulanciaDisponible: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return null;
    }
}
    /**
     * Asignar ambulancia a solicitud
     */
    public function asignarAmbulancia($id_solicitud, $id_ambulancia) {
        try {
            $this->conn->beginTransaction();
            
            $query = "SELECT a.id_ambulancia,
                      (SELECT id_conductor FROM conductores 
                       WHERE id_ambulancia = a.id_ambulancia LIMIT 1) as id_conductor,
                      (SELECT id_paramedico FROM paramedicos 
                       WHERE id_ambulancia = a.id_ambulancia LIMIT 1) as id_paramedico
                      FROM ambulancias a
                      WHERE a.id_ambulancia = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_ambulancia);
            $stmt->execute();
            $ambulancia = $stmt->fetch();
            
            if(!$ambulancia) {
                $this->conn->rollBack();
                return array('success' => false, 'message' => 'Ambulancia no encontrada');
            }
            
            $query = "UPDATE " . $this->table . " 
                      SET id_ambulancia = :id_ambulancia,
                          id_conductor = :id_conductor,
                          id_paramedico = :id_paramedico,
                          estado = 'asignada',
                          fecha_asignacion = NOW()
                      WHERE id_solicitud = :id_solicitud";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_ambulancia", $id_ambulancia);
            $stmt->bindParam(":id_conductor", $ambulancia['id_conductor']);
            $stmt->bindParam(":id_paramedico", $ambulancia['id_paramedico']);
            $stmt->bindParam(":id_solicitud", $id_solicitud);
            $stmt->execute();
            
            $query = "UPDATE ambulancias 
                      SET disponible = 0, en_servicio = 1 
                      WHERE id_ambulancia = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_ambulancia);
            $stmt->execute();
            
            $query = "INSERT INTO notificaciones 
                      (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                      VALUES ('conductor', :id, 'nueva_solicitud', 
                              'Nueva Solicitud', 'Tienes una nueva solicitud de emergencia')";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $ambulancia['id_conductor']);
            $stmt->execute();
            
            $this->conn->commit();
            return array('success' => true, 'message' => 'Ambulancia asignada');
            
        } catch(Exception $e) {
            $this->conn->rollBack();
            error_log("Error en asignarAmbulancia: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al asignar ambulancia');
        }
    }

    /**
     * Obtener solicitud por ID
     */
    public function obtenerPorId($id) {
        $query = "SELECT s.*, 
                  u.nombre_completo as usuario_nombre, u.telefono as usuario_telefono,
                  u.tipo_sangre, u.alergias, u.enfermedades_cronicas,
                  a.placa, a.tipo_ambulancia, a.marca, a.modelo,
                  c.nombre_completo as conductor_nombre, c.telefono as conductor_telefono,
                  p.nombre_completo as paramedico_nombre, p.telefono as paramedico_telefono
                  FROM " . $this->table . " s
                  LEFT JOIN usuarios u ON s.id_usuario = u.id_usuario
                  LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                  LEFT JOIN conductores c ON s.id_conductor = c.id_conductor
                  LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico
                  WHERE s.id_solicitud = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Obtener todas las solicitudes con filtros
     */
    public function obtenerTodas($filtros = array()) {
        $query = "SELECT s.*, 
                  u.nombre_completo as usuario_nombre,
                  a.placa,
                  c.nombre_completo as conductor_nombre,
                  p.nombre_completo as paramedico_nombre
                  FROM " . $this->table . " s
                  LEFT JOIN usuarios u ON s.id_usuario = u.id_usuario
                  LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                  LEFT JOIN conductores c ON s.id_conductor = c.id_conductor
                  LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico
                  WHERE 1=1";
        
        $params = array();
        
        if(isset($filtros['estado'])) {
            $query .= " AND s.estado = :estado";
            $params[':estado'] = $filtros['estado'];
        }
        
        if(isset($filtros['id_usuario'])) {
            $query .= " AND s.id_usuario = :id_usuario";
            $params[':id_usuario'] = $filtros['id_usuario'];
        }
        
        if(isset($filtros['fecha_desde'])) {
            $query .= " AND DATE(s.fecha_solicitud) >= :fecha_desde";
            $params[':fecha_desde'] = $filtros['fecha_desde'];
        }
        
        if(isset($filtros['fecha_hasta'])) {
            $query .= " AND DATE(s.fecha_solicitud) <= :fecha_hasta";
            $params[':fecha_hasta'] = $filtros['fecha_hasta'];
        }
        
        $query .= " ORDER BY s.fecha_solicitud DESC";
        
        if(isset($filtros['limite'])) {
            $query .= " LIMIT :limite";
        }
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        if(isset($filtros['limite'])) {
            $stmt->bindValue(':limite', $filtros['limite'], PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Obtener solicitudes del conductor
     */
    public function obtenerSolicitudesConductor($id_conductor) {
        $query = "SELECT s.*, 
                  u.nombre_completo as usuario_nombre, u.telefono as usuario_telefono,
                  u.tipo_sangre as tipo_sangre_paciente,
                  a.placa,
                  p.nombre_completo as paramedico_nombre
                  FROM " . $this->table . " s
                  LEFT JOIN usuarios u ON s.id_usuario = u.id_usuario
                  LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                  LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico
                  WHERE s.id_conductor = :id
                  AND s.estado NOT IN ('completada', 'cancelada')
                  ORDER BY s.fecha_solicitud DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_conductor);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Obtener historial de usuario
     */
    public function obtenerHistorialUsuario($id_usuario) {
        $query = "SELECT s.*, 
                  a.placa, a.tipo_ambulancia,
                  c.nombre_completo as conductor_nombre,
                  p.nombre_completo as paramedico_nombre
                  FROM " . $this->table . " s
                  LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                  LEFT JOIN conductores c ON s.id_conductor = c.id_conductor
                  LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico
                  WHERE s.id_usuario = :id
                  ORDER BY s.fecha_solicitud DESC
                  LIMIT 50";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_usuario);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Aceptar solicitud (conductor)
     */
    public function aceptarSolicitud($id_solicitud, $id_conductor) {
        try {
            $query = "UPDATE " . $this->table . " 
                      SET estado = 'aceptada',
                          fecha_aceptacion = NOW()
                      WHERE id_solicitud = :id_solicitud
                      AND id_conductor = :id_conductor
                      AND estado = 'asignada'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_solicitud", $id_solicitud);
            $stmt->bindParam(":id_conductor", $id_conductor);
            
            if($stmt->execute() && $stmt->rowCount() > 0) {
                $query = "INSERT INTO notificaciones 
                          (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                          SELECT 'usuario', id_usuario, 'solicitud_aceptada', 
                                 'Solicitud Aceptada', 'Tu solicitud ha sido aceptada'
                          FROM solicitudes WHERE id_solicitud = :id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":id", $id_solicitud);
                $stmt->execute();
                
                return array('success' => true, 'message' => 'Solicitud aceptada');
            }
            
            return array('success' => false, 'message' => 'No se pudo aceptar la solicitud');
            
        } catch(Exception $e) {
            error_log("Error en aceptarSolicitud: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al aceptar solicitud');
        }
    }

    /**
     * Actualizar estado de solicitud
     */
    public function actualizarEstado($id_solicitud, $nuevo_estado) {
        try {
            $estados_validos = array(
                'buscando_ambulancia', 'asignada', 'aceptada', 'en_camino', 
                'en_ubicacion', 'paciente_abordado', 'en_traslado', 
                'llegada_destino', 'completada', 'cancelada'
            );
            
            if(!in_array($nuevo_estado, $estados_validos)) {
                return array('success' => false, 'message' => 'Estado inválido');
            }
            
            $campos_fecha = array(
                'en_camino' => 'fecha_inicio_traslado',
                'en_ubicacion' => 'fecha_llegada_recogida',
                'paciente_abordado' => 'fecha_paciente_abordado',
                'llegada_destino' => 'fecha_llegada_destino',
                'completada' => 'fecha_finalizacion'
            );
            
            $query = "UPDATE " . $this->table . " SET estado = :estado";
            
            if(isset($campos_fecha[$nuevo_estado])) {
                $query .= ", " . $campos_fecha[$nuevo_estado] . " = NOW()";
            }
            
            $query .= " WHERE id_solicitud = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":estado", $nuevo_estado);
            $stmt->bindParam(":id", $id_solicitud);
            
            if($stmt->execute()) {
                if($nuevo_estado == 'completada') {
                    $this->liberarAmbulancia($id_solicitud);
                }
                
                return array('success' => true, 'message' => 'Estado actualizado');
            }
            
            return array('success' => false, 'message' => 'Error al actualizar');
            
        } catch(Exception $e) {
            error_log("Error en actualizarEstado: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al actualizar estado');
        }
    }

    /**
     * Liberar ambulancia al completar servicio
     */
    private function liberarAmbulancia($id_solicitud) {
        $query = "UPDATE ambulancias a
                  INNER JOIN solicitudes s ON a.id_ambulancia = s.id_ambulancia
                  SET a.disponible = 1, a.en_servicio = 0
                  WHERE s.id_solicitud = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_solicitud);
        $stmt->execute();
    }

    /**
     * Cancelar solicitud
     */
    public function cancelarSolicitud($id_solicitud, $motivo) {
        try {
            $this->conn->beginTransaction();
            
            $query = "UPDATE " . $this->table . " 
                      SET estado = 'cancelada',
                          motivo_cancelacion = :motivo,
                          fecha_cancelacion = NOW()
                      WHERE id_solicitud = :id
                      AND estado NOT IN ('completada', 'cancelada')";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":motivo", $motivo);
            $stmt->bindParam(":id", $id_solicitud);
            
            if($stmt->execute() && $stmt->rowCount() > 0) {
                $this->liberarAmbulancia($id_solicitud);
                $this->conn->commit();
                return array('success' => true, 'message' => 'Solicitud cancelada');
            }
            
            $this->conn->rollBack();
            return array('success' => false, 'message' => 'No se pudo cancelar');
            
        } catch(Exception $e) {
            $this->conn->rollBack();
            error_log("Error en cancelarSolicitud: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al cancelar');
        }
    }

    /**
     * Calcular costo final
     */
    public function calcularCosto($id_solicitud) {
        $query = "SELECT monto_estimado, 
                  TIMESTAMPDIFF(MINUTE, fecha_inicio_traslado, fecha_finalizacion) as duracion_minutos
                  FROM " . $this->table . "
                  WHERE id_solicitud = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_solicitud);
        $stmt->execute();
        $solicitud = $stmt->fetch();
        
        if(!$solicitud) {
            return 0;
        }
        
        $costo_base = $solicitud['monto_estimado'];
        $duracion = $solicitud['duracion_minutos'] ?? 0;
        
        $costo_adicional = 0;
        if($duracion > 30) {
            $costo_adicional = ($duracion - 30) * 2000;
        }
        
        return $costo_base + $costo_adicional;
    }

    /**
     * Obtener estadísticas generales
     */
    public function obtenerEstadisticas($filtros = array()) {
        $query = "SELECT 
                  COUNT(*) as total_solicitudes,
                  SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
                  SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas,
                  SUM(CASE WHEN estado NOT IN ('completada', 'cancelada') THEN 1 ELSE 0 END) as activas,
                  AVG(monto_estimado) as promedio_costo,
                  AVG(TIMESTAMPDIFF(MINUTE, fecha_solicitud, fecha_asignacion)) as tiempo_asignacion_promedio
                  FROM " . $this->table . "
                  WHERE 1=1";
        
        $params = array();
        
        if(isset($filtros['fecha_desde'])) {
            $query .= " AND DATE(fecha_solicitud) >= :fecha_desde";
            $params[':fecha_desde'] = $filtros['fecha_desde'];
        }
        
        if(isset($filtros['fecha_hasta'])) {
            $query .= " AND DATE(fecha_solicitud) <= :fecha_hasta";
            $params[':fecha_hasta'] = $filtros['fecha_hasta'];
        }
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetch();
    }
}
?>