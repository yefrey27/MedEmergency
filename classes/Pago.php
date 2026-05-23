<?php
require_once __DIR__ . '/../config/database.php';

class Pago {
    private $conn;
    private $table = "pagos";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Crear registro de pago
     */
    public function crearPago($datos) {
        try {
            $this->conn->beginTransaction();
            
            $monto_base = $datos['monto_base'];
            $monto_adicional = isset($datos['monto_adicional']) ? $datos['monto_adicional'] : 0;
            $monto_descuento = isset($datos['monto_descuento']) ? $datos['monto_descuento'] : 0;
            $monto_total = $monto_base + $monto_adicional - $monto_descuento;
            
            $query = "INSERT INTO " . $this->table . " 
                      (id_solicitud, id_usuario, metodo_pago, monto_total, monto_base,
                       monto_adicional, monto_descuento, concepto, referencia_pago,
                       ultimos_digitos_tarjeta, tipo_tarjeta, aseguradora,
                       numero_autorizacion_seguro, monto_cobertura, monto_copago,
                       estado_pago)
                      VALUES 
                      (:id_solicitud, :id_usuario, :metodo, :total, :base,
                       :adicional, :descuento, :concepto, :referencia,
                       :digitos_tarjeta, :tipo_tarjeta, :aseguradora,
                       :autorizacion_seguro, :cobertura, :copago,
                       'pendiente')";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(':id_solicitud', $datos['id_solicitud']);
            $stmt->bindParam(':id_usuario', $datos['id_usuario']);
            $stmt->bindParam(':metodo', $datos['metodo_pago']);
            $stmt->bindParam(':total', $monto_total);
            $stmt->bindParam(':base', $monto_base);
            $stmt->bindParam(':adicional', $monto_adicional);
            $stmt->bindParam(':descuento', $monto_descuento);
            $stmt->bindParam(':concepto', $datos['concepto']);
            $stmt->bindParam(':referencia', $datos['referencia_pago']);
            $stmt->bindParam(':digitos_tarjeta', $datos['ultimos_digitos_tarjeta']);
            $stmt->bindParam(':tipo_tarjeta', $datos['tipo_tarjeta']);
            $stmt->bindParam(':aseguradora', $datos['aseguradora']);
            $stmt->bindParam(':autorizacion_seguro', $datos['numero_autorizacion_seguro']);
            $stmt->bindParam(':cobertura', $datos['monto_cobertura']);
            $stmt->bindParam(':copago', $datos['monto_copago']);
            
            if($stmt->execute()) {
                $id_pago = $this->conn->lastInsertId();
                $this->conn->commit();
                
                return [
                    'success' => true,
                    'id_pago' => $id_pago,
                    'message' => 'Pago registrado'
                ];
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Error al registrar pago'];
            
        } catch(Exception $e) {
            $this->conn->rollBack();
            error_log("Error en crearPago: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error del sistema'];
        }
    }

    /**
     * Procesar pago con tarjeta
     */
    public function procesarPagoTarjeta($id_pago, $datos_tarjeta) {    

        try {
            $numero_autorizacion = 'AUTH-' . time() . rand(1000, 9999);
            
            $query = "UPDATE " . $this->table . " 
                      SET estado_pago = 'procesando',
                          numero_autorizacion = :autorizacion,
                          fecha_procesamiento = NOW()
                      WHERE id_pago = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':autorizacion', $numero_autorizacion);
            $stmt->bindParam(':id', $id_pago);
            $stmt->execute();
            
            sleep(1);
            $this->confirmarPago($id_pago, $numero_autorizacion);
            
            return [
                'success' => true,
                'numero_autorizacion' => $numero_autorizacion,
                'message' => 'Pago procesado correctamente'
            ];
            
        } catch(Exception $e) {
            error_log("Error en procesarPagoTarjeta: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar pago'];
        }
    }

    /**
     * Confirmar pago
     */
    public function confirmarPago($id_pago, $numero_autorizacion) {
        $query = "UPDATE " . $this->table . " 
                  SET estado_pago = 'completado',
                      numero_autorizacion = :autorizacion,
                      fecha_confirmacion = NOW()
                  WHERE id_pago = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':autorizacion', $numero_autorizacion);
        $stmt->bindParam(':id', $id_pago);
        
        if($stmt->execute()) {
            $query = "SELECT id_usuario, id_solicitud FROM " . $this->table . " WHERE id_pago = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id_pago);
            $stmt->execute();
            $pago = $stmt->fetch();
            
            $query = "INSERT INTO notificaciones 
                      (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                      VALUES ('usuario', :id, 'pago_confirmado', 'Pago Confirmado', 
                              'Tu pago ha sido confirmado exitosamente')";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $pago['id_usuario']);
            $stmt->execute();
            
            return ['success' => true, 'message' => 'Pago confirmado'];
        }
        
        return ['success' => false, 'message' => 'Error al confirmar pago'];
    }

    /**
     * Obtener pago por ID
     */
    public function obtenerPorId($id) {
        $query = "SELECT p.*, 
                  u.nombre_completo as usuario_nombre,
                  s.tipo_ambulancia_solicitada,
                  s.nombre_paciente,
                  a.placa
                  FROM " . $this->table . " p
                  LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                  LEFT JOIN solicitudes s ON p.id_solicitud = s.id_solicitud
                  LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                  WHERE p.id_pago = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Obtener pagos por solicitud
     */
    public function obtenerPorSolicitud($id_solicitud) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE id_solicitud = :id 
                  ORDER BY fecha_pago DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_solicitud);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Obtener pagos por usuario
     */
    public function obtenerPorUsuario($id_usuario, $limite = 20) {
        $query = "SELECT p.*, s.tipo_ambulancia_solicitada, a.placa
                  FROM " . $this->table . " p
                  LEFT JOIN solicitudes s ON p.id_solicitud = s.id_solicitud
                  LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                  WHERE p.id_usuario = :id
                  ORDER BY p.fecha_pago DESC
                  LIMIT :limite";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_usuario);
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Obtener todos los pagos (Admin)
     */
    public function obtenerTodos($filtros = []) {
        $query = "SELECT p.*, 
                  u.nombre_completo as usuario_nombre,
                  s.tipo_ambulancia_solicitada,
                  a.placa
                  FROM " . $this->table . " p
                  LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                  LEFT JOIN solicitudes s ON p.id_solicitud = s.id_solicitud
                  LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
                  WHERE 1=1";
        
        $params = [];
        
        if(isset($filtros['estado_pago'])) {
            $query .= " AND p.estado_pago = :estado";
            $params[':estado'] = $filtros['estado_pago'];
        }
        
        if(isset($filtros['metodo_pago'])) {
            $query .= " AND p.metodo_pago = :metodo";
            $params[':metodo'] = $filtros['metodo_pago'];
        }
        
        if(isset($filtros['fecha_desde'])) {
            $query .= " AND DATE(p.fecha_pago) >= :fecha_desde";
            $params[':fecha_desde'] = $filtros['fecha_desde'];
        }
        
        if(isset($filtros['fecha_hasta'])) {
            $query .= " AND DATE(p.fecha_pago) <= :fecha_hasta";
            $params[':fecha_hasta'] = $filtros['fecha_hasta'];
        }
        
        $query .= " ORDER BY p.fecha_pago DESC";
        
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
     * Obtener estadísticas de pagos
     */
    public function obtenerEstadisticas($fecha_inicio = null, $fecha_fin = null) {
        $query = "SELECT 
                  COUNT(*) as total_pagos,
                  SUM(CASE WHEN estado_pago = 'completado' THEN 1 ELSE 0 END) as pagos_completados,
                  SUM(CASE WHEN estado_pago = 'completado' THEN monto_total ELSE 0 END) as ingresos_totales,
                  SUM(CASE WHEN metodo_pago = 'tarjeta' THEN monto_total ELSE 0 END) as ingresos_tarjeta,
                  SUM(CASE WHEN metodo_pago = 'efectivo' THEN monto_total ELSE 0 END) as ingresos_efectivo,
                  SUM(CASE WHEN metodo_pago = 'seguro' THEN monto_total ELSE 0 END) as ingresos_seguro,
                  AVG(monto_total) as promedio_pago
                  FROM " . $this->table . "
                  WHERE 1=1";
        
        $params = [];
        
        if($fecha_inicio) {
            $query .= " AND DATE(fecha_pago) >= :fecha_inicio";
            $params[':fecha_inicio'] = $fecha_inicio;
        }
        
        if($fecha_fin) {
            $query .= " AND DATE(fecha_pago) <= :fecha_fin";
            $params[':fecha_fin'] = $fecha_fin;
        }
        
        $stmt = $this->conn->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Generar reporte de pagos
     */
    public function generarReporte($filtros = []) {
        $estadisticas = $this->obtenerEstadisticas(
            $filtros['fecha_inicio'] ?? null,
            $filtros['fecha_fin'] ?? null
        );
        
        $pagos_detallados = $this->obtenerTodos($filtros);
        
        return [
            'success' => true,
            'estadisticas' => $estadisticas,
            'pagos' => $pagos_detallados,
            'total_registros' => count($pagos_detallados)
        ];
    }

    /**
     * Procesar reembolso
     */
    public function procesarReembolso($id_pago, $motivo) {
        try {
            $this->conn->beginTransaction();
            
            $query = "UPDATE " . $this->table . " 
                      SET estado_pago = 'reembolsado'
                      WHERE id_pago = :id 
                      AND estado_pago = 'completado'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id_pago);
            
            if($stmt->execute() && $stmt->rowCount() > 0) {
                $query = "INSERT INTO logs_sistema 
                          (tipo_log, modulo, accion, descripcion, datos_adicionales)
                          VALUES 
                          ('info', 'pagos', 'reembolso', :motivo, 
                           JSON_OBJECT('id_pago', :id_pago))";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':motivo', $motivo);
                $stmt->bindParam(':id_pago', $id_pago);
                $stmt->execute();
                
                $query = "SELECT id_usuario FROM " . $this->table . " WHERE id_pago = :id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':id', $id_pago);
                $stmt->execute();
                $pago = $stmt->fetch();
                
                $query = "INSERT INTO notificaciones 
                          (tipo_usuario, id_destinatario, tipo_notificacion, titulo, mensaje)
                          VALUES ('usuario', :id, 'reembolso', 'Reembolso Procesado', :motivo)";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':id', $pago['id_usuario']);
                $stmt->bindParam(':motivo', $motivo);
                $stmt->execute();
                
                $this->conn->commit();
                return ['success' => true, 'message' => 'Reembolso procesado'];
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'No se puede reembolsar este pago'];
            
        } catch(Exception $e) {
            $this->conn->rollBack();
            error_log("Error en procesarReembolso: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar reembolso'];
        }
    }
}
?>