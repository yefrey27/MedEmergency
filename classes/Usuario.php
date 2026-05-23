<?php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $conn;
    private $table = "usuarios";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener usuario por ID
     */
    public function obtenerPorId($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Actualizar perfil de usuario
     */
    public function actualizarPerfil($id, $datos) {
        $campos = [];
        $params = [':id' => $id];
        
        $campos_permitidos = [
            'nombre_completo', 'telefono', 'fecha_nacimiento', 'tipo_sangre',
            'alergias', 'enfermedades_cronicas', 'medicamentos_actuales',
            'contacto_emergencia', 'telefono_emergencia', 'aseguradora', 'numero_poliza'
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
                  WHERE id_usuario = :id";
        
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
     * Obtener historial médico completo del usuario
     */
    public function obtenerHistorialMedico($id_usuario) {
        $query = "SELECT h.*, s.fecha_solicitud, s.tipo_emergencia,
                  p.nombre_completo as paramedico_nombre
                  FROM historial_clinico h
                  INNER JOIN solicitudes s ON h.id_solicitud = s.id_solicitud
                  LEFT JOIN paramedicos p ON h.id_paramedico = p.id_paramedico
                  WHERE h.id_usuario = :id
                  ORDER BY s.fecha_solicitud DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_usuario);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Obtener estadísticas del usuario
     */
    public function obtenerEstadisticas($id_usuario) {
        $query = "SELECT 
                  COUNT(*) as total_servicios,
                  SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as servicios_completados,
                  SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as servicios_cancelados,
                  AVG(calificacion_usuario) as calificacion_promedio
                  FROM solicitudes
                  WHERE id_usuario = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_usuario);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Cambiar contraseña
     */
    public function cambiarPassword($id, $password_actual, $password_nueva) {
        $query = "SELECT password_hash FROM " . $this->table . " WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $user = $stmt->fetch();
        
        if(!password_verify($password_actual, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Contraseña actual incorrecta'];
        }
        
        $password_hash = password_hash($password_nueva, PASSWORD_BCRYPT);
        $query = "UPDATE " . $this->table . " SET password_hash = :password WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            return ['success' => true, 'message' => 'Contraseña actualizada'];
        }
        
        return ['success' => false, 'message' => 'Error al actualizar contraseña'];
    }
}
?>