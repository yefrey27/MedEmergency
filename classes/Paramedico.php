<?php
require_once __DIR__ . '/../config/database.php';

class Paramedico {
    private $conn;
    private $table = "paramedicos";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener paramédico por ID
     */
    public function obtenerPorId($id) {
        $query = "SELECT p.*, a.placa, a.tipo_ambulancia, a.marca, a.modelo
                  FROM " . $this->table . " p
                  LEFT JOIN ambulancias a ON p.id_ambulancia = a.id_ambulancia
                  WHERE p.id_paramedico = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Obtener todos los paramédicos
     */
    public function obtenerTodos($filtros = []) {
        $query = "SELECT p.*, a.placa
                  FROM " . $this->table . " p
                  LEFT JOIN ambulancias a ON p.id_ambulancia = a.id_ambulancia
                  WHERE 1=1";
        
        $params = [];
        
        if(isset($filtros['estado'])) {
            $query .= " AND p.estado = :estado";
            $params[':estado'] = $filtros['estado'];
        }
        
        if(isset($filtros['nivel_certificacion'])) {
            $query .= " AND p.nivel_certificacion = :nivel";
            $params[':nivel'] = $filtros['nivel_certificacion'];
        }
        
        $query .= " ORDER BY p.nombre_completo";
        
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
                  WHERE id_paramedico = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':disponible', $disponible, PDO::PARAM_BOOL);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            return ['success' => true, 'message' => 'Disponibilidad actualizada'];
        }
        
        return ['success' => false, 'message' => 'Error al actualizar'];
    }

    /**
     * Obtener estadísticas del paramédico
     */
    public function obtenerEstadisticas($id) {
        $query = "SELECT 
                  p.total_servicios,
                  p.calificacion_promedio,
                  COUNT(s.id_solicitud) as servicios_mes,
                  COUNT(h.id_historial) as historiales_registrados
                  FROM " . $this->table . " p
                  LEFT JOIN solicitudes s ON p.id_paramedico = s.id_paramedico 
                      AND s.estado = 'completada'
                      AND MONTH(s.fecha_solicitud) = MONTH(CURRENT_DATE())
                  LEFT JOIN historial_clinico h ON p.id_paramedico = h.id_paramedico
                  WHERE p.id_paramedico = :id
                  GROUP BY p.id_paramedico";
        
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
            'nombre_completo', 'telefono', 'especialidad',
            'certificaciones_adicionales', 'experiencia_anios'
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
                  WHERE id_paramedico = :id";
        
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
     * Aprobar paramédico (Admin)
     */
    public function aprobar($id) {
        $query = "UPDATE " . $this->table . " 
                  SET estado = 'activo', disponible = 1 
                  WHERE id_paramedico = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            $query = "INSERT INTO notificaciones 
                      (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                      VALUES ('paramedico', :id, 'aprobacion', 'Cuenta Aprobada', 
                              'Tu cuenta ha sido aprobada. Ya puedes atender pacientes.')";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return ['success' => true, 'message' => 'Paramédico aprobado'];
        }
        
        return ['success' => false, 'message' => 'Error al aprobar'];
    }

    /**
     * Rechazar paramédico (Admin)
     */
    public function rechazar($id, $motivo) {
        $query = "UPDATE " . $this->table . " 
                  SET estado = 'suspendido' 
                  WHERE id_paramedico = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            $query = "INSERT INTO notificaciones 
                      (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                      VALUES ('paramedico', :id, 'rechazo', 'Cuenta Rechazada', :motivo)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':motivo', $motivo);
            $stmt->execute();
            
            return ['success' => true, 'message' => 'Paramédico rechazado'];
        }
        
        return ['success' => false, 'message' => 'Error al rechazar'];
    }
}
?>