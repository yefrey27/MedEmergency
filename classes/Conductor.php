<?php
require_once __DIR__ . '/../config/database.php';

class Conductor {
    private $conn;
    private $table = "conductores";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener conductor por ID
     */
    public function obtenerPorId($id) {
        $query = "SELECT c.*, a.placa, a.tipo_ambulancia, a.marca, a.modelo
                  FROM " . $this->table . " c
                  LEFT JOIN ambulancias a ON c.id_ambulancia = a.id_ambulancia
                  WHERE c.id_conductor = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Obtener todos los conductores
     */
    public function obtenerTodos($filtros = []) {
        $query = "SELECT c.*, a.placa
                  FROM " . $this->table . " c
                  LEFT JOIN ambulancias a ON c.id_ambulancia = a.id_ambulancia
                  WHERE 1=1";
        
        $params = [];
        
        if(isset($filtros['estado'])) {
            $query .= " AND c.estado = :estado";
            $params[':estado'] = $filtros['estado'];
        }
        
        if(isset($filtros['disponible'])) {
            $query .= " AND c.disponible = :disponible";
            $params[':disponible'] = $filtros['disponible'];
        }
        
        $query .= " ORDER BY c.nombre_completo";
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Actualizar estado de disponibilidad
     */
    public function actualizarDisponibilidad($id, $disponible) {
        $query = "UPDATE " . $this->table . " 
                  SET disponible = :disponible 
                  WHERE id_conductor = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':disponible', $disponible, PDO::PARAM_BOOL);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            return ['success' => true, 'message' => 'Disponibilidad actualizada'];
        }
        
        return ['success' => false, 'message' => 'Error al actualizar'];
    }

    /**
     * Obtener estadísticas del conductor
     */
    public function obtenerEstadisticas($id) {
        $query = "SELECT 
                  c.total_servicios,
                  c.calificacion_promedio,
                  COUNT(s.id_solicitud) as servicios_mes,
                  AVG(TIMESTAMPDIFF(MINUTE, s.fecha_solicitud, s.fecha_finalizacion)) as tiempo_promedio
                  FROM " . $this->table . " c
                  LEFT JOIN solicitudes s ON c.id_conductor = s.id_conductor 
                      AND s.estado = 'completada'
                      AND MONTH(s.fecha_solicitud) = MONTH(CURRENT_DATE())
                      AND YEAR(s.fecha_solicitud) = YEAR(CURRENT_DATE())
                  WHERE c.id_conductor = :id
                  GROUP BY c.id_conductor";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Actualizar perfil
     */
    public function actualizarPerfil($id, $datos) {
        $campos = [];
        $params = [':id' => $id];
        
        $campos_permitidos = [
            'nombre_completo', 'telefono', 'direccion', 'ciudad',
            'fecha_vencimiento_licencia', 'experiencia_anios'
        ];
        
        foreach($campos_permitidos as $campo) {
            if(isset($datos[$campo])) {
                $campos[] = "$campo = :$campo";
                $params[":$campo"] = $datos[$campo];
            }
        }
        
        if(empty($campos)) {
            return ['success' => false, 'message' => 'No hay campos para actualizar'];
        }
        
        $query = "UPDATE " . $this->table . " SET " . implode(', ', $campos) . " 
                  WHERE id_conductor = :id";
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        if($stmt->execute()) {
            return ['success' => true, 'message' => 'Perfil actualizado'];
        }
        
        return ['success' => false, 'message' => 'Error al actualizar'];
    }

    /**
     * Aprobar conductor (Admin)
     */
    public function aprobar($id) {
        $query = "UPDATE " . $this->table . " 
                  SET estado = 'activo', disponible = 1 
                  WHERE id_conductor = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            $query = "INSERT INTO notificaciones 
                      (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                      VALUES ('conductor', :id, 'aprobacion', 'Cuenta Aprobada', 
                              'Tu cuenta ha sido aprobada. Ya puedes recibir solicitudes.')";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return ['success' => true, 'message' => 'Conductor aprobado'];
        }
        
        return ['success' => false, 'message' => 'Error al aprobar'];
    }

    /**
     * Rechazar conductor (Admin)
     */
    public function rechazar($id, $motivo) {
        $query = "UPDATE " . $this->table . " 
                  SET estado = 'suspendido' 
                  WHERE id_conductor = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            $query = "INSERT INTO notificaciones 
                      (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                      VALUES ('conductor', :id, 'rechazo', 'Cuenta Rechazada', :motivo)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':motivo', $motivo);
            $stmt->execute();
            
            return ['success' => true, 'message' => 'Conductor rechazado'];
        }
        
        return ['success' => false, 'message' => 'Error al rechazar'];
    }
}
?>