<?php
require_once __DIR__ . '/../config/database.php';

class Ambulancia {
    private $conn;
    private $table = "ambulancias";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener todas las ambulancias
     */
    public function obtenerTodas($filtros = array()) {
        $query = "SELECT a.*,
                  c.nombre_completo as conductor_nombre,
                  p.nombre_completo as paramedico_nombre
                  FROM " . $this->table . " a
                  LEFT JOIN conductores c ON a.id_ambulancia = c.id_ambulancia
                  LEFT JOIN paramedicos p ON a.id_ambulancia = p.id_ambulancia
                  WHERE 1=1";
        
        $params = array();
        
        if(isset($filtros['tipo']) && !empty($filtros['tipo'])) {
            $query .= " AND a.tipo_ambulancia = :tipo";
            $params[':tipo'] = $filtros['tipo'];
        }
        
        if(isset($filtros['disponible'])) {
            $query .= " AND a.disponible = :disponible";
            $params[':disponible'] = $filtros['disponible'];
        }
        
        if(isset($filtros['estado']) && !empty($filtros['estado'])) {
            $query .= " AND a.estado = :estado";
            $params[':estado'] = $filtros['estado'];
        }
        
        $query .= " ORDER BY a.placa ASC";
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Obtener ambulancia por ID
     */
    public function obtenerPorId($id) {
        $query = "SELECT a.*,
                  c.id_conductor, c.nombre_completo as conductor_nombre, 
                  c.telefono as conductor_telefono,
                  p.id_paramedico, p.nombre_completo as paramedico_nombre,
                  p.telefono as paramedico_telefono
                  FROM " . $this->table . " a
                  LEFT JOIN conductores c ON a.id_ambulancia = c.id_ambulancia
                  LEFT JOIN paramedicos p ON a.id_ambulancia = p.id_ambulancia
                  WHERE a.id_ambulancia = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Crear nueva ambulancia
     */
    public function crear($datos) {
        $query = "INSERT INTO " . $this->table . " 
                  (placa, tipo_ambulancia, marca, modelo, anio, color, 
                   capacidad_pacientes, equipamiento, numero_soat, 
                   fecha_vencimiento_soat, numero_tecnomecanica, 
                   fecha_vencimiento_tecnomecanica)
                  VALUES 
                  (:placa, :tipo, :marca, :modelo, :anio, :color,
                   :capacidad, :equipamiento, :soat, :venc_soat,
                   :tecnomecanica, :venc_tecno)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":placa", $datos['placa']);
        $stmt->bindParam(":tipo", $datos['tipo_ambulancia']);
        $stmt->bindParam(":marca", $datos['marca']);
        $stmt->bindParam(":modelo", $datos['modelo']);
        $stmt->bindParam(":anio", $datos['anio']);
        $stmt->bindParam(":color", $datos['color']);
        $stmt->bindParam(":capacidad", $datos['capacidad_pacientes']);
        $stmt->bindParam(":equipamiento", $datos['equipamiento']);
        $stmt->bindParam(":soat", $datos['numero_soat']);
        $stmt->bindParam(":venc_soat", $datos['fecha_vencimiento_soat']);
        $stmt->bindParam(":tecnomecanica", $datos['numero_tecnomecanica']);
        $stmt->bindParam(":venc_tecno", $datos['fecha_vencimiento_tecnomecanica']);
        
        if($stmt->execute()) {
            return array(
                'success' => true,
                'id_ambulancia' => $this->conn->lastInsertId(),
                'message' => 'Ambulancia registrada exitosamente'
            );
        }
        
        return array('success' => false, 'message' => 'Error al registrar ambulancia');
    }

    /**
     * Actualizar ambulancia
     */
    public function actualizar($id, $datos) {
        $campos = array();
        $params = array(':id' => $id);
        
        $campos_permitidos = array(
            'placa', 'tipo_ambulancia', 'marca', 'modelo', 'anio', 'color',
            'capacidad_pacientes', 'equipamiento', 'estado_mecanico',
            'kilometraje', 'disponible', 'estado'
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
        
        $query = "UPDATE " . $this->table . " SET " . implode(', ', $campos) . " 
                  WHERE id_ambulancia = :id";
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        if($stmt->execute()) {
            return array('success' => true, 'message' => 'Ambulancia actualizada');
        }
        
        return array('success' => false, 'message' => 'Error al actualizar');
    }

    /**
     * Asignar personal a ambulancia
     */
    public function asignarPersonal($id_ambulancia, $id_conductor = null, $id_paramedico = null) {
        try {
            $this->conn->beginTransaction();
            
            if($id_conductor) {
                $query = "UPDATE conductores 
                          SET id_ambulancia = :id_ambulancia 
                          WHERE id_conductor = :id_conductor";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":id_ambulancia", $id_ambulancia);
                $stmt->bindParam(":id_conductor", $id_conductor);
                $stmt->execute();
            }
            
            if($id_paramedico) {
                $query = "UPDATE paramedicos 
                          SET id_ambulancia = :id_ambulancia 
                          WHERE id_paramedico = :id_paramedico";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":id_ambulancia", $id_ambulancia);
                $stmt->bindParam(":id_paramedico", $id_paramedico);
                $stmt->execute();
            }
            
            $this->conn->commit();
            return array('success' => true, 'message' => 'Personal asignado correctamente');
            
        } catch(Exception $e) {
            $this->conn->rollBack();
            return array('success' => false, 'message' => 'Error al asignar personal');
        }
    }

    /**
     * Obtener estadísticas de ambulancia
     */
    public function obtenerEstadisticas($id_ambulancia) {
        $query = "SELECT 
                  COUNT(*) as total_servicios,
                  AVG(TIMESTAMPDIFF(MINUTE, fecha_solicitud, fecha_finalizacion)) as tiempo_promedio,
                  SUM(distancia_recorrida) as kilometros_totales
                  FROM solicitudes 
                  WHERE id_ambulancia = :id 
                  AND estado = 'completada'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id_ambulancia);
        $stmt->execute();
        
        return $stmt->fetch();
    }
}
?>