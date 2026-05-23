<?php
require_once __DIR__ . '/../config/database.php';

class HistorialClinico {
    private $conn;
    private $table = "historial_clinico";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Registrar o actualizar historial clínico
     */
    public function registrar($datos) {
        $query = "SELECT id_historial FROM " . $this->table . " 
                  WHERE id_solicitud = :id_solicitud";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id_solicitud", $datos['id_solicitud']);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return $this->actualizar($datos);
        }
        
        $query = "SELECT id_usuario FROM solicitudes WHERE id_solicitud = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $datos['id_solicitud']);
        $stmt->execute();
        $solicitud = $stmt->fetch();
        
        $query = "INSERT INTO " . $this->table . " 
                  (id_solicitud, id_usuario, id_paramedico, presion_arterial, 
                   frecuencia_cardiaca, frecuencia_respiratoria, temperatura, 
                   saturacion_oxigeno, nivel_glucosa, nivel_conciencia, 
                   sintomas_principales, diagnostico_inicial, 
                   tratamiento_prehospitalario, observaciones_generales)
                  VALUES 
                  (:id_solicitud, :id_usuario, :id_paramedico, :presion,
                   :fc, :fr, :temp, :sat_o2, :glucosa, :conciencia,
                   :sintomas, :diagnostico, :tratamiento, :observaciones)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_solicitud", $datos['id_solicitud']);
        $stmt->bindParam(":id_usuario", $solicitud['id_usuario']);
        $stmt->bindParam(":id_paramedico", $datos['id_paramedico']);
        $stmt->bindParam(":presion", $datos['presion_arterial']);
        $stmt->bindParam(":fc", $datos['frecuencia_cardiaca']);
        $stmt->bindParam(":fr", $datos['frecuencia_respiratoria']);
        $stmt->bindParam(":temp", $datos['temperatura']);
        $stmt->bindParam(":sat_o2", $datos['saturacion_oxigeno']);
        $stmt->bindParam(":glucosa", $datos['nivel_glucosa']);
        $stmt->bindParam(":conciencia", $datos['nivel_conciencia']);
        $stmt->bindParam(":sintomas", $datos['sintomas_principales']);
        $stmt->bindParam(":diagnostico", $datos['diagnostico_inicial']);
        $stmt->bindParam(":tratamiento", $datos['tratamiento_prehospitalario']);
        $stmt->bindParam(":observaciones", $datos['observaciones_generales']);
        
        if($stmt->execute()) {
            return array(
                'success' => true,
                'id_historial' => $this->conn->lastInsertId(),
                'message' => 'Historial clínico registrado'
            );
        }
        
        return array('success' => false, 'message' => 'Error al registrar historial');
    }

    /**
     * Actualizar historial existente
     */
    private function actualizar($datos) {
        $campos = array();
        $params = array(':id_solicitud' => $datos['id_solicitud']);
        
        $campos_permitidos = array(
            'presion_arterial', 'frecuencia_cardiaca', 'frecuencia_respiratoria',
            'temperatura', 'saturacion_oxigeno', 'nivel_glucosa', 'nivel_conciencia',
            'sintomas_principales', 'diagnostico_inicial', 'tratamiento_prehospitalario',
            'medicamentos_administrados', 'procedimientos_realizados',
            'observaciones_generales', 'recomendaciones'
        );
        
        foreach($campos_permitidos as $campo) {
            if(isset($datos[$campo])) {
                $campos[] = "$campo = :$campo";
                $params[":$campo"] = $datos[$campo];
            }
        }
        
        if(empty($campos)) {
            return array('success' => false, 'message' => 'No hay campos para actualizar');
        }
        
        $query = "UPDATE " . $this->table . " 
                  SET " . implode(', ', $campos) . " 
                  WHERE id_solicitud = :id_solicitud";
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        if($stmt->execute()) {
            return array('success' => true, 'message' => 'Historial actualizado');
        }
        
        return array('success' => false, 'message' => 'Error al actualizar');
    }

    /**
     * Obtener historial clínico de una solicitud
     */
    public function obtenerPorSolicitud($id_solicitud) {
        $query = "SELECT h.*, 
                  p.nombre_completo as paramedico_nombre,
                  p.nivel_certificacion
                  FROM " . $this->table . " h
                  LEFT JOIN paramedicos p ON h.id_paramedico = p.id_paramedico
                  WHERE h.id_solicitud = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_solicitud);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return array('success' => true, 'data' => $stmt->fetch());
        }
        
        return array('success' => false, 'message' => 'No hay historial clínico');
    }

    /**
     * Obtener historial completo del usuario
     */
    public function obtenerHistorialUsuario($id_usuario) {
        $query = "SELECT h.*, s.fecha_solicitud, s.tipo_emergencia,
                  p.nombre_completo as paramedico_nombre
                  FROM " . $this->table . " h
                  INNER JOIN solicitudes s ON h.id_solicitud = s.id_solicitud
                  LEFT JOIN paramedicos p ON h.id_paramedico = p.id_paramedico
                  WHERE h.id_usuario = :id
                  ORDER BY s.fecha_solicitud DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_usuario);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}
?>