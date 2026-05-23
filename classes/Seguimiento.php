<?php
require_once __DIR__ . '/../config/database.php';

class Seguimiento {
    private $conn;
    private $table = "seguimiento_tiempo_real";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener ambulancias cercanas
     */
    public function obtenerAmbulanciasCercanas($latitud, $longitud, $radio_km = 50) {
        if(!is_numeric($latitud) || !is_numeric($longitud)) {
            error_log("Seguimiento: Coordenadas inválidas - lat=$latitud, lon=$longitud");
            return array();
        }
        
        if($latitud == 0 || $longitud == 0) {
            error_log("Seguimiento: Coordenadas cero detectadas");
            return array();
        }
        
        try {
            $query = "SELECT 
                      a.id_ambulancia,
                      a.placa,
                      a.tipo_ambulancia,
                      a.marca,
                      a.modelo,
                      a.capacidad_pacientes,
                      a.disponible,
                      a.en_servicio,
                      a.estado,
                      a.latitud_actual,
                      a.longitud_actual,
                      a.velocidad_actual,
                      c.id_conductor,
                      c.nombre_completo as conductor_nombre,
                      c.telefono as conductor_telefono,
                      p.id_paramedico,
                      p.nombre_completo as paramedico_nombre,
                      p.telefono as paramedico_telefono,
                      p.nivel_certificacion,
                      (6371 * acos(
                          LEAST(1.0,
                              cos(radians(:latitud)) * 
                              cos(radians(COALESCE(a.latitud_actual, :latitud2))) * 
                              cos(radians(COALESCE(a.longitud_actual, :longitud2)) - radians(:longitud)) + 
                              sin(radians(:latitud)) * 
                              sin(radians(COALESCE(a.latitud_actual, :latitud2)))
                          )
                      )) AS distancia,
                      CASE 
                        WHEN a.en_servicio = 1 THEN 'En servicio'
                        WHEN a.disponible = 0 THEN 'No disponible'
                        ELSE 'Disponible'
                      END as estado_texto
                      FROM ambulancias a
                      LEFT JOIN conductores c ON a.id_ambulancia = c.id_ambulancia
                      LEFT JOIN paramedicos p ON a.id_ambulancia = p.id_ambulancia
                      WHERE a.estado = 'activo'
                      AND a.latitud_actual IS NOT NULL
                      AND a.longitud_actual IS NOT NULL
                      HAVING distancia < :radio
                      ORDER BY 
                          CASE WHEN a.disponible = 1 AND a.en_servicio = 0 THEN 0 ELSE 1 END,
                          distancia ASC";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindValue(":latitud", $latitud, PDO::PARAM_STR);
            $stmt->bindValue(":latitud2", $latitud, PDO::PARAM_STR);
            $stmt->bindValue(":longitud", $longitud, PDO::PARAM_STR);
            $stmt->bindValue(":longitud2", $longitud, PDO::PARAM_STR);
            $stmt->bindValue(":radio", $radio_km, PDO::PARAM_INT);
            
            $stmt->execute();
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("Seguimiento: Búsqueda en radio de {$radio_km}km desde ($latitud, $longitud)");
            error_log("Seguimiento: " . count($resultado) . " ambulancias encontradas");
            
            return $resultado;
            
        } catch(Exception $e) {
            error_log("Error en obtenerAmbulanciasCercanas: " . $e->getMessage());
            return array();
        }
    }

    /**
     * Actualizar ubicación de ambulancia en tiempo real
     */
    public function actualizarUbicacion($id_solicitud, $id_ambulancia, $datos) {
        try {
            $query = "SELECT latitud_recogida, longitud_recogida, estado 
                      FROM solicitudes WHERE id_solicitud = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_solicitud);
            $stmt->execute();
            $solicitud = $stmt->fetch();
            
            if(!$solicitud) {
                return array('success' => false, 'message' => 'Solicitud no encontrada');
            }
            
            $distancia = $this->calcularDistancia(
                $datos['latitud'],
                $datos['longitud'],
                $solicitud['latitud_recogida'],
                $solicitud['longitud_recogida']
            );
            
            $velocidad = isset($datos['velocidad']) && $datos['velocidad'] > 0 
                ? $datos['velocidad'] 
                : 40;
            
            $tiempo_estimado = $distancia > 0 ? ($distancia / $velocidad) * 3600 : 0;
            
            $query = "INSERT INTO " . $this->table . " 
                      (id_solicitud, id_ambulancia, latitud, longitud, velocidad, 
                       rumbo, distancia_restante, tiempo_estimado_llegada)
                      VALUES 
                      (:id_solicitud, :id_ambulancia, :lat, :lng, :velocidad,
                       :rumbo, :distancia, :tiempo)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_solicitud", $id_solicitud);
            $stmt->bindParam(":id_ambulancia", $id_ambulancia);
            $stmt->bindParam(":lat", $datos['latitud']);
            $stmt->bindParam(":lng", $datos['longitud']);
            $stmt->bindParam(":velocidad", $velocidad);
            $stmt->bindParam(":rumbo", $datos['rumbo']);
            $stmt->bindParam(":distancia", $distancia);
            $stmt->bindParam(":tiempo", $tiempo_estimado);
            $stmt->execute();
            
            $query = "UPDATE ambulancias 
                      SET latitud_actual = :lat,
                          longitud_actual = :lng,
                          velocidad_actual = :velocidad,
                          rumbo_actual = :rumbo
                      WHERE id_ambulancia = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":lat", $datos['latitud']);
            $stmt->bindParam(":lng", $datos['longitud']);
            $stmt->bindParam(":velocidad", $velocidad);
            $stmt->bindParam(":rumbo", $datos['rumbo']);
            $stmt->bindParam(":id", $id_ambulancia);
            $stmt->execute();
            
            if($distancia < 0.1 && $solicitud['estado'] == 'en_camino') {
                $this->notificarLlegada($id_solicitud);
            }
            
            return array(
                'success' => true,
                'distancia_restante' => round($distancia, 2),
                'tiempo_estimado' => round($tiempo_estimado),
                'mensaje' => 'Ubicación actualizada'
            );
            
        } catch(Exception $e) {
            error_log("Error en actualizarUbicacion: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al actualizar ubicación');
        }
    }

    /**
     * Obtener última ubicación de ambulancia
     */
    public function obtenerUbicacionActual($id_solicitud) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE id_solicitud = :id 
                  ORDER BY timestamp DESC 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_solicitud);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return array('success' => true, 'data' => $stmt->fetch());
        }
        
        return array('success' => false, 'message' => 'No hay datos de ubicación');
    }

    /**
     * Obtener historial de ubicaciones
     */
    public function obtenerHistorialUbicaciones($id_solicitud, $desde = null) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE id_solicitud = :id";
        
        if($desde) {
            $query .= " AND timestamp > :desde";
        }
        
        $query .= " ORDER BY timestamp ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_solicitud);
        
        if($desde) {
            $stmt->bindParam(":desde", $desde);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Calcular distancia entre dos puntos
     */
    private function calcularDistancia($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371;
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $earth_radius * $c;
        
        return $distance;
    }

    /**
     * Notificar llegada de ambulancia
     */
    private function notificarLlegada($id_solicitud) {
        try {
            $query = "UPDATE solicitudes 
                      SET estado = 'en_ubicacion',
                          fecha_llegada_recogida = NOW()
                      WHERE id_solicitud = :id 
                      AND estado = 'en_camino'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_solicitud);
            $stmt->execute();
            
            $query = "SELECT id_usuario FROM solicitudes WHERE id_solicitud = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_solicitud);
            $stmt->execute();
            $solicitud = $stmt->fetch();
            
            if($solicitud) {
                $query = "INSERT INTO notificaciones 
                          (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                          VALUES ('usuario', :id, 'llegada', 'Ambulancia en Ubicación', 
                                  'La ambulancia ha llegado a tu ubicación')";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":id", $solicitud['id_usuario']);
                $stmt->execute();
            }
        } catch(Exception $e) {
            error_log("Error en notificarLlegada: " . $e->getMessage());
        }
    }

    /**
     * Obtener datos de seguimiento para el mapa
     */
    public function obtenerDatosMapa($id_solicitud) {
        try {
            $query = "SELECT 
                      s.id_solicitud,
                      s.estado,
                      s.latitud_recogida,
                      s.longitud_recogida,
                      s.latitud_destino,
                      s.longitud_destino,
                      s.direccion_recogida,
                      s.direccion_destino,
                      s.nombre_paciente,
                      s.tipo_emergencia,
                      COALESCE(a.latitud_actual, s.latitud_recogida) as ambulancia_lat,
                      COALESCE(a.longitud_actual, s.longitud_recogida) as ambulancia_lng,
                      a.placa,
                      a.tipo_ambulancia,
                      a.velocidad_actual,
                      c.nombre_completo as conductor,
                      c.telefono as conductor_telefono,
                      p.nombre_completo as paramedico,
                      p.telefono as paramedico_telefono,
                      COALESCE(
                          (SELECT distancia_restante 
                           FROM seguimiento_tiempo_real 
                           WHERE id_solicitud = s.id_solicitud 
                           ORDER BY timestamp DESC LIMIT 1),
                          0
                      ) as distancia_actual,
                      COALESCE(
                          (SELECT tiempo_estimado_llegada 
                           FROM seguimiento_tiempo_real 
                           WHERE id_solicitud = s.id_solicitud 
                           ORDER BY timestamp DESC LIMIT 1),
                          0
                      ) as tiempo_actual
                      FROM solicitudes s
                      LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                      LEFT JOIN conductores c ON s.id_conductor = c.id_conductor
                      LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico
                      WHERE s.id_solicitud = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_solicitud);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                $data = $stmt->fetch();
                
                if($data['ambulancia_lat'] && $data['ambulancia_lng']) {
                    return array('success' => true, 'data' => $data);
                } else {
                    return array(
                        'success' => false, 
                        'message' => 'Ubicación de ambulancia no disponible',
                        'data' => null
                    );
                }
            }
            
            return array('success' => false, 'message' => 'No se encontraron datos', 'data' => null);
            
        } catch(Exception $e) {
            error_log("Error en obtenerDatosMapa: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al obtener datos', 'data' => null);
        }
    }

    /**
     * Limpiar registros antiguos de seguimiento
     */
    public function limpiarRegistrosAntiguos($dias = 7) {
        try {
            $query = "DELETE FROM " . $this->table . " 
                      WHERE timestamp < DATE_SUB(NOW(), INTERVAL :dias DAY)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":dias", $dias, PDO::PARAM_INT);
            
            if($stmt->execute()) {
                return array(
                    'success' => true, 
                    'registros_eliminados' => $stmt->rowCount()
                );
            }
            
            return array('success' => false, 'message' => 'Error al limpiar registros');
            
        } catch(Exception $e) {
            error_log("Error en limpiarRegistrosAntiguos: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al limpiar');
        }
    }
}
?>